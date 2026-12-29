<?php

use System\Models\SiteDefinition;
use Tailor\Models\EntryRecord;
use Tailor\Models\SubmissionRecord;
use Tailor\Controllers\Entries;
use Tailor\Classes\BlueprintIndexer;

require_once __DIR__.'/../../../backend/tests/fixtures/models/BackendUserFixture.php';

class EntriesTest extends PluginTestCase
{
    /**
     * @var bool autoMigrateTailor migrates the tailor blueprints once for the reused database
     */
    protected $autoMigrateTailor = true;

    /**
     * @var bool useTransactions isolates each test with a database transaction
     */
    protected $useTransactions = true;

    public function tearDown(): void
    {
        Site::resetCache();

        parent::tearDown();
    }

    /**
     * testFormExtendModelPreservesPostedContentGroup covers a regression where AJAX
     * requests from widgets inside a non-default content group failed with "A widget
     * has not been bound to the controller". The postback carries the unsaved entry
     * type in _content_group_value and the form model must honor it during init.
     */
    public function testFormExtendModelPreservesPostedContentGroup()
    {
        $controller = new Entries;

        // No postback leaves the default group untouched
        $model = $this->makePost();
        $controller->formExtendModel($model);
        $this->assertEquals('regular_post', $model->content_group);

        // AJAX postback preserves the unsaved entry type
        $model = $this->makePost();
        $this->mergePostback(['_content_group_value' => 'markdown_post']);
        $controller->formExtendModel($model);
        $this->assertEquals('markdown_post', $model->content_group);

        // Switching always wins over the current value
        $model = $this->makePost();
        $this->mergePostback([
            '_content_group_switch' => 'regular_post',
            '_content_group_value' => 'markdown_post',
        ]);
        $controller->formExtendModel($model);
        $this->assertEquals('regular_post', $model->content_group);

        // Foreign values from another form fall back to the default group
        $model = $this->makePost();
        $this->mergePostback(['_content_group_value' => 'invalid_group']);
        $controller->formExtendModel($model);
        $this->assertEquals('regular_post', $model->content_group);
    }

    /**
     * testRelationManageWidgetIgnoresParentContentGroup covers the parent content
     * group leaking to child items where opening a create popup serializes the
     * parent form, so its posted value must not transfer to the new child record.
     */
    public function testRelationManageWidgetIgnoresParentContentGroup()
    {
        $controller = new Entries;

        // Opening a popup posts the parent form value, child keeps its default group
        $model = $this->makePost();
        $widget = new \Backend\Widgets\Form(null, ['model' => $model, 'fields' => []]);
        $this->mergePostback(['_content_group_value' => 'markdown_post']);
        $controller->relationExtendManageWidget($widget, 'field', $model);
        $this->assertEquals('regular_post', $model->content_group);

        // Popup postbacks carry the child form value and must be preserved
        $model = $this->makePost();
        $widget = new \Backend\Widgets\Form(null, ['model' => $model, 'fields' => []]);
        $this->mergePostback([
            '_form_session_key' => 'abc123',
            '_content_group_value' => 'markdown_post',
        ]);
        $controller->relationExtendManageWidget($widget, 'field', $model);
        $this->assertEquals('markdown_post', $model->content_group);
    }

    /**
     * testNonPublisherCannotSaveDraftableEntryDirectly ensures editors without the
     * publish permission cannot bypass the draft workflow by calling onSave.
     */
    public function testNonPublisherCannotSaveDraftableEntryDirectly()
    {
        $this->assertPublishedEntryProtected('onSave');
    }

    /**
     * testNonPublisherCannotCommitDraftToPublishedEntry ensures onCommitDraft without
     * a resolved draft cannot write to the published record.
     */
    public function testNonPublisherCannotCommitDraftToPublishedEntry()
    {
        $this->assertPublishedEntryProtected('onCommitDraft');
    }

