<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Oauth2
 */

declare(strict_types=1);

/** @var Mage_Core_Model_Resource_Setup $this */
$installer = $this;
$installer->startSetup();

$adapter = $installer->getConnection();

$clientTable = $installer->getTable('oauth2/client');
$table = $adapter->newTable($clientTable)
    ->addColumn('entity_id', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
        'identity' => true,
        'unsigned' => true,
        'nullable' => false,
        'primary'  => true,
    ], 'Entity ID')
    ->addColumn('client_id', Varien_Db_Ddl_Table::TYPE_VARCHAR, 32, [
        'nullable' => false,
    ], 'Public Client Identifier')
    ->addColumn('name', Varien_Db_Ddl_Table::TYPE_VARCHAR, 255, [
        'nullable' => false,
    ], 'Name')
    ->addColumn('secret_hash', Varien_Db_Ddl_Table::TYPE_VARCHAR, 64, [
        'nullable' => false,
    ], 'SHA-256 Hash of the Client Secret')
    ->addColumn('admin_user_id', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
        'unsigned' => true,
        'nullable' => true,
    ], 'Admin User the Client Acts As')
    ->addColumn('is_active', Varien_Db_Ddl_Table::TYPE_SMALLINT, null, [
        'unsigned' => true,
        'nullable' => false,
        'default'  => 1,
    ], 'Is Active')
    ->addColumn('created_at', Varien_Db_Ddl_Table::TYPE_TIMESTAMP, null, [
        'nullable' => false,
        'default'  => Varien_Db_Ddl_Table::TIMESTAMP_INIT,
    ], 'Created At')
    ->addColumn('updated_at', Varien_Db_Ddl_Table::TYPE_TIMESTAMP, null, [
        'nullable' => true,
    ], 'Updated At')
    ->addIndex(
        $installer->getIdxName($clientTable, ['client_id'], Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE),
        ['client_id'],
        ['type' => Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE],
    )
    ->addIndex($installer->getIdxName($clientTable, ['admin_user_id']), ['admin_user_id'])
    ->addForeignKey(
        $installer->getFkName('oauth2/client', 'admin_user_id', 'admin/user', 'user_id'),
        'admin_user_id',
        $installer->getTable('admin/user'),
        'user_id',
        Varien_Db_Ddl_Table::ACTION_SET_NULL,
        Varien_Db_Ddl_Table::ACTION_CASCADE,
    )
    ->setComment('OAuth 2.0 Clients');
$adapter->createTable($table);

$tokenTable = $installer->getTable('oauth2/token');
$table = $adapter->newTable($tokenTable)
    ->addColumn('entity_id', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
        'identity' => true,
        'unsigned' => true,
        'nullable' => false,
        'primary'  => true,
    ], 'Entity ID')
    ->addColumn('client_entity_id', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
        'unsigned' => true,
        'nullable' => false,
    ], 'Client Entity ID')
    ->addColumn('admin_user_id', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
        'unsigned' => true,
        'nullable' => false,
    ], 'Admin User ID')
    ->addColumn('token_hash', Varien_Db_Ddl_Table::TYPE_VARCHAR, 64, [
        'nullable' => false,
    ], 'SHA-256 Hash of the Access Token')
    ->addColumn('expires_at', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
        'unsigned' => true,
        'nullable' => false,
    ], 'Expiry as Unix Timestamp')
    ->addColumn('created_at', Varien_Db_Ddl_Table::TYPE_TIMESTAMP, null, [
        'nullable' => false,
        'default'  => Varien_Db_Ddl_Table::TIMESTAMP_INIT,
    ], 'Created At')
    ->addIndex(
        $installer->getIdxName($tokenTable, ['token_hash'], Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE),
        ['token_hash'],
        ['type' => Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE],
    )
    ->addIndex($installer->getIdxName($tokenTable, ['expires_at']), ['expires_at'])
    ->addIndex($installer->getIdxName($tokenTable, ['admin_user_id']), ['admin_user_id'])
    ->addForeignKey(
        $installer->getFkName('oauth2/token', 'client_entity_id', 'oauth2/client', 'entity_id'),
        'client_entity_id',
        $clientTable,
        'entity_id',
        Varien_Db_Ddl_Table::ACTION_CASCADE,
        Varien_Db_Ddl_Table::ACTION_CASCADE,
    )
    ->addForeignKey(
        $installer->getFkName('oauth2/token', 'admin_user_id', 'admin/user', 'user_id'),
        'admin_user_id',
        $installer->getTable('admin/user'),
        'user_id',
        Varien_Db_Ddl_Table::ACTION_CASCADE,
        Varien_Db_Ddl_Table::ACTION_CASCADE,
    )
    ->setComment('OAuth 2.0 Access Tokens');
$adapter->createTable($table);

$installer->endSetup();
