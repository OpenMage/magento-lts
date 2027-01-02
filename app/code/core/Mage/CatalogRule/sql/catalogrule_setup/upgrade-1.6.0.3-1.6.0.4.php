<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_CatalogRule
 */

/** @var Mage_Core_Model_Resource_Setup $this */
$installer = $this;
$connection = $installer->getConnection();
$tableName = $installer->getTable('catalogrule/rule_store_text');
if (!$connection->isTableExists($tableName)) {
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
        ->addIndex($installer->getIdxName('catalogrule/rule_store_text', ['store_id']), ['store_id'])
        ->addForeignKey(
            $installer->getFkName('catalogrule/rule_store_text', 'rule_id', 'catalogrule/rule', 'rule_id'),
            'rule_id',
            $installer->getTable('catalogrule/rule'),
            'rule_id',
            Varien_Db_Ddl_Table::ACTION_CASCADE,
            Varien_Db_Ddl_Table::ACTION_CASCADE,
        )
        ->addForeignKey(
            $installer->getFkName('catalogrule/rule_store_text', 'store_id', 'core/store', 'store_id'),
            'store_id',
            $installer->getTable('core/store'),
            'store_id',
            Varien_Db_Ddl_Table::ACTION_CASCADE,
            Varien_Db_Ddl_Table::ACTION_CASCADE,
        )
        ->setComment('Catalog Price Rule Store View Text');
    $connection->createTable($table);
}