    /**
     * testPublisherCanSaveDraftableEntryDirectly ensures the publish guard still lets publishers save.
     */
    public function testPublisherCanSaveDraftableEntryDirectly()
    {
        $post = $this->makePublishedPost();

        $controller = $this->makeDraftEditorController(['publish']);
        $this->postReplacedTitle($controller);

        $controller->onSave($post->getKey());

        $this->assertEquals('Replaced Title', EntryRecord::inSection('UnitTest\Post')->find($post->getKey())->title);
    }

    /**
     * testListUrlSaveCannotCreateEntry ensures onSave outside the create page never creates records.
     */
    public function testListUrlSaveCannotCreateEntry()
    {
        $this->assertCreateSaveForbidden('UnitTest\Author', null, ['create', 'publish']);
    }

    /**
     * testCreateSaveRequiresCreatePermission ensures the create page save checks the create permission.
     */
    public function testCreateSaveRequiresCreatePermission()
    {
        $this->assertCreateSaveForbidden('UnitTest\Author', 'create', ['publish']);
    }

    /**
     * testCreateSaveOnDraftableSectionRequiresPublish ensures non-publishers cannot skip the first draft.
     */
    public function testCreateSaveOnDraftableSectionRequiresPublish()
    {
        $this->assertCreateSaveForbidden('UnitTest\Post', 'create', ['create']);
    }

    /**
     * testCreatePageSaveCreatesEntry ensures creating from the create page still works.
     */
    public function testCreatePageSaveCreatesEntry()
    {
        $controller = $this->makeSectionController('UnitTest\Author', 'create', ['create']);
        $this->postNewTitle($controller);

        $controller->onSave();

        $this->assertEquals(1, EntryRecord::inSection('UnitTest\Author')->where('title', 'New Title')->count());
    }

    /**
     * testTranslationDisabledOnLockedPrimary ensures non-publishers cannot save translations of live records.
     */
    public function testTranslationDisabledOnLockedPrimary()
    {
        $post = $this->makePublishedPost();

        $controller = $this->makeDraftEditorController();
        $controller->initForm($post);

        $this->expectException(SystemException::class);
        $this->expectExceptionMessage('Translation is not enabled');

        $controller->formGetWidget()->onSaveTranslateField();
    }

    /**
     * testTranslationLockFollowsDraftStatus ensures only first drafts keep translations for non-publishers.
     */
    public function testTranslationLockFollowsDraftStatus()
    {
        $post = $this->makePublishedPost();
        $draft = $post->createNewDraft(['name' => 'Draft']);

        $firstDraft = $this->makePost();
        $firstDraft->title = 'First Draft';
        $firstDraft->saveAsFirstDraft();

        $controller = $this->makeDraftEditorController();
        $this->assertFalse($this->makeFormWidget($controller, $draft)->useTranslatable);
        $this->assertNull($this->makeFormWidget($controller, $firstDraft)->useTranslatable);

        $controller = $this->makeDraftEditorController(['publish']);
        $this->assertNull($this->makeFormWidget($controller, $post)->useTranslatable);
    }

    /**
     * testLockedPrimaryFormUsesPreviewMode ensures form widgets of live records cannot save for non-publishers.
     */
    public function testLockedPrimaryFormUsesPreviewMode()
    {
        $post = $this->makePublishedPost();
        $draft = $post->createNewDraft(['name' => 'Draft']);

        $controller = $this->makeDraftEditorController();
        $controller->initForm($post);
        $this->assertTrue($controller->formGetWidget()->previewMode);

        $this->assertFalse($this->makeFormWidget($controller, $draft)->previewMode);

        $controller = $this->makeDraftEditorController(['publish']);
        $controller->initForm($post);
        $this->assertFalse($controller->formGetWidget()->previewMode);
    }

