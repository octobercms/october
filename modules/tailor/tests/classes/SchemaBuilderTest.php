<?php

use System\Models\SiteDefinition;
use Tailor\Models\EntryRecord;
use Tailor\Models\ContentSchema;
use Tailor\Classes\FieldManager;
use Tailor\Classes\SchemaPruner;
use Tailor\Classes\SchemaBuilder;
use Tailor\Classes\BlueprintIndexer;
use Tailor\Classes\Blueprint\EntryBlueprint;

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
     * testIndexedFieldGetsDatabaseIndex ensures a field with the index property has its column indexed.
     */
    public function testIndexedFieldGetsDatabaseIndex()
    {
        $blueprint = $this->makeIndexBlueprint();

        $this->migrateIndexBlueprint($blueprint, [
            'code' => ['type' => 'text', 'index' => true],
            'notes' => ['type' => 'textarea'],
        ]);

        $this->assertEquals(['code'], $this->getIndexedFieldNames($blueprint, ['code', 'notes']));
    }

    /**
     * testIndexedFieldTypes ensures fields stored as text, number, boolean and date columns can be indexed.
     */
    public function testIndexedFieldTypes()
    {
        $blueprint = $this->makeIndexBlueprint();
        $fields = [
            'code' => ['type' => 'text', 'index' => true],
            'summary' => ['type' => 'textarea', 'index' => true],
            'quantity' => ['type' => 'number', 'index' => true],
            'is_featured' => ['type' => 'switch', 'index' => true],
            'starts_at' => ['type' => 'datepicker', 'index' => true],
        ];

        $this->migrateIndexBlueprint($blueprint, $fields);

        $this->assertEquals(array_keys($fields), $this->getIndexedFieldNames($blueprint, array_keys($fields)));
    }

    /**
     * testIndexFollowsTheIndexProperty ensures an index is added and dropped as the property changes on an existing field.
     */
    public function testIndexFollowsTheIndexProperty()
    {
        $blueprint = $this->makeIndexBlueprint();

        $this->migrateIndexBlueprint($blueprint, ['code' => ['type' => 'text']]);
        $this->assertEquals([], $this->getIndexedFieldNames($blueprint, ['code']));

        $this->assertGreaterThan(0, $this->migrateIndexBlueprint($blueprint, ['code' => ['type' => 'text', 'index' => true]]));
        $this->assertEquals(['code'], $this->getIndexedFieldNames($blueprint, ['code']));

        $this->assertEquals(0, $this->migrateIndexBlueprint($blueprint, ['code' => ['type' => 'text', 'index' => true]]));

        $this->assertGreaterThan(0, $this->migrateIndexBlueprint($blueprint, ['code' => ['type' => 'text']]));
        $this->assertEquals([], $this->getIndexedFieldNames($blueprint, ['code']));
    }

    /**
     * testChangedFieldTypeKeepsItsIndex ensures an indexed field keeps its index when its column type changes.
     */
    public function testChangedFieldTypeKeepsItsIndex()
    {
        $blueprint = $this->makeIndexBlueprint();

        $this->migrateIndexBlueprint($blueprint, ['code' => ['type' => 'text', 'index' => true]]);
        $this->migrateIndexBlueprint($blueprint, ['code' => ['type' => 'number', 'index' => true]]);

        $this->assertEquals(['code'], $this->getIndexedFieldNames($blueprint, ['code']));
    }

    /**
     * testRemovedIndexedFieldCanBePruned ensures the index of a removed field is dropped so its column can be pruned.
     */
    public function testRemovedIndexedFieldCanBePruned()
    {
        $blueprint = $this->makeIndexBlueprint();
        $tableName = $blueprint->getContentTableName();

        $this->migrateIndexBlueprint($blueprint, [
            'code' => ['type' => 'text', 'index' => true],
            'notes' => ['type' => 'text'],
        ]);

        $this->migrateIndexBlueprint($blueprint, ['notes' => ['type' => 'text']]);

        $droppedColumns = array_filter(Schema::getColumnListing($tableName), fn ($column) => str_starts_with($column, 'x_code_'));
        $this->assertCount(1, $droppedColumns);
        $this->assertEquals([], $this->getIndexedFieldNames($blueprint, $droppedColumns));

        SchemaPruner::pruneBlueprint($blueprint);

        $this->assertEquals([], array_intersect($droppedColumns, Schema::getColumnListing($tableName)));
    }

    /**
     * testLongFieldNameIndexFitsIdentifierLimit ensures long field names still produce a valid index name.
     */
    public function testLongFieldNameIndexFitsIdentifierLimit()
    {
        $blueprint = $this->makeIndexBlueprint();
        $fieldName = 'external_reference_code_for_lookups';

        $this->migrateIndexBlueprint($blueprint, [$fieldName => ['type' => 'text', 'index' => true]]);

        $this->assertEquals([$fieldName], $this->getIndexedFieldNames($blueprint, [$fieldName]));

        foreach (Schema::getIndexes($blueprint->getContentTableName()) as $index) {
            $this->assertLessThanOrEqual(63, strlen($index['name']));
        }
    }

    /**
     * testExistingColumnIndexIsNotDuplicated ensures an index added by a custom migration is reused and left alone.
     */
    public function testExistingColumnIndexIsNotDuplicated()
    {
        $blueprint = $this->makeIndexBlueprint();
        $tableName = $blueprint->getContentTableName();

        $this->migrateIndexBlueprint($blueprint, ['code' => ['type' => 'number']]);

        Schema::table($tableName, fn ($table) => $table->index('code', 'custom_code_lookup'));

        $this->migrateIndexBlueprint($blueprint, ['code' => ['type' => 'number', 'index' => true]]);
        $this->assertEquals(['custom_code_lookup'], $this->getFieldIndexNames($tableName, 'code'));

        $this->migrateIndexBlueprint($blueprint, ['code' => ['type' => 'number']]);
        $this->assertEquals(['custom_code_lookup'], $this->getFieldIndexNames($tableName, 'code'));
    }

    /**
     * testBaseIdentifierBackfillSharesAcrossCopies ensures existing records get a base identifier, shared by their site copies and drafts.
     */
    public function testBaseIdentifierBackfillSharesAcrossCopies()
    {
        $this->makeSite('other');

        $parent = $this->makeEntry('UnitTest\Chapter', 'Parent');
        $sibling = $this->makeEntry('UnitTest\Chapter', 'Sibling');

        $post = EntryRecord::inSection('UnitTest\Post');
        $post->title = 'Post';
        $post->slug = 'post';
        $post->save();
        $draft = $post->createNewDraft(['name' => 'Draft']);

        Db::table($parent->getTable())->update(['baseid' => null]);
        Db::table($post->getTable())->update(['baseid' => null]);

        BlueprintIndexer::instance()->migrateBlueprint($parent->getBlueprintDefinition());
        BlueprintIndexer::instance()->migrateBlueprint($post->getBlueprintDefinition());

        // The root record and its copy in the other site
        $parentIds = $this->getBaseIdentifiers($parent->getTable(), 'site_root_id', $parent->getKey());
        $this->assertCount(2, $parentIds);
        $this->assertCount(1, array_unique($parentIds));
        $this->assertNotEmpty($parentIds[0]);

        // Another record gets its own identifier
        $siblingIds = $this->getBaseIdentifiers($sibling->getTable(), 'site_root_id', $sibling->getKey());
        $this->assertCount(2, $siblingIds);
        $this->assertCount(1, array_unique($siblingIds));
        $this->assertNotEquals($parentIds[0], $siblingIds[0]);

        // The primary record and its draft
        $postIds = $this->getBaseIdentifiers($post->getTable(), 'primary_id', $post->getKey());
        $this->assertNotEquals($post->getKey(), $draft->getKey());
        $this->assertCount(2, $postIds);
        $this->assertCount(1, array_unique($postIds));
        $this->assertNotEmpty($postIds[0]);
    }

    /**
     * getBaseIdentifiers returns the base identifiers of a record and the rows that refer to it by a column.
     */
    protected function getBaseIdentifiers(string $tableName, string $column, int $id): array
    {
        return Db::table($tableName)
            ->where(fn ($query) => $query->where('id', $id)->orWhere($column, $id))
            ->orderBy('id')
            ->pluck('baseid')
            ->all();
    }

    /**
     * makeIndexBlueprint returns an unsaved entry blueprint with its own content table.
     */
    protected function makeIndexBlueprint(): EntryBlueprint
    {
        return new EntryBlueprint([
            'uuid' => 'unittest-index-' . substr(md5($this->getName()), 0, 8),
            'handle' => 'UnitTest\IndexTest',
            'type' => 'entry',
            'name' => 'Index Test',
        ]);
    }

    /**
     * migrateIndexBlueprint migrates the blueprint content table for a set of fields, returning the number of actions.
     */
    protected function migrateIndexBlueprint(EntryBlueprint $blueprint, array $fields): int
    {
        $fieldset = FieldManager::instance()->makeFieldset(['fields' => $fields]);

        return SchemaBuilder::migrateBlueprint($blueprint, $fieldset);
    }

    /**
     * getIndexedFieldNames returns the given columns that have an index of their own.
     */
    protected function getIndexedFieldNames(EntryBlueprint $blueprint, array $fieldNames): array
    {
        $tableName = $blueprint->getContentTableName();

        return array_values(array_filter($fieldNames, fn ($fieldName) => $this->getFieldIndexNames($tableName, $fieldName)));
    }

    /**
     * getFieldIndexNames returns the names of the indexes covering only the given column.
     */
    protected function getFieldIndexNames(string $tableName, string $fieldName): array
    {
        $result = [];

        foreach (Schema::getIndexes($tableName) as $index) {
            if ($index['columns'] === [$fieldName]) {
                $result[] = $index['name'];
            }
        }

        return $result;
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
