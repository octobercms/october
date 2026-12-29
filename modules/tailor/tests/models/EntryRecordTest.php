<?php

use System\Models\File;
use System\Models\SiteDefinition;
use Tailor\Models\EntryRecord;
use Tailor\Models\RepeaterItem;
use Tailor\Classes\Scopes\DraftableScope;
use October\Rain\Database\ModelException;

class EntryRecordTest extends PluginTestCase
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
     * testHiddenCoreFieldsDropRequiredRules covers programmatic saves against a blueprint
     * that hides title and slug, the backend form is not the only enforcement path
     */
    public function testHiddenCoreFieldsDropRequiredRules()
    {
        $note = EntryRecord::inSection('UnitTest\Note');
        $note->content = 'Some content';
        $note->save();

        $this->assertTrue($note->exists);
        $this->assertArrayNotHasKey('title', $note->rules);
        $this->assertArrayNotHasKey('slug', $note->rules);
    }

    /**
     * testHiddenCoreFieldsKeepOtherRules
     */
    public function testHiddenCoreFieldsKeepOtherRules()
    {
        $note = EntryRecord::inSection('UnitTest\Note');

        $this->expectException(ModelException::class);
        $this->expectExceptionMessage('content');

        $note->save();
    }

    /**
     * testOtherGroupFieldsDropRules covers a record saving without the fields that only another entry type defines
     */
    public function testOtherGroupFieldsDropRules()
    {
        $heading = EntryRecord::inSection('UnitTest\Menu');
        $heading->title = 'Company';
        $heading->content_group = 'menu_heading';
        $heading->save();

        $this->assertTrue($heading->exists);
        $this->assertArrayNotHasKey('reference', $heading->rules);
    }

    /**
     * testOwnGroupFieldsKeepRules
     */
    public function testOwnGroupFieldsKeepRules()
    {
        $item = EntryRecord::inSection('UnitTest\Menu');
        $item->title = 'About Us';
        $item->content_group = 'menu_item';

        $this->expectException(ModelException::class);
        $this->expectExceptionMessage('reference');

        $item->save();
    }

    /**
     * testOtherGroupModifiersKeepCoreRules covers a core field keeping its rules when only another entry type modifies it
     */
    public function testOtherGroupModifiersKeepCoreRules()
    {
        $item = EntryRecord::inSection('UnitTest\Menu');
        $item->title = 'About Us';
        $item->content_group = 'menu_item';
        $item->reference = 'october://cms-page@link/about';
        $item->save();

        $this->assertTrue($item->exists);
        $this->assertArrayHasKey('slug', $item->rules);
    }

    /**
     * testVisibleSlugAutoGeneratesWhenOmitted covers new records no longer being
     * mistaken for drafts, which skipped the slug generator before the first save
     */
    public function testVisibleSlugAutoGeneratesWhenOmitted()
    {
        $post = EntryRecord::inSection('UnitTest\Post');
        $post->title = 'Needs A Slug';
        $post->content_group = 'regular_post';
        $post->save();

        $this->assertTrue($post->exists);
        $this->assertStringStartsWith('needs-a-slug', $post->slug);
    }

    /**
     * testUniqueSlugEnforcedOnNewRecords ensures unique_site is no longer silently
     * removed from new records misread as drafts
     */
    public function testUniqueSlugEnforcedOnNewRecords()
    {
        $first = EntryRecord::inSection('UnitTest\Post');
        $first->title = 'Original';
        $first->slug = 'same-slug';
        $first->content_group = 'regular_post';
        $first->save();

        $second = EntryRecord::inSection('UnitTest\Post');
        $second->title = 'Duplicate';
        $second->slug = 'same-slug';
        $second->content_group = 'regular_post';

        $this->expectException(ModelException::class);
        $this->expectExceptionMessage('slug');

        $second->save();
    }

    /**
     * testForceDeleteCleansUpOtherSites ensures the copies of a deleted record in the other sites clean up their subpages, files and synced repeater items.
     */
    public function testForceDeleteCleansUpOtherSites()
    {
        $otherSite = $this->makeSite('other');

        [$parent, $child] = $this->makeChapterWithChild();
        $otherParent = $parent->findForSite($otherSite->id);

        // The cover is translatable, so the other site holds its own file
        $coverPath = Site::withContext($otherSite->id, function () use ($otherParent) {
            $cover = (new File)->fromData('cover', 'cover.txt');
            $cover->save();
            $otherParent->cover()->add($cover);

            return $cover->getLocalPath();
        });

        // The links are synced, so every site holds its own items
        $parent->links()->create(['url' => 'https://octobercms.com']);
        $parent->save(['propagate' => true]);

        $linkQuery = Db::table($parent->links()->getRelated()->getTable())
            ->where('host_field', 'links')
            ->whereIn('host_id', [$parent->getKey(), $otherParent->getKey()]);

        $this->assertEquals(2, $linkQuery->count());
        $this->assertFileExists($coverPath);

        $parent->forceDelete();

        $coverExists = file_exists($coverPath);
        @unlink($coverPath);

        $this->assertNull($parent->findForSite($otherSite->id));
        $this->assertTrue($child->findForSite($otherSite->id)->trashed());
        $this->assertFalse($coverExists);
        $this->assertEquals(0, $linkQuery->count());
    }

    /**
     * testSoftDeleteTrashesSubpagesInOtherSites ensures the subpages of a trashed record are trashed in the other sites too.
     */
    public function testSoftDeleteTrashesSubpagesInOtherSites()
    {
        $otherSite = $this->makeSite('other');

        [$parent, $child] = $this->makeChapterWithChild();

        $parent->delete();

        $this->assertTrue($parent->findForSite($otherSite->id)->trashed());
        $this->assertTrue($child->findForSite($otherSite->id)->trashed());
    }

    /**
     * testRestoreBringsBackOtherSites ensures restoring a trashed record restores its copies in the other sites, back in their place in the tree with their subpages.
     */
    public function testRestoreBringsBackOtherSites()
    {
        $otherSite = $this->makeSite('other');

        [$parent, $child] = $this->makeChapterWithChild();
        $this->makeChapter('Sibling');

        $otherTree = $this->getChapterTree($parent, $otherSite->id);
        $this->assertCount(3, $otherTree);

        $parent->delete();
        $this->assertCount(1, $this->getChapterTree($parent, $otherSite->id));

        $parent->restore();

        $this->assertFalse($parent->findForSite($otherSite->id)->trashed());
        $this->assertFalse($child->findForSite($otherSite->id)->trashed());
        $this->assertEquals($otherTree, $this->getChapterTree($parent, $otherSite->id));
    }

    /**
     * testRestoreKeepsLiveSubpagesInOtherSites ensures a copy that was trashed without leaving the tree returns to its place around its live subpages.
     */
    public function testRestoreKeepsLiveSubpagesInOtherSites()
    {
        $otherSite = $this->makeSite('other');

        [$parent, $child] = $this->makeChapterWithChild();
        $this->makeChapter('Sibling');

        $otherTree = $this->getChapterTree($parent, $otherSite->id);

        // Older versions trashed the copies in other sites without their events
        Db::table($parent->getTable())
            ->where('id', $parent->findForSite($otherSite->id)->getKey())
            ->update(['deleted_at' => $parent->freshTimestamp()]);

        $parent->delete();
        $this->assertCount(2, $this->getChapterTree($parent, $otherSite->id));

        $parent->restore();

        $this->assertFalse($parent->findForSite($otherSite->id)->trashed());
        $this->assertEquals($otherTree, $this->getChapterTree($parent, $otherSite->id));
    }

    /**
     * testDeleteWithoutTrashRemovesSubpages ensures a structure that has no trash deletes the subpages of a deleted record along with what they own.
     */
    public function testDeleteWithoutTrashRemovesSubpages()
    {
        [$parent, $child, $grandchild, $sibling] = $this->makeFolderTree();

        $parent->delete();

        $this->assertEquals(
            [[$sibling->getKey(), null, 1, 2]],
            $this->getFolderRows($parent, $parent->site_id)
        );
        $this->assertEquals(0, $this->countFolderNotes($parent));
    }

    /**
     * testDeleteWithoutTrashRemovesSubpagesInOtherSites ensures a structure that has no trash deletes the subpages in the other sites too.
     */
    public function testDeleteWithoutTrashRemovesSubpagesInOtherSites()
    {
        $otherSite = $this->makeSite('other');

        [$parent, $child, $grandchild, $sibling] = $this->makeFolderTree();
        $otherSibling = $sibling->findForSite($otherSite->id);

        $this->assertCount(4, $this->getFolderRows($parent, $otherSite->id));

        $parent->delete();

        $this->assertEquals(
            [[$sibling->getKey(), null, 1, 2]],
            $this->getFolderRows($parent, $parent->site_id)
        );
        $this->assertEquals(
            [[$otherSibling->getKey(), null, 1, 2]],
            $this->getFolderRows($parent, $otherSite->id)
        );
        $this->assertEquals(0, $this->countFolderNotes($parent));
    }

    /**
     * testDeleteWithoutTrashKeepsSiblingsOfDraftParent ensures deleting a saved new draft with subpages leaves the records after it alone.
     */
    public function testDeleteWithoutTrashKeepsSiblingsOfDraftParent()
    {
        $otherSite = $this->makeSite('other');

        $parent = EntryRecord::inSection('UnitTest\Folder');
        $parent->title = 'Parent';
        $parent->slug = 'parent';
        $parent->saveAsFirstDraft();
        $parent->setDraftCommit([]);
        $parent->save(['propagate' => true]);

        $this->assertEquals(DraftableScope::MODE_NEW_SAVED, $parent->draft_mode);

        $child = $this->makeFolder('Child', $parent);
        $this->makeFolder('Grandchild', $child);
        $sibling = $this->makeFolder('Sibling');
        $nextSibling = $this->makeFolder('Next Sibling');
        $otherSibling = $sibling->findForSite($otherSite->id);
        $otherNextSibling = $nextSibling->findForSite($otherSite->id);

        $this->assertCount(5, $this->getFolderRows($parent, $otherSite->id));

        // Find the draft the way the backend form does, with its subpages in place
        $parent = EntryRecord::inSection('UnitTest\Folder')->withSavedDrafts()->find($parent->getKey());
        $parent->delete();

        $this->assertEquals(
            [
                [$sibling->getKey(), null, 1, 2],
                [$nextSibling->getKey(), null, 3, 4],
            ],
            $this->getFolderRows($parent, $parent->site_id)
        );
        $this->assertEquals(
            [
                [$otherSibling->getKey(), null, 1, 2],
                [$otherNextSibling->getKey(), null, 3, 4],
            ],
            $this->getFolderRows($parent, $otherSite->id)
        );
    }

    /**
     * testDeleteRemovesSharedEntriesJoins ensures deleting a record removes the joins of its shared entries fields in every site.
     */
    public function testDeleteRemovesSharedEntriesJoins()
    {
        $this->makeSite('other');

        $author = EntryRecord::inSection('UnitTest\Author');
        $author->title = 'Author';
        $author->slug = 'author';
        $author->save();

        $bulletin = EntryRecord::inSection('UnitTest\Bulletin');
        $bulletin->title = 'Bulletin';
        $bulletin->slug = 'bulletin';
        $bulletin->save(['propagate' => true]);

        $folder = $this->makeFolder('Parent');
        $folder->authors()->add($author);
        $folder->bulletins()->add($bulletin);
        $folder->save(['propagate' => true]);

        // A multisite section is joined in every site, any other section is joined once
        $joinQuery = Db::table($folder->getBlueprintDefinition()->getJoinTableName());
        $this->assertEquals(3, $joinQuery->count());

        $folder->delete();

        $this->assertEquals(0, $joinQuery->count());
    }

    /**
     * testNestedSyncedRepeaterKeepsItemsForEachSite ensures a synced repeater inside a synced repeater holds its own linked items in every site.
     */
    public function testNestedSyncedRepeaterKeepsItemsForEachSite()
    {
        $otherSite = $this->makeSite('other');

        $chapter = $this->makeChapter('Parent');
        $block = $this->addRepeaterItem($chapter, 'blocks', ['content_group' => 'text_block']);
        $item = $this->addRepeaterItem($block, 'text_items', ['label' => 'First', 'url' => '/first']);
        $chapter->save(['propagate' => true]);

        $otherChapter = $chapter->findForSite($otherSite->id);
        $otherBlock = $block->findForSite($otherSite->id);

        $this->assertEquals($otherChapter->getKey(), $otherBlock->host_id);
        $this->assertEquals(
            [[$otherSite->id, $item->getKey(), 'First', '/first']],
            $this->getBlockItemRows($otherBlock)
        );

        // An item added in the other site joins the items that are already there
        $otherItem = Site::withContext($otherSite->id, function () use ($otherChapter) {
            $otherItem = $this->addRepeaterItem($otherChapter->blocks->first(), 'text_items', ['label' => 'Second', 'url' => '/second']);
            $otherChapter->save(['propagate' => true]);

            return $otherItem;
        });

        $this->assertEquals(
            [
                [$chapter->site_id, $item->getKey(), 'First', '/first'],
                [$chapter->site_id, $otherItem->getKey(), 'Second', '/second'],
            ],
            $this->getBlockItemRows($block)
        );
        $this->assertEquals(
            [
                [$otherSite->id, $item->getKey(), 'First', '/first'],
                [$otherSite->id, $otherItem->getKey(), 'Second', '/second'],
            ],
            $this->getBlockItemRows($otherBlock)
        );

        // A shared field follows the item while a translatable field stays with its site
        $item->forceFill(['label' => 'Premier', 'url' => '/premier'])->save();
        $chapter->save(['propagate' => true]);

        $this->assertEquals(
            [$otherSite->id, $item->getKey(), 'First', '/premier'],
            $this->getBlockItemRows($otherBlock)[0]
        );
    }

    /**
     * testDuplicateKeepsNestedSyncedRepeaterItems ensures a duplicated record keeps the items of a synced repeater inside a synced repeater in every site.
     */
    public function testDuplicateKeepsNestedSyncedRepeaterItems()
    {
        $otherSite = $this->makeSite('other');

        $chapter = $this->makeChapter('Parent');
        $block = $this->addRepeaterItem($chapter, 'blocks', ['content_group' => 'text_block']);
        $this->addRepeaterItem($block, 'text_items', ['label' => 'First', 'url' => '/first']);
        $chapter->save(['propagate' => true]);

        $copy = $chapter->duplicateRecord();
        $copy->save(['propagate' => true]);

        $copyBlock = $copy->blocks()->first();
        $copyItem = $copyBlock->text_items()->first();

        $this->assertNotNull($copyItem);
        $this->assertEquals(
            [[$copy->site_id, $copyItem->getKey(), 'First', '/first']],
            $this->getBlockItemRows($copyBlock)
        );
        $this->assertEquals(
            [[$otherSite->id, $copyItem->getKey(), 'First', '/first']],
            $this->getBlockItemRows($copyBlock->findForSite($otherSite->id))
        );
    }

    /**
     * testSyncedRepeaterGroupsKeepTheirOwnFields ensures an item of a grouped synced repeater is not given the fields of the other groups.
     */
    public function testSyncedRepeaterGroupsKeepTheirOwnFields()
    {
        $otherSite = $this->makeSite('other');

        $chapter = $this->makeChapter('Parent');
        $text = $this->addRepeaterItem($chapter, 'blocks', ['content_group' => 'text_block', 'text_body' => 'Body', 'text_anchor' => 'intro']);
        $quote = $this->addRepeaterItem($chapter, 'blocks', ['content_group' => 'quote_block', 'quote_body' => 'Quote', 'quote_source' => 'Author']);
        $chapter->save(['propagate' => true]);

        // A save in either site propagates to the items that exist in the other
        $otherChapter = $chapter->findForSite($otherSite->id);
        Site::withContext($otherSite->id, fn () => $otherChapter->save(['propagate' => true]));

        $text->forceFill(['text_body' => 'Changed', 'text_anchor' => 'changed'])->save();
        $chapter->save(['propagate' => true]);

        $this->assertEquals(['text_anchor' => 'changed', 'text_body' => 'Changed'], $this->getRepeaterItemContent($text));
        $this->assertEquals(['quote_body' => 'Quote', 'quote_source' => 'Author'], $this->getRepeaterItemContent($quote));
        $this->assertEquals(
            ['text_anchor' => 'changed', 'text_body' => 'Body'],
            $this->getRepeaterItemContent($text->findForSite($otherSite->id))
        );
        $this->assertEquals(
            ['quote_body' => 'Quote', 'quote_source' => 'Author'],
            $this->getRepeaterItemContent($quote->findForSite($otherSite->id))
        );
    }

    /**
     * testRepeaterItemUsesValidationMessagesAndNames ensures the validation messages and names of a repeater's fields reach the item.
     */
    public function testRepeaterItemUsesValidationMessagesAndNames()
    {
        $note = EntryRecord::inSection('UnitTest\Note');
        $link = $note->makeRelation('links');

        try {
            $link->save();
            $this->fail('The repeater item should not save without its required fields.');
        }
        catch (ModelException $ex) {
            $errors = $ex->getErrors();
        }

        $this->assertEquals(['Each link needs an address.'], $errors->get('url'));
        $this->assertStringContainsString('Link caption', $errors->first('caption'));
    }

    /**
     * testBaseIdentifierGeneratedWhenEnabled ensures records of a blueprint using a base identifier get a random lookup key.
     */
    public function testBaseIdentifierGeneratedWhenEnabled()
    {
        $post = $this->makePost('First');
        $other = $this->makePost('Second');

        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_-]{11}$/', $post->baseid);
        $this->assertNotEquals($post->baseid, $other->baseid);
        $this->assertEquals($post->getKey(), EntryRecord::inSection('UnitTest\Post')->where('baseid', $post->baseid)->value('id'));
        $this->assertEquals($post->baseid, $post->makePageUrlParams()['baseid']);
    }

    /**
     * testBaseIdentifierSkippedWhenDisabled ensures records of other blueprints are left without a base identifier.
     */
    public function testBaseIdentifierSkippedWhenDisabled()
    {
        $author = EntryRecord::inSection('UnitTest\Author');
        $author->title = 'Jeff';
        $author->slug = 'jeff';
        $author->save();

        $this->assertNull(Db::table($author->getTable())->where('id', $author->getKey())->value('baseid'));
        $this->assertArrayNotHasKey('baseid', $author->makePageUrlParams());
    }

    /**
     * testBaseIdentifierSharedWithDrafts ensures a draft keeps the base identifier of its record.
     */
    public function testBaseIdentifierSharedWithDrafts()
    {
        $post = $this->makePost('First');
        $draft = $post->createNewDraft(['name' => 'Draft']);

        $this->assertNotEquals($post->getKey(), $draft->getKey());
        $this->assertEquals($post->baseid, $draft->baseid);
    }

    /**
     * testBaseIdentifierSharedWithOtherSites ensures the site copies of a record keep its base identifier.
     */
    public function testBaseIdentifierSharedWithOtherSites()
    {
        $otherSite = $this->makeSite('other');

        $chapter = $this->makeChapter('Parent');

        $this->assertNotNull($chapter->baseid);
        $this->assertEquals($chapter->baseid, $chapter->findForSite($otherSite->id)->baseid);
    }

    /**
     * testDuplicateGetsNewBaseIdentifier ensures a duplicated record gets its own base identifier, shared by its site copies.
     */
    public function testDuplicateGetsNewBaseIdentifier()
    {
        $otherSite = $this->makeSite('other');

        $chapter = $this->makeChapter('Parent');

        $copy = $chapter->duplicateRecord();
        $copy->save(['propagate' => true]);

        $this->assertNotNull($copy->baseid);
        $this->assertNotEquals($chapter->baseid, $copy->baseid);
        $this->assertEquals($copy->baseid, $copy->findForSite($otherSite->id)->baseid);
    }

    /**
     * makePost saves a stream entry with a title.
     */
    protected function makePost(string $title): EntryRecord
    {
        $post = EntryRecord::inSection('UnitTest\Post');
        $post->title = $title;
        $post->slug = strtolower($title);
        $post->save();

        return $post;
    }

    /**
     * getRepeaterItemContent returns the stored content of a repeater item with its fields in order of name.
     */
    protected function getRepeaterItemContent(RepeaterItem $item): array
    {
        $content = json_decode(Db::table($item->getTable())->where('id', $item->getKey())->value('content_value'), true);

        ksort($content);

        return $content;
    }

    /**
     * addRepeaterItem saves a new item in a repeater field of a record or of another repeater item.
     */
    protected function addRepeaterItem($host, string $fieldName, array $attributes): RepeaterItem
    {
        $item = $host->makeRelation($fieldName);
        $item->forceFill($attributes);
        $item->save();

        $host->$fieldName()->add($item);

        return $item;
    }

    /**
     * getBlockItemRows returns the items held by a block as their site, linked item, label and url.
     */
    protected function getBlockItemRows(RepeaterItem $block): array
    {
        return Db::table($block->getTable())
            ->where('host_field', 'text_items')
            ->where('host_id', $block->getKey())
            ->orderBy('id')
            ->get()
            ->map(function ($row) {
                $content = json_decode($row->content_value, true);

                return [(int) $row->site_id, (int) $row->site_root_id, $content['label'] ?? null, $content['url'] ?? null];
            })
            ->all();
    }

    /**
     * makeFolderTree saves a parent, child and grandchild with a sibling after them, where the subpages hold a note each.
     */
    protected function makeFolderTree(): array
    {
        $parent = $this->makeFolder('Parent');
        $child = $this->makeFolder('Child', $parent);
        $grandchild = $this->makeFolder('Grandchild', $child);
        $sibling = $this->makeFolder('Sibling');

        foreach ([$child, $grandchild] as $folder) {
            $folder->notes()->create(['note' => 'Remember']);
            $folder->save(['propagate' => true]);
        }

        $this->assertEquals(2, $this->countFolderNotes($parent));

        return [$parent, $child, $grandchild, $sibling];
    }

    /**
     * makeFolder saves an entry in a synced structure that has no trash, with a copy in every site.
     */
    protected function makeFolder(string $title, ?EntryRecord $parent = null): EntryRecord
    {
        $folder = EntryRecord::inSection('UnitTest\Folder');
        $folder->title = $title;
        $folder->slug = strtolower($title);

        if ($parent) {
            $folder->parent_id = $parent->getKey();
        }

        $folder->save(['propagate' => true]);

        return $folder;
    }

    /**
     * getFolderRows returns every folder row of a site as its id, parent, left and right, including rows left in the trash.
     */
    protected function getFolderRows(EntryRecord $folder, int $siteId): array
    {
        return Db::table($folder->getTable())
            ->where('site_id', $siteId)
            ->orderBy('nest_left')
            ->get()
            ->map(fn ($row) => [(int) $row->id, $row->parent_id, (int) $row->nest_left, (int) $row->nest_right])
            ->all();
    }

    /**
     * countFolderNotes returns the number of notes held by the folders of every site.
     */
    protected function countFolderNotes(EntryRecord $folder): int
    {
        return Db::table($folder->notes()->getRelated()->getTable())
            ->where('host_field', 'notes')
            ->count();
    }

    /**
     * getChapterTree returns the live chapters of a site with their place in the tree.
     */
    protected function getChapterTree(EntryRecord $chapter, int $siteId): array
    {
        return Db::table($chapter->getTable())
            ->where('site_id', $siteId)
            ->whereNull('deleted_at')
            ->orderBy('nest_left')
            ->get(['id', 'parent_id', 'nest_left', 'nest_right'])
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    /**
     * makeChapterWithChild saves a synced parent and child chapter, with a copy in every site.
     */
    protected function makeChapterWithChild(): array
    {
        $parent = $this->makeChapter('Parent');

        $child = $this->makeChapter('Child');
        $child->parent_id = $parent->getKey();
        $child->save(['propagate' => true]);

        return [$parent, $child];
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
}