    /**
     * testRelationReadOnlyOnLockedPrimary ensures relation managed children of live records are read only for non-publishers.
     */
    public function testRelationReadOnlyOnLockedPrimary()
    {
        $post = $this->makePublishedPost();
        $draft = $post->createNewDraft(['name' => 'Draft']);

        $config = (object) [];
        $this->makeDraftEditorController()->relationExtendConfig($config, 'field', $post);
        $this->assertTrue($config->readOnly);

        $config = (object) [];
        $this->makeDraftEditorController()->relationExtendConfig($config, 'field', $draft);
        $this->assertFalse(property_exists($config, 'readOnly'));

        $config = (object) [];
        $this->makeDraftEditorController(['publish'])->relationExtendConfig($config, 'field', $post);
        $this->assertFalse(property_exists($config, 'readOnly'));
    }

    /**
     * testRelationManageWidgetHidesPublishingFields ensures child entry popups respect the related publish permission.
     */
    public function testRelationManageWidgetHidesPublishingFields()
    {
        $controller = $this->makeSectionController('UnitTest\Author', 'update');
        $model = EntryRecord::inSection('UnitTest\Author');
        $widget = new \Backend\Widgets\Form($controller, ['model' => $model, 'fields' => []]);

        $controller->relationExtendManageWidget($widget, 'author', $model);
        $this->mergePostback(['title' => 'Child', 'is_enabled' => 1, 'published_at' => '2020-01-01']);
        $saveData = $widget->getSaveData();

        $this->assertFalse($model->is_enabled);
        $this->assertArrayHasKey('title', $saveData);
        $this->assertArrayNotHasKey('is_enabled', $saveData);
        $this->assertArrayNotHasKey('published_at', $saveData);

        $controller = $this->makeSectionController('UnitTest\Author', 'update', ['publish']);
        $model = EntryRecord::inSection('UnitTest\Author');
        $widget = new \Backend\Widgets\Form($controller, ['model' => $model, 'fields' => []]);

        $controller->relationExtendManageWidget($widget, 'author', $model);

        $this->assertArrayHasKey('is_enabled', $widget->getSaveData());
    }

    /**
     * testStructureReorderRequiresPublish ensures reordering live structure entries needs the publish permission.
     */
    public function testStructureReorderRequiresPublish()
    {
        $controller = $this->makeSectionController('UnitTest\Category', null);
        $section = self::getProtectedProperty($controller, 'activeSource');

        $config = $controller->listGetConfig('list');

        $this->assertEquals($section->getPermissionCodeName('publish'), $config->structure['permissions']);

        $category = EntryRecord::inSection('UnitTest\Category');
        $category->title = 'Live Category';
        $category->save();

        $widget = $controller->makeList('list');
        $this->mergePostback(['record_id' => $category->getKey()]);

        $this->expectException(ForbiddenException::class);

        $widget->onReorder();
    }

    /**
     * testStructureReorderIndexesOtherSites ensures reordering a synced structure updates the full slug of the other sites' records.
     */
    public function testStructureReorderIndexesOtherSites()
    {
        $otherSite = $this->makeSite('other');

        $root = $this->makeChapter('Root');
        $parent = $this->makeChapter('Parent');
        $child = $this->makeChapter('Child');

        $controller = $this->makeSectionController('UnitTest\Chapter', null, ['publish']);
        $controller->makeLists();

        $this->reorderChapterInto($controller, $child, $parent);

        $this->assertEquals('parent/child', $child->findForSite($child->site_id)->fullslug);
        $this->assertEquals('parent/child', $child->findForSite($otherSite->id)->fullslug);
        $this->assertEquals($otherSite->id, $child->findForSite($otherSite->id)->site_id);

        // Descendants follow the moved record in the other sites
        $this->reorderChapterInto($controller, $parent, $root);

        $this->assertEquals('root/parent', $parent->findForSite($otherSite->id)->fullslug);
        $this->assertEquals('root/parent/child', $child->findForSite($otherSite->id)->fullslug);
    }

