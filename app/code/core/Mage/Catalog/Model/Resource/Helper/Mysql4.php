<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */

/**
 * Eav Mysql resource helper model
 *
 * @package    Mage_Catalog
 */
class Mage_Catalog_Model_Resource_Helper_Mysql4 extends Mage_Eav_Model_Resource_Helper_Mysql4
{
    /**
     * Returns columns for select
     *
     * @param  string $tableAlias
     * @param  string $eavType
     * @return string
     */
    #[Override]
    public function attributeSelectFields($tableAlias, $eavType)
    {
        return '*';
    }

    /**
     * Compare Flat style with Describe style columns
     * If column a different - return false
     *
     * @param  array $column
     * @param  array $describe
     * @return bool
     */
    public function compareIndexColumnProperties($column, $describe)
    {
        $type = $column['type'];
        if (is_string($type)) {
            return $this->matchesDdlColumn($column, $describe);
        }

        $type = isset($column['length']) ? sprintf('%s(%s)', $type[0], $column['length']) : $type[0];

        $length     = null;
        $precision  = null;
        $scale      = null;

        $matches = [];
        if (preg_match('/^((?:var)?char)\((\d+)\)/', $type, $matches)) {
            $type       = $matches[1];
            $length     = $matches[2];
        } elseif (preg_match('/^decimal\((\d+),(\d+)\)/', $type, $matches)) {
            $type       = 'decimal';
            $precision  = $matches[1];
            $scale      = $matches[2];
        } elseif (preg_match('/^float\((\d+),(\d+)\)/', $type, $matches)) {
            $type       = 'float';
            $precision  = $matches[1];
            $scale      = $matches[2];
        } elseif (preg_match('/^((?:big|medium|small|tiny)?int)\((\d+)\)?/', $type, $matches)) {
            $type       = $matches[1];
        }

        return ($describe['DATA_TYPE'] == $type)
            && ($describe['DEFAULT'] == $column['default'])
            && ((bool) $describe['NULLABLE'] === (bool) $column['nullable'])
            && ((bool) $describe['UNSIGNED'] === (bool) $column['unsigned'])
            && ($describe['LENGTH'] == $length)
            && ($describe['SCALE'] == $scale)
            && ($describe['PRECISION'] == $precision);
    }

    /**
     * Normalized DDL uses a type name, not the legacy list of SQL fragments.
     * Only accept representations that the MySQL adapter can round-trip.
     *
     * @param array<string, mixed> $column
     * @param array<string, mixed> $describe
     */
    private function matchesDdlColumn(array $column, array $describe): bool
    {
        $type = $column['type'];
        $size = (string) ($column['length'] ?? '');
        $length = null;
        $scale = null;
        $precision = null;
        switch ($type) {
            case Varien_Db_Ddl_Table::TYPE_INTEGER:
                $type = 'int';
                break;
            case Varien_Db_Ddl_Table::TYPE_TEXT:
                if (ctype_digit($size) && (int) $size >= 1 && (int) $size <= 255) {
                    $type = 'varchar';
                    $length = $size;
                } elseif (!in_array(strtolower($size), ['64k', '65535', '65536'], true)) {
                    return false;
                }
                break;
            case Varien_Db_Ddl_Table::TYPE_DECIMAL:
                if (preg_match('/^(\d+),(\d+)$/D', $size, $parts) !== 1) {
                    return false;
                }
                [, $precision, $scale] = $parts;
                break;
            case Varien_Db_Ddl_Table::TYPE_SMALLINT:
            case Varien_Db_Ddl_Table::TYPE_DATETIME:
            case Varien_Db_Ddl_Table::TYPE_TIMESTAMP:
                break;
            default:
                return false;
        }

        $default = $column['default'] ?? null;
        // MySQL 8 can return 'int unsigned' where MariaDB returns 'int'.
        $actualType = preg_replace('/ unsigned$/D', '', $describe['DATA_TYPE']);
        return $actualType === $type
            && $describe['DEFAULT'] === ($default === null || $default === false ? null : (string) $default)
            && (bool) $describe['NULLABLE'] === (bool) ($column['nullable'] ?? true)
            && (bool) $describe['UNSIGNED'] === (bool) ($column['unsigned'] ?? false)
            && (bool) $describe['IDENTITY'] === (bool) ($column['identity'] ?? false)
            && (string) $describe['LENGTH'] === (string) $length
            && (string) $describe['SCALE'] === (string) $scale
            && (string) $describe['PRECISION'] === (string) $precision;
    }

    /**
     * Getting condition isNull(f1,f2) IS NOT Null
     *
     * @param  string $field1
     * @param  string $field2
     * @return string
     */
    public function getIsNullNotNullCondition($field1, $field2)
    {
        return sprintf('%s IS NOT NULL', $this->_getReadAdapter()->getIfNullSql($field1, $field2));
    }
}
