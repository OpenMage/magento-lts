<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_ConfigurableSwatches
 */

/** @var Mage_Core_Model_Resource_Setup $this */
$installer = $this;
$connection = $installer->getConnection();
$attributeTable = $installer->getTable('eav/attribute');
$catalogAttributeTable = $installer->getTable('catalog/eav_attribute');
$optionTable = $installer->getTable('eav/attribute_option');
$visualTable = $installer->getTable('configurableswatches/option_visual');

if (!$connection->tableColumnExists($catalogAttributeTable, 'swatch_mode')) {
    $connection->addColumn($catalogAttributeTable, 'swatch_mode', [
        'type' => Varien_Db_Ddl_Table::TYPE_TEXT,
        'length' => 8,
        'nullable' => true,
        'comment' => 'Option Swatch Mode',
    ]);
}

if (!$connection->isTableExists($visualTable)) {
    $table = $connection->newTable($visualTable)
        ->addColumn('visual_id', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
            'unsigned' => true, 'nullable' => false, 'identity' => true, 'primary' => true,
        ], 'Visual ID')
        ->addColumn('attribute_id', Varien_Db_Ddl_Table::TYPE_SMALLINT, null, [
            'unsigned' => true, 'nullable' => false,
        ], 'Attribute ID')
        ->addColumn('option_id', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
            'unsigned' => true, 'nullable' => true,
        ], 'EAV Option ID')
        ->addColumn('option_value', Varien_Db_Ddl_Table::TYPE_VARBINARY, 255, [
            'nullable' => false,
        ], 'Option Value')
        ->addColumn('color', Varien_Db_Ddl_Table::TYPE_TEXT, 7, [], 'RGB Color')
        ->addColumn('image', Varien_Db_Ddl_Table::TYPE_BLOB, '2M', [], 'Validated Image')
        ->addColumn('image_type', Varien_Db_Ddl_Table::TYPE_TEXT, 16, [], 'Image Content Type')
        ->addColumn('image_version', Varien_Db_Ddl_Table::TYPE_TEXT, 32, [], 'Image Version')
        ->addIndex(
            $installer->getIdxName($visualTable, ['attribute_id', 'option_value'], Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE),
            ['attribute_id', 'option_value'],
            ['type' => Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE],
        )
        ->addForeignKey(
            $installer->getFkName($visualTable, 'attribute_id', $attributeTable, 'attribute_id'),
            'attribute_id',
            $attributeTable,
            'attribute_id',
            Varien_Db_Ddl_Table::ACTION_CASCADE,
        )
        ->addForeignKey(
            $installer->getFkName($visualTable, 'option_id', $optionTable, 'option_id'),
            'option_id',
            $optionTable,
            'option_id',
            Varien_Db_Ddl_Table::ACTION_CASCADE,
        )
        ->setComment('Catalog Attribute Option Visuals');
    $connection->createTable($table);
}