    /**
     * testFormSaveMovesParentInOtherSites ensures changing the parent of a synced structure entry moves its copies in the other sites.
     */
    public function testFormSaveMovesParentInOtherSites()
    {
        $otherSite = $this->makeSite('other');

        $first = $this->makeChapter('First');
        $second = $this->makeChapter('Second');
        $child = $this->makeChapter('Child');

        // Saved in the site that holds the root records
        $this->saveChapterParent($child, $first);

        $otherChild = $child->findForSite($otherSite->id);
        $this->assertEquals($first->findForSite($otherSite->id)->getKey(), $otherChild->parent_id);
        $this->assertEquals(1, $otherChild->nest_depth);
        $this->assertEquals('first/child', $otherChild->fullslug);

        // Saved in the other site, where the parent has a different identifier
        $this->saveChapterParent($otherChild, $second->findForSite($otherSite->id));

        $child = $child->findForSite($child->site_id);
        $this->assertEquals($second->getKey(), $child->parent_id);
        $this->assertEquals('second/child', $child->fullslug);

        // Moved back to the top level
        $this->saveChapterParent($child, null);

        $otherChild = $child->findForSite($otherSite->id);
        $this->assertNull($otherChild->parent_id);
        $this->assertEquals(0, $otherChild->nest_depth);
        $this->assertEquals('child', $otherChild->fullslug);
    }

    /**
     * testFormCreatePlacesParentInOtherSites ensures an entry created under a parent in a secondary site has its copies placed under the same parent.
     */
    public function testFormCreatePlacesParentInOtherSites()
    {
        $otherSite = $this->makeSite('other');

        $parent = $this->makeChapter('Parent');
        $otherParent = $parent->findForSite($otherSite->id);

        $controller = $this->makeSectionController('UnitTest\Chapter', 'create', ['create', 'publish']);
        $this->postChapter($controller, 'Created', $otherParent);

        Site::withContext($otherSite->id, function () use ($controller) {
            $controller->onSave();
        });

        $created = EntryRecord::inSection('UnitTest\Chapter')->where('slug', 'created')->first();

        $this->assertEquals($parent->getKey(), $created->parent_id);
        $this->assertEquals('parent/created', $created->fullslug);
    }

    /**
     * testRestoreRequiresDeletePermission ensures the edit page restore needs delete as well as publish.
     */
    public function testRestoreRequiresDeletePermission()
    {
        $post = $this->makeTrashedPost();

        $controller = $this->makeDraftEditorController(['publish']);

        try {
            $controller->onRestore($post->getKey());
            $this->fail('Expected ForbiddenException was not thrown');
        }
        catch (ForbiddenException) {
        }

        $this->assertTrue($this->findPostWithTrashed($post)->trashed());

        $controller = $this->makeDraftEditorController(['delete', 'publish']);
        $controller->onRestore($post->getKey());

        $this->assertFalse($this->findPostWithTrashed($post)->trashed());
    }

    /**
     * testBulkRestoreRequiresPublishPermission ensures the bulk restore needs publish as well as delete.
     */
    public function testBulkRestoreRequiresPublishPermission()
    {
        $post = $this->makeTrashedPost();

        $controller = $this->makeSectionController('UnitTest\Post', null, ['delete']);
        $this->mergePostback(['action' => 'restore', 'checked' => [$post->getKey()]]);

        try {
            $controller->index_onBulkAction();
            $this->fail('Expected ForbiddenException was not thrown');
        }
        catch (ForbiddenException) {
        }

        $this->assertTrue($this->findPostWithTrashed($post)->trashed());
    }

