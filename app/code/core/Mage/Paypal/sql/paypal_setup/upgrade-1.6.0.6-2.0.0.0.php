<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Paypal
 */

declare(strict_types=1);

/**
 * Move the store from the NVP/SOAP integrations to the REST API module.
 */

/** @var Mage_Paypal_Model_Resource_Setup $this */
$installer = $this;
$installer->startSetup();

$connection = $installer->getConnection();
$configTable = $installer->getTable('core/config_data');

$debugTableName = 'paypal/debug';

$installer->getConnection()->dropTable($installer->getTable($debugTableName));

$debugTable = $installer->getConnection()
    ->newTable($installer->getTable($debugTableName))
    ->addColumn('entity_id', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
        'identity'  => true,
        'unsigned'  => true,
        'nullable'  => false,
        'primary'   => true,
    ], 'Entity ID')
    ->addColumn('quote_id', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
        'unsigned'  => true,
        'nullable'  => true,
    ], 'Quote ID')
    ->addColumn('increment_id', Varien_Db_Ddl_Table::TYPE_VARCHAR, 50, [
        'nullable'  => true,
    ], 'Quote Increment ID')
    ->addColumn('action', Varien_Db_Ddl_Table::TYPE_VARCHAR, 50, [
        'nullable'  => false,
    ], 'Action')
    ->addColumn('transaction_id', Varien_Db_Ddl_Table::TYPE_VARCHAR, 255, [
        'nullable'  => true,
    ], 'Transaction ID')
    ->addColumn('request_body', Varien_Db_Ddl_Table::TYPE_TEXT, null, [
        'nullable'  => true,
    ], 'Request Body')
    ->addColumn('response_body', Varien_Db_Ddl_Table::TYPE_TEXT, null, [
        'nullable'  => true,
    ], 'Response Body')
    ->addColumn('exception_message', Varien_Db_Ddl_Table::TYPE_TEXT, null, [
        'nullable'  => true,
    ], 'Exception Message')
    ->addColumn('created_at', Varien_Db_Ddl_Table::TYPE_TIMESTAMP, null, [
        'nullable'  => false,
        'default'   => Varien_Db_Ddl_Table::TIMESTAMP_INIT,
    ], 'Created At')
    ->addIndex(
        $installer->getIdxName($debugTableName, ['quote_id']),
        ['quote_id'],
    )
    ->addIndex(
        $installer->getIdxName($debugTableName, ['increment_id']),
        ['increment_id'],
    )->addIndex(
        $installer->getIdxName($debugTableName, ['transaction_id']),
        ['transaction_id'],
    )
    ->addForeignKey(
        $installer->getFkName($debugTableName, 'quote_id', 'sales/quote', 'entity_id'),
        'quote_id',
        $installer->getTable('sales/quote'),
        'entity_id',
        Varien_Db_Ddl_Table::ACTION_CASCADE,
        Varien_Db_Ddl_Table::ACTION_CASCADE,
    )
    ->addForeignKey(
        $installer->getFkName($debugTableName, 'increment_id', 'sales/order', 'increment_id'),
        'increment_id',
        $installer->getTable('sales/order'),
        'increment_id',
        Varien_Db_Ddl_Table::ACTION_SET_NULL,
        Varien_Db_Ddl_Table::ACTION_NO_ACTION,
    )
    ->setComment('PayPal Debug Table');
$installer->getConnection()->createTable($debugTable);

$installer->getConnection()->delete(
    $installer->getTable('core_resource'),
    $installer->getConnection()->quoteInto('code = ?', 'paypaluk_setup'),
);
$status = 'paypal_auth_expired';
$statusLabel = 'PayPal Authorization Expired';

// insertOnDuplicate keeps this upgrade re-runnable: status is the primary key
// of sales_order_status, so a plain insert would abort a partial-upgrade retry.
$installer->getConnection()->insertOnDuplicate(
    $installer->getTable('sales/order_status'),
    [
        'status' => $status,
        'label'  => $statusLabel,
    ],
    ['label'],
);

$installer->getConnection()->insertOnDuplicate(
    $installer->getTable('sales/order_status_state'),
    [
        'status'     => $status,
        'state'      => Mage_Sales_Model_Order::STATE_HOLDED,
        'is_default' => 0,
    ],
    ['is_default'],
);


