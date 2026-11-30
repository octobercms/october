<?php

use System\Models\SiteDefinition;
use Tailor\Models\EntryRecord;
use Tailor\Models\ContentSchema;
use Tailor\Classes\BlueprintIndexer;

class SchemaBuilderTest extends PluginTestCase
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
     * testBecomingStructureNumbersTheTree ensures a section that becomes a structure has its entries placed in the tree.
     */
    public function testBecomingStructureNumbersTheTree()
    {
        $this->makeSite('other');

        $parent = $this->makeTree('UnitTest\Category');

        $this->revertToEntrySection($parent);

        BlueprintIndexer::instance()->migrateBlueprint($parent->getBlueprintDefinition());

        $this->assertEquals(
            ['Parent' => [1, 4, 0], 'Child' => [2, 3, 1], 'Sibling' => [5, 6, 0]],
            $this->getTreeNesting($parent)
        );
    }

    /**
     * testBecomingStructureNumbersTheTreeOfEachSite ensures a multisite section that becomes a structure has its entries placed in the tree of every site.
     */
    public function testBecomingStructureNumbersTheTreeOfEachSite()
    {
        $otherSite = $this->makeSite('other');

        $parent = $this->makeTree('UnitTest\Chapter');

        $this->revertToEntrySection($parent);

        BlueprintIndexer::instance()->migrateBlueprint($parent->getBlueprintDefinition());

        $expected = ['Parent' => [1, 4, 0], 'Child' => [2, 3, 1], 'Sibling' => [5, 6, 0]];

        $this->assertEquals($expected, $this->getTreeNesting($parent, $parent->site_id));
        $this->assertEquals($expected, $this->getTreeNesting($parent, $otherSite->id));
    }

    /**
     * revertToEntrySection leaves the entries of a section as an entry section stores them, with no place in a tree.
     */
    protected function revertToEntrySection(EntryRecord $record): void
    {
        Db::table($record->getTable())->update(['nest_left' => null, 'nest_right' => null, 'nest_depth' => null]);

        $schema = ContentSchema::findRecord($record->getTable());
        $schema->meta = ['blueprint_type' => 'entry'] + $schema->meta;
        $schema->save();
    }

    /**
     * getTreeNesting returns the left, right and depth of every entry in a section by its title, for one site when given.
     */
    protected function getTreeNesting(EntryRecord $record, ?int $siteId = null): array
    {
        return Db::table($record->getTable())
            ->when($siteId, fn ($query) => $query->where('site_id', $siteId))
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn ($row) => [$row->title => [$row->nest_left, $row->nest_right, $row->nest_depth]])
            ->all();
    }

    /**
     * makeTree saves a parent with a child and a sibling after them, returning the parent.
     */
    protected function makeTree(string $handle): EntryRecord
    {
        $parent = $this->makeEntry($handle, 'Parent');
        $this->makeEntry($handle, 'Child', $parent);
        $this->makeEntry($handle, 'Sibling');

        return $parent;
    }

    /**
     * makeEntry saves a structure entry, with a copy in every site when the section is synced.
     */
    protected function makeEntry(string $handle, string $title, ?EntryRecord $parent = null): EntryRecord
    {
        $entry = EntryRecord::inSection($handle);
        $entry->title = $title;
        $entry->slug = strtolower($title);

        if ($parent) {
            $entry->parent_id = $parent->getKey();
        }

        $entry->save(['propagate' => true]);

        return $entry;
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
