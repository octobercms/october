<?php namespace Tailor\Classes\SchemaBuilder;

use Db;
use Site;
use Schema;
use Tailor\Classes\Blueprint\EntryBlueprint;
use Tailor\Classes\Blueprint\StructureBlueprint;
use Tailor\Models\StructureRecord;
use Tailor\Models\EntryRecord;
use Exception;

/**
 * HasTablePatches
 *
 * @package october\tailor
 * @author Alexey Bobkov, Samuel Georges
 */
trait HasTablePatches
{
    /**
     * migrateTablePatches when certain conditions change
     */
    protected function migrateTablePatches()
    {
        $this->migrateRenameColumns();
        $this->migrateDropColumns();
        $this->migrateMetaData();

        $this->patchTableWhenBlueprintBecomesStructure();
        $this->patchTableWhenBlueprintBecomesMultisite();
        $this->patchTableWhenBlueprintUsesBaseIdentifier();
    }

    /**
     * migrateRenameColumns
     */
    protected function migrateRenameColumns()
    {
        $schemaObj = $this->getContentSchema();
        $changedFields = $schemaObj->getChangedFields();

        foreach ($changedFields as $fieldName => $details) {
            // Never touch a reserved field
            if (in_array($fieldName, $this->reservedFieldNames)) {
                continue;
            }

            $wantType = $details['type'] ?? null;
            if (!$wantType) {
                continue;
            }

            try {
                Schema::table($this->tableName, function($table) use ($fieldName, $wantType) {
                    $table->$wantType($fieldName)->nullable()->change();
                });
            }
            catch (Exception $ex) {
                $droppedName = 'x_'.$fieldName.'_'.hash('crc32', str_random());

                Schema::table($this->tableName, function($table) use ($fieldName, $droppedName) {
                    $table->renameColumn($fieldName, $droppedName);
                });

                Schema::table($this->tableName, function($table) use ($fieldName, $wantType) {
                    $table->$wantType($fieldName)->nullable();
                });

                $schemaObj->setDroppedColumn($fieldName, $droppedName, true);
            }

            $this->actionCount++;
        }
    }

    /**
     * migrateDropColumns
     */
    protected function migrateDropColumns()
    {
        $schemaObj = $this->getContentSchema();
        $droppedFields = $schemaObj->getDroppedFields();

        foreach ($droppedFields as $fieldName => $details) {
            // Never touch a reserved field
            if (in_array($fieldName, $this->reservedFieldNames)) {
                continue;
            }

            if (!$this->hasColumn($fieldName)) {
                continue;
            }

            $droppedName = 'x_'.$fieldName.'_'.hash('crc32', str_random());

            Schema::table($this->tableName, function($table) use ($fieldName, $droppedName) {
                $table->renameColumn($fieldName, $droppedName);
            });

            $schemaObj->setDroppedColumn($fieldName, $droppedName);

            $this->actionCount++;
        }
    }

    /**
     * migrateMetaData
     */
    protected function migrateMetaData()
    {
        if ($this->getContentSchema()->isMetaDirty()) {
            $this->actionCount++;
        }
    }

    /**
     * patchTableWhenBlueprintBecomesStructure
     */
    protected function patchTableWhenBlueprintBecomesStructure()
    {
        // Targeting structures
        if (!$this->blueprint instanceof StructureBlueprint) {
            return;
        }

        $schemaObj = $this->getContentSchema();

        // Nothing changed
        if (!$schemaObj->isMetaDirty('blueprint_type')) {
            return;
        }

        // Temporary patch to set the meta without doing the repair
        // @deprecated this can be removed if year >= 2024
        if ($schemaObj->getMetaData('blueprint_type') === null) {
            return;
        }

        // Reset the nested tree nesting columns
        if (!$this->blueprint->useMultisite()) {
            StructureRecord::inSectionUuid($this->blueprint->uuid)->resetTreeNesting();
            return;
        }

        // Each site has its own tree
        foreach (Site::listSiteIds() as $siteId) {
            Site::withContext($siteId, function() {
                StructureRecord::inSectionUuid($this->blueprint->uuid)->resetTreeNesting();
            });
        }
    }

