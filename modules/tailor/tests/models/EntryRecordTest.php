<?php

use System\Models\File;
use System\Models\SiteDefinition;
use Tailor\Models\EntryRecord;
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