    /**
     * testBulkEnableDisablePropagatesToOtherSites ensures the bulk enable and disable actions copy a shared enabled state to the other sites.
     */
    public function testBulkEnableDisablePropagatesToOtherSites()
    {
        $otherSite = $this->makeSite('other');

        $bulletin = EntryRecord::inSection('UnitTest\Bulletin');
        $bulletin->title = 'Shared Bulletin';
        $bulletin->slug = 'shared-bulletin';
        $bulletin->is_enabled = true;
        $bulletin->save(['propagate' => true]);

        $this->assertTrue((bool) $bulletin->findForSite($otherSite->id)->is_enabled);

        $controller = $this->makeSectionController('UnitTest\Bulletin', null, ['publish']);

        $this->mergePostback(['action' => 'disable', 'checked' => [$bulletin->getKey()]]);
        $controller->index_onBulkAction();

        $this->assertFalse((bool) $bulletin->findForSite($otherSite->id)->is_enabled);

        $this->mergePostback(['action' => 'enable', 'checked' => [$bulletin->getKey()]]);
        $controller->index_onBulkAction();

        $this->assertTrue((bool) $bulletin->findForSite($otherSite->id)->is_enabled);
    }

    /**
     * testBulkDuplicateIndexesFullSlug ensures a duplicated structure entry gets its own full slug in every site.
     */
    public function testBulkDuplicateIndexesFullSlug()
    {
        $otherSite = $this->makeSite('other');

        $parent = $this->makeChapter('Parent');
        $child = $this->makeChapter('Child');
        $this->saveChapterParent($parent, null);
        $this->saveChapterParent($child, $parent);

        $controller = $this->makeSectionController('UnitTest\Chapter', null, ['create']);

        request()->request->replace();
        $this->mergePostback(['action' => 'duplicate', 'checked' => [$parent->getKey(), $child->getKey()]]);
        $controller->index_onBulkAction();

        $parentCopy = EntryRecord::inSection('UnitTest\Chapter')->where('slug', 'parent-copy')->first();
        $childCopy = EntryRecord::inSection('UnitTest\Chapter')->where('slug', 'child-copy')->first();

        $this->assertEquals('parent-copy', $parentCopy->fullslug);
        $this->assertEquals('parent-copy', $parentCopy->findForSite($otherSite->id)->fullslug);
        $this->assertEquals('parent/child-copy', $childCopy->fullslug);
        $this->assertEquals('parent/child-copy', $childCopy->findForSite($otherSite->id)->fullslug);
    }

    /**
     * testRepeaterDuplicateKeepsNestedSyncedItems ensures duplicating an item of a synced repeater copies the items of a synced repeater inside it.
     */
    public function testRepeaterDuplicateKeepsNestedSyncedItems()
    {
        $this->makeSite('other');

        $chapter = $this->makeChapter('Parent');

        $block = $chapter->makeRelation('blocks');
        $block->content_group = 'text_block';
        $block->save();
        $chapter->blocks()->add($block);

        $item = $block->makeRelation('text_items');
        $item->label = 'First';
        $item->save();
        $block->text_items()->add($item);

        $chapter->save(['propagate' => true]);

        $controller = $this->makeSectionController('UnitTest\Chapter', 'update', ['publish']);
        $repeater = $this->makeFormWidget($controller, $chapter)->getFormWidget('blocks');

        $copy = self::callProtectedMethod($repeater, 'duplicateRelationAtIndex', [$block->getKey(), 'text_block']);
        $copyItems = $copy->text_items()->get();

        $this->assertCount(1, $copyItems);
        $this->assertEquals('First', $copyItems->first()->label);
        $this->assertEquals($chapter->site_id, $copyItems->first()->site_id);
        $this->assertNotEquals($item->getKey(), $copyItems->first()->getKey());
    }

    /**
     * testVersionRowRejectedAsDraftTarget ensures a version history row cannot be treated as a draft.
     */
    public function testVersionRowRejectedAsDraftTarget()
    {
        $post = $this->makePublishedPost();
        $version = $post->saveVersionSnapshot();

        request()->query->add(['draft' => $version->getKey(), 'version' => $version->getKey()]);

        $controller = $this->makeDraftEditorController();

        try {
            $controller->onDiscardDraft($post->getKey());
            $this->fail('Expected the version row to be rejected');
        }
        catch (Exception $ex) {
            $this->assertStringContainsString('not a draft', $ex->getMessage());
        }
        finally {
            request()->query->remove('draft');
            request()->query->remove('version');
        }

        $this->assertNotNull(EntryRecord::inSection('UnitTest\Post')->newQuery()->withVersions()->find($version->getKey()));
    }