$tableName = 'paypal/webhook_event';
$table = $installer->getConnection()
    ->newTable($installer->getTable($tableName))
    ->addColumn('entity_id', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
        'identity' => true,
        'unsigned' => true,
        'nullable' => false,
        'primary'  => true,
    ], 'Entity ID')
    ->addColumn('webhook_event_id', Varien_Db_Ddl_Table::TYPE_VARCHAR, 64, [
        'nullable' => false,
    ], 'PayPal Webhook Event ID')
    ->addColumn('transmission_id', Varien_Db_Ddl_Table::TYPE_VARCHAR, 128, [
        'nullable' => true,
    ], 'PayPal Transmission ID')
    ->addColumn('event_type', Varien_Db_Ddl_Table::TYPE_VARCHAR, 128, [
        'nullable' => false,
    ], 'PayPal Event Type')
    ->addColumn('resource_type', Varien_Db_Ddl_Table::TYPE_VARCHAR, 64, [
        'nullable' => true,
    ], 'Resource Type')
    ->addColumn('resource_id', Varien_Db_Ddl_Table::TYPE_VARCHAR, 128, [
        'nullable' => true,
    ], 'PayPal Resource ID')
    ->addColumn('paypal_order_id', Varien_Db_Ddl_Table::TYPE_VARCHAR, 128, [
        'nullable' => true,
    ], 'PayPal Order ID')
    ->addColumn('paypal_capture_id', Varien_Db_Ddl_Table::TYPE_VARCHAR, 128, [
        'nullable' => true,
    ], 'PayPal Capture ID')
    ->addColumn('paypal_authorization_id', Varien_Db_Ddl_Table::TYPE_VARCHAR, 128, [
        'nullable' => true,
    ], 'PayPal Authorization ID')
    ->addColumn('paypal_refund_id', Varien_Db_Ddl_Table::TYPE_VARCHAR, 128, [
        'nullable' => true,
    ], 'PayPal Refund ID')
    ->addColumn('order_id', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
        'unsigned' => true,
        'nullable' => true,
    ], 'Magento Order Entity ID')
    ->addColumn('increment_id', Varien_Db_Ddl_Table::TYPE_VARCHAR, 50, [
        'nullable' => true,
    ], 'Magento Order Increment ID')
    ->addColumn('payment_id', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
        'unsigned' => true,
        'nullable' => true,
    ], 'Magento Payment Entity ID')
    ->addColumn('status', Varien_Db_Ddl_Table::TYPE_VARCHAR, 32, [
        'nullable' => false,
        'default'  => 'received',
    ], 'Processing Status')
    ->addColumn('processing_attempts', Varien_Db_Ddl_Table::TYPE_INTEGER, null, [
        'unsigned' => true,
        'nullable' => false,
        'default'  => 0,
    ], 'Processing Attempts')
    ->addColumn('last_error', Varien_Db_Ddl_Table::TYPE_TEXT, null, [
        'nullable' => true,
    ], 'Last Processing Error')
    ->addColumn('headers_json', Varien_Db_Ddl_Table::TYPE_TEXT, null, [
        'nullable' => true,
    ], 'Webhook Headers JSON')
    ->addColumn('payload_json', Varien_Db_Ddl_Table::TYPE_TEXT, '2M', [
        'nullable' => false,
    ], 'Webhook Payload JSON')
    ->addColumn('event_time', Varien_Db_Ddl_Table::TYPE_TIMESTAMP, null, [
        'nullable' => true,
    ], 'PayPal Event Time')
    ->addColumn('processed_at', Varien_Db_Ddl_Table::TYPE_TIMESTAMP, null, [
        'nullable' => true,
    ], 'Processed At')
    ->addColumn('created_at', Varien_Db_Ddl_Table::TYPE_TIMESTAMP, null, [
        'nullable' => false,
        'default'  => Varien_Db_Ddl_Table::TIMESTAMP_INIT,
    ], 'Created At')
    ->addColumn('updated_at', Varien_Db_Ddl_Table::TYPE_TIMESTAMP, null, [
        'nullable' => true,
    ], 'Updated At')
    ->addIndex(
        $installer->getIdxName($tableName, ['webhook_event_id'], Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE),
        ['webhook_event_id'],
        ['type' => Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE],
    )
    ->addIndex(
        $installer->getIdxName($tableName, ['transmission_id']),
        ['transmission_id'],
    )
    ->addIndex(
        $installer->getIdxName($tableName, ['event_type']),
        ['event_type'],
    )
    ->addIndex(
        $installer->getIdxName($tableName, ['resource_id']),
        ['resource_id'],
    )
    ->addIndex(
        $installer->getIdxName($tableName, ['paypal_capture_id']),
        ['paypal_capture_id'],
    )
    ->addIndex(
        $installer->getIdxName($tableName, ['paypal_refund_id']),
        ['paypal_refund_id'],
    )
    ->addIndex(
        $installer->getIdxName($tableName, ['status', 'created_at']),
        ['status', 'created_at'],
    )
    ->addIndex(
        $installer->getIdxName($tableName, ['order_id']),
        ['order_id'],
    )
    ->addForeignKey(
        $installer->getFkName($tableName, 'order_id', 'sales/order', 'entity_id'),
        'order_id',
        $installer->getTable('sales/order'),
        'entity_id',
        Varien_Db_Ddl_Table::ACTION_SET_NULL,
        Varien_Db_Ddl_Table::ACTION_CASCADE,
    )
    ->addForeignKey(
        $installer->getFkName($tableName, 'payment_id', 'sales/order_payment', 'entity_id'),
        'payment_id',
        $installer->getTable('sales/order_payment'),
        'entity_id',
        Varien_Db_Ddl_Table::ACTION_SET_NULL,
        Varien_Db_Ddl_Table::ACTION_CASCADE,
    )
    ->setComment('PayPal Webhook Event Log');