    /**
     * patchTableWhenBlueprintBecomesMultisite
     */
    protected function patchTableWhenBlueprintBecomesMultisite()
    {
        // Targeting structures
        if (!$this->blueprint instanceof EntryBlueprint) {
            return;
        }

        if (!$this->blueprint->useMultisiteSync()) {
            return;
        }

        $schemaObj = $this->getContentSchema();

        // Nothing changed
        if (!$schemaObj->isMetaDirty('multisite_sync')) {
            return;
        }

        EntryRecord::inSectionUuid($this->blueprint->uuid)->chunkById(100, function($records) {
            foreach ($records as $record) {
                foreach ($record->getMultisiteSyncSites() as $siteId) {
                    // Context for nested trees and others
                    Site::withContext($siteId, function() use ($record, $siteId) {
                        // Context for relational data availability
                        Site::withGlobalContext(function() use ($record, $siteId) {
                            $record->propagateToSite($siteId);
                        });
                    });
                }
            }
        });
    }

    /**
     * patchTableWhenBlueprintUsesBaseIdentifier gives existing records a base identifier,
     * shared by the site copies, drafts and versions of the same record.
     */
    protected function patchTableWhenBlueprintUsesBaseIdentifier()
    {
        if (!$this->blueprint->useBaseIdentifier()) {
            return;
        }

        if (!Db::table($this->tableName)->whereNull('baseid')->exists()) {
            return;
        }

        // Records of the root site receive a new identifier
        $this->generateMissingBaseIdentifiers(function ($query) {
            $query
                ->whereNull('primary_id')
                ->where(fn ($q) => $q->whereNull('site_root_id')->orWhereColumn('site_root_id', 'id'));
        });

        // Site copies share the identifier of their root record
        $this->copyMissingBaseIdentifiers('site_root_id', function ($query) {
            $query->whereNull('primary_id')->whereColumn('site_root_id', '<>', 'id');
        });

        // Drafts and versions share the identifier of their primary record
        $this->copyMissingBaseIdentifiers('primary_id');

        // Records whose source no longer exists receive their own
        $this->generateMissingBaseIdentifiers();

        $this->actionCount++;
    }

    /**
     * generateMissingBaseIdentifiers sets a new unique base identifier on each record without one
     */
    protected function generateMissingBaseIdentifiers(?callable $scope = null)
    {
        $model = $this->blueprint->newModelInstance();

        Db::table($this->tableName)
            ->whereNull('baseid')
            ->when($scope, $scope)
            ->select('id')
            ->chunkById(500, function ($rows) use ($model) {
                do {
                    $values = [];
                    foreach ($rows as $row) {
                        $values[$row->id] = $model->generateBaseIdentifier();
                    }
                } while (
                    count(array_unique($values)) !== count($values) ||
                    Db::table($this->tableName)->whereIn('baseid', $values)->exists()
                );

                foreach ($values as $id => $value) {
                    Db::table($this->tableName)->where('id', $id)->update(['baseid' => $value]);
                }
            });
    }

    /**
     * copyMissingBaseIdentifiers sets the base identifier of each record without one from the record it refers to
     */
    protected function copyMissingBaseIdentifiers(string $sourceColumn, ?callable $scope = null)
    {
        Db::table($this->tableName)
            ->whereNull('baseid')
            ->whereNotNull($sourceColumn)
            ->when($scope, $scope)
            ->select('id', $sourceColumn)
            ->chunkById(500, function ($rows) use ($sourceColumn) {
                $sources = Db::table($this->tableName)
                    ->whereIn('id', $rows->pluck($sourceColumn)->unique()->all())
                    ->whereNotNull('baseid')
                    ->pluck('baseid', 'id');

                foreach ($rows as $row) {
                    if ($value = $sources[$row->{$sourceColumn}] ?? null) {
                        Db::table($this->tableName)->where('id', $row->id)->update(['baseid' => $value]);
                    }
                }
            });
    }
}
