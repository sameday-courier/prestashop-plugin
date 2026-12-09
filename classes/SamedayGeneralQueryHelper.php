<?php

use DbCore as Db;

class SamedayGeneralQueryHelper
{
    /**
     * @param string $tableName Unprefixed table name
     * @param string $newColumn
     *
     * @return void
     */
    public function addNewColumn(string $tableName, string $newColumn)
    {
        $sanitizedTableName = $this->sanitizeTableName($tableName);
        $sanitizedColumnName = $this->sanitizeIdentifier($newColumn);

        if (false === $this->isColumnExists($tableName, $newColumn)) {
            Db::getInstance()->execute(sprintf(
                'ALTER TABLE `%s` ADD `%s` TEXT',
                $sanitizedTableName,
                $sanitizedColumnName
            ));
        }
    }

    /**
     * Prefix, validate and escape a table name.
     *
     * @param string $tableName Unprefixed table name
     *
     * @return string
     */
    private function sanitizeTableName(string $tableName): string
    {
        return $this->sanitizeIdentifier(_DB_PREFIX_ . $tableName);
    }

    /**
     * Validate and escape a database identifier.
     *
     * @param string $identifier
     *
     * @return string
     */
    private function sanitizeIdentifier(string $identifier): string
    {
        if (
            strlen($identifier) > 64
            || 1 !== preg_match('/\A\w+\z/', $identifier)
        ) {
            throw new \InvalidArgumentException('Invalid database identifier.');
        }

        return bqSQL($identifier);
    }

    /**
     * @param string $tableName Unprefixed table name
     * @param string $columnName
     *
     * @return void
     */
    public function dropColumn(string $tableName, string $columnName)
    {
        $sanitizedTableName = $this->sanitizeTableName($tableName);
        $sanitizedColumnName = $this->sanitizeIdentifier($columnName);

        if ($this->isColumnExists($tableName, $columnName)) {
            Db::getInstance()->execute(sprintf(
                'ALTER TABLE `%s` DROP COLUMN `%s`',
                $sanitizedTableName,
                $sanitizedColumnName
            ));
        }
    }

    /**
     * @param string $tableName Unprefixed table name
     *
     * @return void
     */
    public function dropTable(string $tableName)
    {
        $sanitizedTableName = $this->sanitizeTableName($tableName);

        if (!$this->isTableExists($tableName)) {
            return;
        }

        Db::getInstance()->execute(sprintf('DROP TABLE IF EXISTS `%s`', $sanitizedTableName));
    }

    /**
     * @param string $tableName Unprefixed table name
     *
     * @return bool
     */
    public function isTableExists(string $tableName): bool
    {
        $sanitizedTableName = $this->sanitizeTableName($tableName);
        $result = Db::getInstance()->executeS(
            'SHOW TABLES LIKE \'' . pSQL($sanitizedTableName) . '\''
        );

        return is_array($result) && count($result) > 0;
    }

    /**
     * @param string $tableName Unprefixed table name
     * @param string $columnName
     *
     * @return bool
     *
     * @throws PrestaShopDatabaseExceptionCore
     */
    public function isColumnExists(string $tableName, string $columnName): bool
    {
        $sanitizedTableName = $this->sanitizeTableName($tableName);
        $sanitizedColumnName = $this->sanitizeIdentifier($columnName);

        if (!$this->isTableExists($tableName)) {
            return false;
        }

        $columns = Db::getInstance()->executeS(sprintf('SHOW COLUMNS FROM `%s`', $sanitizedTableName));

        if (!is_array($columns)) {
            return false;
        }

        foreach ($columns as $column) {
            if (isset($column['Field']) && $column['Field'] === $sanitizedColumnName) {
                return true;
            }
        }

        return false;
    }
}