    /**
     * testReadOnlySubmissionCannotBeCreated ensures read only submissions only contain frontend records.
     */
    public function testReadOnlySubmissionCannotBeCreated()
    {
        $this->assertCreateSaveForbidden('UnitTest\Competition', 'create', ['create', 'publish']);

        $controller = $this->makeSectionController('UnitTest\Competition', 'create', ['create', 'publish']);

        $this->expectException(ForbiddenException::class);

        $controller->create();
    }

    /**
     * testReadOnlySubmissionCannotBeDuplicated ensures the bulk duplicate action cannot create read only submissions.
     */
    public function testReadOnlySubmissionCannotBeDuplicated()
    {
        $record = $this->makeSubmission('UnitTest\Competition');

        $controller = $this->makeSectionController('UnitTest\Competition', null, ['create', 'publish']);
        $this->mergePostback(['action' => 'duplicate', 'checked' => [$record->getKey()]]);

        try {
            $controller->index_onBulkAction();
            $this->fail('Expected ForbiddenException was not thrown');
        }
        catch (ForbiddenException) {
        }
        finally {
            $this->assertEquals(1, SubmissionRecord::inSection('UnitTest\Competition')->newQuery()->count());
        }
    }

    /**
     * testReadOnlySubmissionOnlySavesApproval ensures submitted values are locked while moderation still works.
     */
    public function testReadOnlySubmissionOnlySavesApproval()
    {
        $record = $this->makeSubmission('UnitTest\Competition');

        $controller = $this->makeSectionController('UnitTest\Competition', 'update', ['publish']);
        $widget = $this->makeSubmissionFormWidget($controller, $record, ['name' => 'Changed', 'is_enabled' => '0']);

        $this->assertTrue($widget->getField('name')->disabled);
        $this->assertFalse($widget->getField('is_enabled')->disabled);

        $data = $widget->getSaveData();
        $this->assertArrayNotHasKey('name', $data);
        $this->assertEquals('0', $data['is_enabled']);

        $config = (object) [];
        $controller->relationExtendConfig($config, 'field', $record);
        $this->assertTrue($config->readOnly);
    }

    /**
     * testEditableSubmissionSavesValues ensures submissions stay editable by default.
     */
    public function testEditableSubmissionSavesValues()
    {
        $record = $this->makeSubmission('UnitTest\Contact');

        $controller = $this->makeSectionController('UnitTest\Contact', 'update', ['publish']);
        $widget = $this->makeSubmissionFormWidget($controller, $record, ['name' => 'Changed']);

        $this->assertFalse($widget->getField('name')->disabled);
        $this->assertEquals('Changed', $widget->getSaveData()['name']);

        $config = (object) [];
        $controller->relationExtendConfig($config, 'field', $record);
        $this->assertFalse(property_exists($config, 'readOnly'));
    }

    /**
     * testSubmissionFormWithoutPublishPermission ensures moderators without publish access can open submissions,
     * which have no publishing date fields to hide.
     */
    public function testSubmissionFormWithoutPublishPermission()
    {
        $record = $this->makeSubmission('UnitTest\Contact');

        $controller = $this->makeSectionController('UnitTest\Contact', 'update');
        $widget = $this->makeSubmissionFormWidget($controller, $record, ['name' => 'Changed']);

        $this->assertTrue($widget->getField('is_enabled')->hidden);
        $this->assertArrayNotHasKey('is_enabled', $widget->getSaveData());
    }

    /**
     * makeSubmission saves a submission record with a known name.
     */
    protected function makeSubmission(string $handle): SubmissionRecord
    {
        $record = SubmissionRecord::inSection($handle);
        $record->name = 'Jeff';
        if ($handle === 'UnitTest\Contact') {
            $record->email = 'jeff@example.tld';
        }
        $record->save();

        return $record;
    }

