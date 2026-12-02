<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Sales
 */

/**
 * Thrown when an order is refused because its shipping method is no longer offered or its shipping price changed
 *
 * Checkouts catch it to send the customer back to the shipping method step.
 *
 * @package    Mage_Sales
 */
class Mage_Sales_Model_Quote_Address_Rate_Exception extends Mage_Core_Exception {}
