<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Rule
 */

/**
 * Shared table definition for the two price rule setup resources.
 */
class Mage_Rule_Model_Resource_Setup_StoreText
{
    public function createTable(
        Mage_Core_Model_Resource_Setup $installer,
        string $tableAlias,
        string $ruleAlias,
        string $comment,
    ): void {
        $connection = $installer->getConnection();
        $tableName = $installer->getTable($tableAlias);
        if ($connection->isTableExists($tableName)) {
            return;
        }

        $table = $connection->newTable($tableName)
            ->addColumn('rule_id', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
                'unsigned' => true,
                'nullable' => false,
                'primary' => true,
            ], 'Rule ID')
            ->addColumn('store_id', Varien_Db_Ddl_Table::TYPE_SMALLINT, null, [
                'unsigned' => true,
                'nullable' => false,
                'primary' => true,
            ], 'Store ID')
            ->addColumn('name', Varien_Db_Ddl_Table::TYPE_TEXT, 255, [], 'Rule Name')
            ->addColumn('description', Varien_Db_Ddl_Table::TYPE_TEXT, '64k', [], 'Description')
            ->addIndex($installer->getIdxName($tableAlias, ['store_id']), ['store_id'])
            ->addForeignKey(
                $installer->getFkName($tableAlias, 'rule_id', $ruleAlias, 'rule_id'),
                'rule_id',
                $installer->getTable($ruleAlias),
                'rule_id',
                Varien_Db_Ddl_Table::ACTION_CASCADE,
                Varien_Db_Ddl_Table::ACTION_CASCADE,
            )
            ->addForeignKey(
                $installer->getFkName($tableAlias, 'store_id', 'core/store', 'store_id'),
                'store_id',
                $installer->getTable('core/store'),
                'store_id',
                Varien_Db_Ddl_Table::ACTION_CASCADE,
                Varien_Db_Ddl_Table::ACTION_CASCADE,
            )
            ->setComment($comment);
        $connection->createTable($table);
    }
}