    /**
     * makeSubmissionFormWidget runs the controller field hooks for a submission with posted values.
     */
    protected function makeSubmissionFormWidget(Entries $controller, SubmissionRecord $record, array $postData): \Backend\Widgets\Form
    {
        $this->mergePostback(['SubmissionRecord' => $postData]);

        $widget = new \Backend\Widgets\Form($controller, ['model' => $record, 'fields' => [], 'arrayName' => 'SubmissionRecord']);
        $widget->bindEvent('form.extendFields', function () use ($controller, $widget) {
            $controller->formExtendFields($widget);
        });

        $widget->getSaveData();

        return $widget;
    }

    /**
     * assertCreateSaveForbidden calls onSave for a new entry and asserts it is forbidden and nothing is created.
     */
    protected function assertCreateSaveForbidden(string $handle, ?string $actionMethod, array $extraPermissions): void
    {
        $controller = $this->makeSectionController($handle, $actionMethod, $extraPermissions);
        $this->postNewTitle($controller);

        try {
            $controller->onSave();
            $this->fail('Expected ForbiddenException was not thrown');
        }
        catch (ForbiddenException) {
        }
        finally {
            $this->assertEquals(0, EntryRecord::inSection($handle)->newQuery()->withDrafts()->where('title', 'New Title')->count());
        }
    }

    /**
     * postNewTitle posts a new entry title using the controller's form array name.
     */
    protected function postNewTitle(Entries $controller): void
    {
        $arrayName = class_basename(self::getProtectedProperty($controller, 'modelInstance'));

        $this->mergePostback([$arrayName => ['title' => 'New Title', 'slug' => 'new-title']]);
    }

    /**
     * makeFormWidget runs the controller form hooks for a model and returns the defined form widget.
     */
    protected function makeFormWidget(Entries $controller, EntryRecord $model): \Backend\Widgets\Form
    {
        $widget = new \Backend\Widgets\Form($controller, ['model' => $model, 'fields' => []]);
        $widget->bindEvent('form.extendFieldsBefore', function () use ($controller, $widget) {
            $controller->formExtendFieldsBefore($widget);
        });

        $widget->getSaveData();

        return $widget;
    }

    /**
     * makeTrashedPost saves a published entry and soft deletes it.
     */
    protected function makeTrashedPost(): EntryRecord
    {
        $post = $this->makePublishedPost();
        $post->delete();

        return $post;
    }

    /**
     * findPostWithTrashed reloads a post including trashed records.
     */
    protected function findPostWithTrashed(EntryRecord $post): EntryRecord
    {
        return EntryRecord::inSection('UnitTest\Post')->newQuery()->withTrashed()->find($post->getKey());
    }

    /**
     * assertPublishedEntryProtected calls a save handler on a published entry as a
     * non-publisher and asserts it is forbidden and the entry is unchanged.
     */
    protected function assertPublishedEntryProtected(string $handler): void
    {
        $post = $this->makePublishedPost();

        $controller = $this->makeDraftEditorController();
        $this->postReplacedTitle($controller);

        try {
            $controller->$handler($post->getKey());
            $this->fail('Expected ForbiddenException was not thrown');
        }
        catch (ForbiddenException) {
        }
        finally {
            $this->assertEquals('Live Title', EntryRecord::inSection('UnitTest\Post')->find($post->getKey())->title);
        }
    }

    /**
     * makePublishedPost saves a published entry with a known title.
     */
    protected function makePublishedPost(): EntryRecord
    {
        $post = $this->makePost();
        $post->title = 'Live Title';
        $post->slug = 'live-title';
        $post->save();

        return $post;
    }

    /**
     * postReplacedTitle posts a changed title using the controller's form array name.
     */
    protected function postReplacedTitle(Entries $controller): void
    {
        $arrayName = class_basename(self::getProtectedProperty($controller, 'modelInstance'));

        $this->mergePostback([$arrayName => ['title' => 'Replaced Title', 'slug' => 'live-title']]);
    }