$installer->getConnection()->createTable($table);

// A stable, indexed link from a PayPal order to its quote and order. paypal_correlation_id is not enough:
// it is overwritten with the capture id once the payment is captured. One PayPal order pays for one order at
// most; existing payments all hold NULL here, which a unique index allows any number of times.
foreach (['quote_payment' => 'sales/quote_payment', 'order_payment' => 'sales/order_payment'] as $entity => $paymentTable) {
    $indexType = $entity === 'order_payment'
        ? Varien_Db_Adapter_Interface::INDEX_TYPE_UNIQUE
        : Varien_Db_Adapter_Interface::INDEX_TYPE_INDEX;
    $installer->addAttribute($entity, 'paypal_order_id', ['type' => Varien_Db_Ddl_Table::TYPE_VARCHAR]);
    $installer->getConnection()->addIndex(
        $installer->getTable($paymentTable),
        $installer->getIdxName($paymentTable, ['paypal_order_id'], $indexType),
        ['paypal_order_id'],
        $indexType,
    );
}


// The REST module reads the merchant country from its own section; keep the one the store already chose.
$legacyCountries = $connection->fetchAll(
    $connection->select()
        ->from($configTable, ['scope', 'scope_id', 'value'])
        ->where('path = ?', 'paypal/general/merchant_country'),
);
foreach ($legacyCountries as $row) {
    $isSet = $connection->fetchOne(
        $connection->select()
            ->from($configTable, ['config_id'])
            ->where('path = ?', 'payment/paypal/merchant_country')
            ->where('scope = ?', $row['scope'])
            ->where('scope_id = ?', (int) $row['scope_id']),
    );
    if ($isSet === false && (string) $row['value'] !== '') {
        $installer->setConfigData('payment/paypal/merchant_country', $row['value'], $row['scope'], (int) $row['scope_id']);
    }
}

