<?php

use System\Models\SiteDefinition;
use Tailor\Models\EntryRecord;
use Tailor\Models\GlobalRecord;
use Tailor\Models\RepeaterItem;
use Illuminate\Support\Facades\Artisan;

class TailorPropagateTest extends PluginTestCase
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
     * testNewSiteGetsTheStructureTree ensures each copy in a new site sits under the copy of its parent, in the same order
     */
    public function testNewSiteGetsTheStructureTree()
    {
        $parent = $this->makeChapter('Parent');
        $child = $this->makeChapter('Child', $parent);
        $this->makeChapter('Grandchild', $child);
        $this->makeChapter('Second Child', $parent);
        $this->makeChapter('Sibling');

        $newSite = $this->makeSite('new');

        Artisan::call('tailor:propagate', ['--blueprint' => 'UnitTest\Chapter']);

        $this->assertCount(5, $this->getChapterTree($parent, $newSite->id));
        $this->assertEquals(
            $this->getChapterTree($parent, $parent->site_id),
            $this->getChapterTree($parent, $newSite->id)
        );
    }

    /**
     * testNewSiteGetsTheStructureTreeFromAnotherSource ensures the tree is kept when the source site holds copies of the records
     */
    public function testNewSiteGetsTheStructureTreeFromAnotherSource()
    {
        $sourceSite = $this->makeSite('source');

        $parent = $this->makeChapter('Parent');
        $child = $this->makeChapter('Child', $parent);
        $this->makeChapter('Grandchild', $child);

        $newSite = $this->makeSite('new');

        Artisan::call('tailor:propagate', ['--blueprint' => 'UnitTest\Chapter', '--site' => $sourceSite->id]);

        $this->assertCount(3, $this->getChapterTree($parent, $newSite->id));
        $this->assertEquals(
            $this->getChapterTree($parent, $sourceSite->id),
            $this->getChapterTree($parent, $newSite->id)
        );
    }

    /**
     * testNewSiteGetsSyncedRepeaterItems ensures a copy in a new site holds the items of its synced repeaters, nested ones included
     */
    public function testNewSiteGetsSyncedRepeaterItems()
    {
        $chapter = $this->makeChapter('Parent');
        $link = $this->addRepeaterItem($chapter, 'links', ['url' => '/link']);
        $block = $this->addRepeaterItem($chapter, 'blocks', ['content_group' => 'text_block', 'text_body' => 'Body']);
        $item = $this->addRepeaterItem($block, 'text_items', ['label' => 'First', 'url' => '/first']);

        $newSite = $this->makeSite('new');

        Artisan::call('tailor:propagate', ['--blueprint' => 'UnitTest\Chapter']);

        $newChapter = $chapter->findForSite($newSite->id);
        $this->assertEquals($newChapter->getKey(), $link->findForSite($newSite->id)?->host_id);
        $this->assertEquals($newChapter->getKey(), $block->findForSite($newSite->id)?->host_id);
        $this->assertEquals(
            [$block->findForSite($newSite->id)->getKey()],
            $this->getHostIds($item, $newSite->id)
        );
    }

    /**
     * testSavingNewSiteCopyKeepsSyncedRepeaterItems ensures a save of the new copy leaves the items of the other sites in place
     */
    public function testSavingNewSiteCopyKeepsSyncedRepeaterItems()
    {
        $chapter = $this->makeChapter('Parent');
        $link = $this->addRepeaterItem($chapter, 'links', ['url' => '/link']);

        $newSite = $this->makeSite('new');

        Artisan::call('tailor:propagate', ['--blueprint' => 'UnitTest\Chapter']);

        $newChapter = $chapter->findForSite($newSite->id);
        Site::withContext($newSite->id, fn () => $newChapter->save(['propagate' => true]));

        $this->assertEquals([$chapter->getKey()], $this->getHostIds($link, $chapter->site_id));
    }

    /**
     * testNewSiteGetsSyncedGlobals ensures a global that syncs its sites gets a copy in a new site, with its synced repeater items
     */
    public function testNewSiteGetsSyncedGlobals()
    {
        $global = GlobalRecord::findForGlobal('UnitTest\SharedSettings');
        $global->banner = 'Welcome';
        $global->save();
        $link = $this->addRepeaterItem($global, 'social_links', ['url' => '/social']);

        $newSite = $this->makeSite('new');

        Artisan::call('tailor:propagate', ['--blueprint' => 'UnitTest\SharedSettings']);

        $newGlobal = $global->findForSite($newSite->id);
        $this->assertNotNull($newGlobal);
        $this->assertEquals('Welcome', $newGlobal->banner);
        $this->assertEquals([$newGlobal->getKey()], $this->getHostIds($link, $newSite->id));
    }

    /**
     * getChapterTree returns the live chapters of a site in tree order by their root identifier, where -1 marks a parent from another site
     */
    protected function getChapterTree(EntryRecord $chapter, int $siteId): array
    {
        $rows = Db::table($chapter->getTable())
            ->where('site_id', $siteId)
            ->whereNull('deleted_at')
            ->orderBy('nest_left')
            ->get();

        $rootIds = $rows->pluck('site_root_id', 'id')->all();

        return $rows->map(fn ($row) => [
            (int) $row->site_root_id,
            $row->parent_id ? (int) ($rootIds[$row->parent_id] ?? -1) : null,
            (int) $row->nest_left,
            (int) $row->nest_right,
            (int) $row->nest_depth,
        ])->all();
    }

    /**
     * getHostIds returns the host of each copy of a repeater item in a site
     */
    protected function getHostIds(RepeaterItem $item, int $siteId): array
    {
        return Db::table($item->getTable())
            ->where('site_root_id', $item->site_root_id ?: $item->getKey())
            ->where('site_id', $siteId)
            ->pluck('host_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * addRepeaterItem saves a new item in a repeater field of a record or of another repeater item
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
     * makeChapter saves a synced structure entry, with a copy in every site
     */
    protected function makeChapter(string $title, ?EntryRecord $parent = null): EntryRecord
    {
        $chapter = EntryRecord::inSection('UnitTest\Chapter');
        $chapter->title = $title;
        $chapter->slug = Str::slug($title);

        if ($parent) {
            $chapter->parent_id = $parent->getKey();
        }

        $chapter->save(['propagate' => true]);

        return $chapter;
    }

    /**
     * makeSite creates an extra site with a code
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