    /**
     * makeDraftEditorController returns an update controller for a draftable section
     * acting as a user with the base section permission plus any extra permissions.
     */
    protected function makeDraftEditorController(array $extraPermissions = []): Entries
    {
        return $this->makeSectionController('UnitTest\Post', 'update', $extraPermissions);
    }

    /**
     * makeSectionController returns a controller for a section and action method
     * acting as a user with the base section permission plus any extra permissions.
     */
    protected function makeSectionController(string $handle, ?string $actionMethod, array $extraPermissions = []): Entries
    {
        $section = BlueprintIndexer::instance()->findSectionByHandle($handle);

        $permissions = [$section->getPermissionCodeName() => 1];
        foreach ($extraPermissions as $name) {
            $permissions[$section->getPermissionCodeName($name)] = 1;
        }

        $user = new BackendUserFixture;
        $this->actingAs($user->withPermission($permissions));

        $controller = new Entries;
        self::setProtectedProperty($controller, 'activeSource', $section);
        self::setProtectedProperty($controller, 'actionMethod', $actionMethod);
        self::setProtectedProperty($controller, 'modelInstance', $section->newModelInstance());

        return $controller;
    }

    /**
     * makeChapter saves a synced structure entry, with a copy in every site.
     */
    protected function makeChapter(string $title): EntryRecord
    {
        $chapter = EntryRecord::inSection('UnitTest\Chapter');
        $chapter->title = $title;
        $chapter->slug = strtolower($title);
        $chapter->save(['propagate' => true]);

        return $chapter;
    }

    /**
     * saveChapterParent saves a chapter from its own site with a parent chosen in the form, null for the top level.
     */
    protected function saveChapterParent(EntryRecord $chapter, ?EntryRecord $parent): void
    {
        $controller = $this->makeSectionController('UnitTest\Chapter', 'update', ['publish']);
        $this->postChapter($controller, $chapter->title, $parent);

        Site::withContext($chapter->site_id, function () use ($controller, $chapter) {
            $controller->onSave($chapter->getKey());
        });
    }

    /**
     * postChapter posts the chapter form with a title and a parent, null for the top level.
     */
    protected function postChapter(Entries $controller, string $title, ?EntryRecord $parent): void
    {
        $arrayName = class_basename(self::getProtectedProperty($controller, 'modelInstance'));

        request()->request->replace();

        $this->mergePostback([$arrayName => [
            'title' => $title,
            'slug' => strtolower($title),
            'parent_id' => $parent ? $parent->getKey() : '',
        ]]);
    }

    /**
     * reorderChapterInto posts a list reorder that makes a chapter the child of another.
     */
    protected function reorderChapterInto(Entries $controller, EntryRecord $chapter, EntryRecord $parent): void
    {
        request()->request->replace();

        $this->mergePostback([
            'record_id' => $chapter->getKey(),
            'parent_id' => $parent->getKey(),
            'parent_root_id' => $parent->site_root_id,
        ]);

        $controller->listGetWidget()->onReorder();
    }

    /**
     * makeSite creates an extra site with a code.
     */
    protected function makeSite(string $code): SiteDefinition
    {
        $site = new SiteDefinition;
        $site->name = 'Site ' . $code;
        $site->code = 'site-' . $code;
        $site->locale = 'en';
        $site->is_enabled = true;
        $site->is_enabled_edit = true;
        $site->save();

        Site::resetCache();

        return $site;
    }

    /**
     * makePost
     */
    protected function makePost(): EntryRecord
    {
        request()->request->replace();

        $post = EntryRecord::inSection('UnitTest\Post');
        $post->setDefaultContentGroup();

        return $post;
    }

    /**
     * mergePostback
     */
    protected function mergePostback(array $data): void
    {
        request()->setMethod('POST');
        request()->request->add($data);
    }
}