// Settings of the retired NVP, Payflow, Hosted Pro and PayPal UK integrations, credentials included.
// The legacy payment titles stay: orders placed with those methods still show them.
$connection->delete($configTable, ['path IN (?)' => [
    'payment/hosted_pro/allowspecific',
    'payment/hosted_pro/debug',
    'payment/hosted_pro/display_ec',
    'payment/hosted_pro/mobile_optimized',
    'payment/hosted_pro/payment_action',
    'payment/hosted_pro/sort_order',
    'payment/hosted_pro/specificcountry',
    'payment/hosted_pro/verify_peer',
    'payment/payflow_advanced/allowspecific',
    'payment/payflow_advanced/csc_editable',
    'payment/payflow_advanced/csc_required',
    'payment/payflow_advanced/debug',
    'payment/payflow_advanced/email_confirmation',
    'payment/payflow_advanced/mobile_optimized',
    'payment/payflow_advanced/partner',
    'payment/payflow_advanced/payment_action',
    'payment/payflow_advanced/proxy_host',
    'payment/payflow_advanced/proxy_port',
    'payment/payflow_advanced/pwd',
    'payment/payflow_advanced/sandbox_flag',
    'payment/payflow_advanced/sort_order',
    'payment/payflow_advanced/specificcountry',
    'payment/payflow_advanced/url_method',
    'payment/payflow_advanced/use_proxy',
    'payment/payflow_advanced/user',
    'payment/payflow_advanced/vendor',
    'payment/payflow_advanced/verbosity',
    'payment/payflow_advanced/verify_peer',
    'payment/payflow_link/allowspecific',
    'payment/payflow_link/csc_editable',
    'payment/payflow_link/csc_required',
    'payment/payflow_link/debug',
    'payment/payflow_link/email_confirmation',
    'payment/payflow_link/mobile_optimized',
    'payment/payflow_link/partner',
    'payment/payflow_link/payment_action',
    'payment/payflow_link/proxy_host',
    'payment/payflow_link/proxy_port',
    'payment/payflow_link/pwd',
    'payment/payflow_link/sandbox_flag',
    'payment/payflow_link/sort_order',
    'payment/payflow_link/specificcountry',
    'payment/payflow_link/url_method',
    'payment/payflow_link/use_proxy',
    'payment/payflow_link/user',
    'payment/payflow_link/vendor',
    'payment/payflow_link/verbosity',
    'payment/payflow_link/verify_peer',
    'payment/paypal_billing_agreement/active',
    'payment/paypal_billing_agreement/allow_billing_agreement_wizard',
    'payment/paypal_billing_agreement/allowspecific',
    'payment/paypal_billing_agreement/debug',
    'payment/paypal_billing_agreement/line_items_enabled',
    'payment/paypal_billing_agreement/payment_action',
    'payment/paypal_billing_agreement/sort_order',
    'payment/paypal_billing_agreement/specificcountry',
    'payment/paypal_billing_agreement/verify_peer',
    'payment/paypal_direct/active',
    'payment/paypal_direct/allowspecific',
    'payment/paypal_direct/cctypes',
    'payment/paypal_direct/centinel',
    'payment/paypal_direct/centinel_api_url',
    'payment/paypal_direct/centinel_is_mode_strict',
    'payment/paypal_direct/debug',
    'payment/paypal_direct/line_items_enabled',
    'payment/paypal_direct/payment_action',
    'payment/paypal_direct/sort_order',
    'payment/paypal_direct/specificcountry',
    'payment/paypal_direct/useccv',
    'payment/paypal_direct/using_pbridge',
    'payment/paypal_direct/verify_peer',
    'payment/paypal_express/active',
    'payment/paypal_express/allow_ba_signup',
    'payment/paypal_express/allowspecific',
    'payment/paypal_express/authorization_honor_period',
    'payment/paypal_express/child_authorization_number',
    'payment/paypal_express/debug',
    'payment/paypal_express/line_items_enabled',
    'payment/paypal_express/order_valid_period',
    'payment/paypal_express/payment_action',
    'payment/paypal_express/require_billing_address',
    'payment/paypal_express/skip_order_review_step',
    'payment/paypal_express/solution_type',
    'payment/paypal_express/sort_order',
    'payment/paypal_express/specificcountry',
    'payment/paypal_express/transfer_shipping_options',
    'payment/paypal_express/verify_peer',
    'payment/paypal_express/visible_on_cart',
    'payment/paypal_express/visible_on_product',
    'payment/paypal_express_bml/active',
    'payment/paypal_express_bml/categorypage_display',
    'payment/paypal_express_bml/categorypage_position',
    'payment/paypal_express_bml/categorypage_size',
    'payment/paypal_express_bml/checkout_display',
    'payment/paypal_express_bml/checkout_position',
    'payment/paypal_express_bml/checkout_size',
    'payment/paypal_express_bml/homepage_display',
    'payment/paypal_express_bml/homepage_position',
    'payment/paypal_express_bml/homepage_size',
    'payment/paypal_express_bml/productpage_display',
    'payment/paypal_express_bml/productpage_position',
    'payment/paypal_express_bml/productpage_size',
    'payment/paypal_express_bml/publisher_id',
    'payment/paypal_standard/active',
    'payment/paypal_standard/allowspecific',
    'payment/paypal_standard/debug',
    'payment/paypal_standard/line_items_enabled',
    'payment/paypal_standard/line_items_summary',
    'payment/paypal_standard/payment_action',
    'payment/paypal_standard/sandbox_flag',
    'payment/paypal_standard/sort_order',
    'payment/paypal_standard/specificcountry',
    'payment/paypal_standard/verify_peer',
    'payment/paypal_standard/was_active',
    'payment/paypal_wps_express/active',
    'payment/paypaluk_direct/allowspecific',
    'payment/paypaluk_direct/cctypes',
    'payment/paypaluk_direct/centinel',
    'payment/paypaluk_direct/centinel_api_url',
    'payment/paypaluk_direct/centinel_is_mode_strict',
    'payment/paypaluk_direct/debug',
    'payment/paypaluk_direct/line_items_enabled',
    'payment/paypaluk_direct/payment_action',
    'payment/paypaluk_direct/sort_order',
    'payment/paypaluk_direct/specificcountry',
    'payment/paypaluk_direct/useccv',
    'payment/paypaluk_direct/verify_peer',
    'payment/paypaluk_express/active',
    'payment/paypaluk_express/allowspecific',
    'payment/paypaluk_express/debug',
    'payment/paypaluk_express/line_items_enabled',
    'payment/paypaluk_express/payment_action',
    'payment/paypaluk_express/sort_order',
    'payment/paypaluk_express/specificcountry',
    'payment/paypaluk_express/verify_peer',
    'payment/paypaluk_express/visible_on_cart',
    'payment/paypaluk_express/visible_on_product',
    'payment/paypaluk_express_bml/active',
    'payment/verisign/allowspecific',
    'payment/verisign/cctypes',
    'payment/verisign/centinel',
    'payment/verisign/centinel_api_url',
    'payment/verisign/centinel_is_mode_strict',
    'payment/verisign/debug',
    'payment/verisign/partner',
    'payment/verisign/payment_action',
    'payment/verisign/proxy_host',
    'payment/verisign/proxy_port',
    'payment/verisign/pwd',
    'payment/verisign/sandbox_flag',
    'payment/verisign/sort_order',
    'payment/verisign/specificcountry',
    'payment/verisign/tender',
    'payment/verisign/use_proxy',
    'payment/verisign/useccv',
    'payment/verisign/user',
    'payment/verisign/vendor',
    'payment/verisign/verbosity',
    'payment/verisign/verify_peer',
    'paypal/bncode',
    'paypal/fetch_reports/active',
    'paypal/fetch_reports/ftp_ip',
    'paypal/fetch_reports/ftp_login',
    'paypal/fetch_reports/ftp_password',
    'paypal/fetch_reports/ftp_path',
    'paypal/fetch_reports/ftp_sandbox',
    'paypal/fetch_reports/schedule',
    'paypal/fetch_reports/time',
    'paypal/general/business_account',
    'paypal/general/merchant_country',
    'paypal/style/logo',
    'paypal/style/page_style',
    'paypal/style/paypal_hdrbackcolor',
    'paypal/style/paypal_hdrbordercolor',
    'paypal/style/paypal_hdrimg',
    'paypal/style/paypal_payflowcolor',
    'paypal/wpp/api_authentication',
    'paypal/wpp/api_cert',
    'paypal/wpp/api_password',
    'paypal/wpp/api_signature',
    'paypal/wpp/api_username',
    'paypal/wpp/button_flavor',
    'paypal/wpp/proxy_host',
    'paypal/wpp/proxy_port',
    'paypal/wpp/sandbox_flag',
    'paypal/wpp/use_proxy',
    'paypal/wpuk/partner',
    'paypal/wpuk/proxy_host',
    'paypal/wpuk/proxy_port',
    'paypal/wpuk/pwd',
    'paypal/wpuk/sandbox_flag',
    'paypal/wpuk/use_proxy',
    'paypal/wpuk/user',
    'paypal/wpuk/vendor',
]]);

// Role rules for the settlement report and the old PayPal configuration section, which no longer exist.
$connection->delete($installer->getTable('admin/rule'), ['resource_id IN (?)' => [
    'admin/report/salesroot/paypal_settlement_reports',
    'admin/report/salesroot/paypal_settlement_reports/view',
    'admin/report/salesroot/paypal_settlement_reports/fetch',
    'admin/system/config/paypal',
]]);

// The NVP API debug log, settlement reports, API certificates, Payflow transactions and the IPN notification flag
// have no reader left; their table aliases are gone too. The PayPal reversal order statuses stay: orders of the old
// integrations can be in them.
foreach (['paypal_api_debug', 'paypal_settlement_report_row', 'paypal_settlement_report', 'paypal_cert', 'paypal_payment_transaction'] as $legacyTable) {
    $connection->dropTable($installer->getTable($legacyTable));
}

$connection->dropColumn($installer->getTable('sales/order'), 'paypal_ipn_customer_notified');

$installer->endSetup();
