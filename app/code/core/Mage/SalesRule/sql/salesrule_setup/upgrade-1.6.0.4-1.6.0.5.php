<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_SalesRule
 */

/** @var Mage_Core_Model_Resource_Setup $this */
/** @var Mage_Rule_Model_Resource_Setup_StoreText $setup */
$setup = Mage::getResourceModel('rule/setup_storeText');
$setup->createTable($this, 'salesrule/rule_store_text', 'salesrule/rule', 'Shopping Cart Price Rule Store View Text');
