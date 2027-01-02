<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Helper;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Checkout_Helper_Data as Subject;
use Mage_Core_Model_Config;
use Mage_Sales_Model_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Helper\DataTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class DataTest extends OpenMageTest
{
    use DataTrait;

    #[DataProvider('provideGetQuoteCheckoutMethodData')]
    #[Group('Helper')]
    public function testGetQuoteCheckoutMethod(string $expected, ?string $checkoutMethod, ?int $customerId): void
    {
        $subject = Mage::helper('checkout');
        self::assertInstanceOf(Subject::class, $subject);

        $quote = new Mage_Sales_Model_Quote();
        $quote->setData('checkout_method', $checkoutMethod);
        $quote->setCustomerId($customerId);

        self::assertSame($expected, $subject->getQuoteCheckoutMethod($quote));
    }

    /**
     * The cart, the checkout page and order placement refuse a cart below the Minimum Order Amount with the store's
     * configured message, or a default one
     */
    #[DataProvider('provideGetMinimumAmountErrorData')]
    #[Group('Helper')]
    public function testGetMinimumAmountError(string $expected, ?string $configured): void
    {
        $subject = Mage::helper('checkout');
        self::assertInstanceOf(Subject::class, $subject);

        $config = Mage::getConfig();
        self::assertInstanceOf(Mage_Core_Model_Config::class, $config);
        $store = Mage::app()->getStore();
        $path = 'sales/minimum_order/error_message';
        $storeNode = 'stores/' . $store->getCode();
        $hadSalesNode = (bool) $config->getNode($storeNode . '/sales');
        $previous = $store->getConfig($path);
        $store->setConfig($path, $configured);

        try {
            self::assertSame($expected, $subject->getMinimumAmountError($store));
        } finally {
            $store->setConfig($path, $previous);
            // setConfig() creates the section in the store's config when it has none: remove it again
            if (!$hadSalesNode) {
                $node = $config->getNode($storeNode);
                unset($node->sales);
            }
        }
    }
}
