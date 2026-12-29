<?php namespace Tailor\Classes\SchemaBuilder;

use Db;
use Schema;

/**
 * HasFieldIndexes adds a database index to the column of fields that set the index property
 *
 * @package october\tailor
 * @author Alexey Bobkov, Samuel Georges
 */
trait HasFieldIndexes
{
    /**
     * @var int fieldIndexPrefixLength is the indexed length of text columns on MySQL, which cannot index them in full
     */
    protected $fieldIndexPrefixLength = 191;

    /**
     * markFieldColumnIndexed flags the column of a field to be indexed
     */
    protected function markFieldColumnIndexed($table, string $fieldName): void
    {
        foreach ($table->getColumns() as $column) {
            if (($column['name'] ?? null) === $fieldName) {
                $column->index();
            }
        }
    }

    /**
     * migrateDropFieldIndexes drops the indexes no longer wanted, and those of columns about to be changed or dropped
     */
    protected function migrateDropFieldIndexes()
    {
        $schemaObj = $this->getContentSchema();
        $changedFields = $schemaObj->getChangedFields();
        $droppedFields = $schemaObj->getDroppedFields();
        $wantedFields = $this->getIndexedFieldColumns();

        $fieldNames = array_unique(array_merge(
            array_keys($this->getFieldColumns()),
            array_keys($droppedFields)
        ));

        $existingNames = null;

        foreach ($fieldNames as $fieldName) {
            $keepIndex = isset($wantedFields[$fieldName])
                && !isset($changedFields[$fieldName])
                && !isset($droppedFields[$fieldName]);

            if ($keepIndex) {
                continue;
            }

            $existingNames ??= array_map('strtolower', array_column(Schema::getIndexes($this->tableName), 'name'));

            $indexName = $this->makeFieldIndexName($fieldName);
            if (!in_array($indexName, $existingNames)) {
                continue;
            }

            Schema::table($this->tableName, function ($table) use ($indexName) {
                $table->dropIndex($indexName);
            });

            $this->actionCount++;
        }
    }

    /**
     * migrateAddFieldIndexes adds the missing indexes of fields that set the index property
     */
    protected function migrateAddFieldIndexes()
    {
        $wantedFields = $this->getIndexedFieldColumns();
        if (!$wantedFields) {
            return;
        }

        $tableColumns = Schema::getColumnListing($this->tableName);
        $indexes = Schema::getIndexes($this->tableName);

        foreach ($wantedFields as $fieldName => $column) {
            if (!in_array($fieldName, $tableColumns) || $this->hasFieldIndex($indexes, $fieldName)) {
                continue;
            }

            $indexName = $this->makeFieldIndexName($fieldName);
            $usePrefix = $this->useFieldIndexPrefix($column['type'] ?? null);

            Schema::table($this->tableName, function ($table) use ($fieldName, $indexName, $usePrefix) {
                if ($usePrefix) {
                    $table->rawIndex(Db::getQueryGrammar()->wrap($fieldName).'('.$this->fieldIndexPrefixLength.')', $indexName);
                }
                else {
                    $table->index($fieldName, $indexName);
                }
            });

            $this->actionCount++;
        }
    }

    /**
     * hasFieldIndex returns true when the column has the field index, or another index of its own,
     * such as one added by a custom migration.
     */
    protected function hasFieldIndex(array $indexes, string $fieldName): bool
    {
        $indexName = $this->makeFieldIndexName($fieldName);

        foreach ($indexes as $index) {
            if (strtolower($index['name']) === $indexName) {
                return true;
            }

            if (array_map('strtolower', (array) $index['columns']) === [strtolower($fieldName)]) {
                return true;
            }
        }

        return false;
    }

    /**
     * makeFieldIndexName returns the index name for a field, hashing long field names to fit the identifier limit
     */
    protected function makeFieldIndexName(string $fieldName): string
    {
        $tableName = Db::getTablePrefix().$this->tableName;

        $indexName = $tableName.'_'.$fieldName.'_index';
        if (strlen($indexName) > 63) {
            $indexName = $tableName.'_'.hash('crc32b', $fieldName).'_index';
        }

        return strtolower($indexName);
    }

    /**
     * useFieldIndexPrefix returns true for text columns on MySQL, which can only index a prefix of the value
     */
    protected function useFieldIndexPrefix(?string $columnType): bool
    {
        return in_array(Db::getDriverName(), ['mysql', 'mariadb'])
            && in_array($columnType, ['tinyText', 'text', 'mediumText', 'longText']);
    }

    /**
     * getIndexedFieldColumns returns the field columns flagged to be indexed
     */
    protected function getIndexedFieldColumns(): array
    {
        return array_filter($this->getFieldColumns(), static function ($column) {
            return !empty($column['index']);
        });
    }

    /**
     * getFieldColumns returns the columns defined by the blueprint fields, keyed by name
     */
    protected function getFieldColumns(): array
    {
        $result = [];

        foreach ($this->tableBlueprint->getColumns() as $column) {
            $name = $column['name'] ?? null;
            if ($name && !in_array($name, $this->reservedFieldNames)) {
                $result[$name] = $column;
            }
        }

        return $result;
    }
}
