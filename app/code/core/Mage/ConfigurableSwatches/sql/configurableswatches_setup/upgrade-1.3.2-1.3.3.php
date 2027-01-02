<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_ConfigurableSwatches
 */

/** @var Mage_Core_Model_Resource_Setup $this */
$connection = $this->getConnection();
$table = $this->getTable('configurableswatches/option_visual');

if (!$connection->tableColumnExists($table, 'swatch_type')) {
    $connection->addColumn($table, 'swatch_type', [
        'type' => Varien_Db_Ddl_Table::TYPE_TEXT,
        'length' => 5,
        'nullable' => true,
        'comment' => 'Swatch Type in Per Option Mode',
    ]);
}
