<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Controllers;

use Mage;
use Mage_Catalog_Model_Product;
use Mage_Checkout_Helper_Data;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Paypal_ExpressController as Subject;
use Mage_Paypal_Model_Payment;
use Mage_Sales_Model_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use Override;

final class ExpressControllerTest extends OpenMageTest
{
    private const CHECKOUT_HELPER_KEY = '_helper/checkout';

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        require_once Mage::getModuleDir('controllers', 'Mage_Paypal') . '/ExpressController.php';
    }

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();
        // Zend_Controller_Request_Http::setPost() writes to the superglobal
        $_POST = [];
        Mage::getSingleton('checkout/session')->unsetData(Mage_Paypal_Model_Payment::PAYPAL_EXPRESS_BUY_NOW_QUOTE_ID);
    }

    #[Override]
    protected function tearDown(): void
    {
        Mage::unregister(self::CHECKOUT_HELPER_KEY);
        Mage::getSingleton('checkout/session')->unsetData(Mage_Paypal_Model_Payment::PAYPAL_EXPRESS_BUY_NOW_QUOTE_ID);
        $_POST = [];
        parent::tearDown();
    }

    /**
     * @group Controller
     */
    public function testBuyNowChecksGuestCheckoutOnTheBuyNowQuote(): void
    {
        $product = $this->findSalableSimpleProduct();
        $checkedProductIds = [];
        $checkoutHelper = $this->getMockBuilder(Mage_Checkout_Helper_Data::class)
            ->onlyMethods(['isAllowedGuestCheckout'])
            ->getMock();
        $checkoutHelper->method('isAllowedGuestCheckout')->willReturnCallback(
            static function (Mage_Sales_Model_Quote $quote) use (&$checkedProductIds): bool {
                foreach ($quote->getAllVisibleItems() as $item) {
                    $checkedProductIds[] = (int) $item->getProductId();
                }

                return false;
            },
        );
        Mage::unregister(self::CHECKOUT_HELPER_KEY);
        Mage::register(self::CHECKOUT_HELPER_KEY, $checkoutHelper);

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $request = new Mage_Core_Controller_Request_Http('http://localhost/paypal/express/start');
        $request->setModuleName('paypal')->setControllerName('express')->setActionName('start');
        $request->setPost([
            'form_key' => Mage::getSingleton('core/session')->getFormKey(),
            'shortcut_context' => 'product',
            'product' => (string) $product->getId(),
            'qty' => '1',
        ]);
        $response = new Mage_Core_Controller_Response_Http();

        (new Subject($request, $response))->startAction();

        self::assertSame(403, $response->getHttpResponseCode());
        self::assertSame([(int) $product->getId()], $checkedProductIds);
        self::assertNull(
            Mage::getSingleton('checkout/session')->getData(Mage_Paypal_Model_Payment::PAYPAL_EXPRESS_BUY_NOW_QUOTE_ID),
        );
    }

    private function findSalableSimpleProduct(): Mage_Catalog_Model_Product
    {
        $collection = Mage::getModel('catalog/product')->getCollection()
            ->addAttributeToFilter('type_id', 'simple')
            ->addAttributeToFilter('status', 1)
            ->setPageSize(20);
        foreach ($collection as $candidate) {
            $product = Mage::getModel('catalog/product')->load($candidate->getId());
            if ($product->isSalable() && !$product->getRequiredOptions()) {
                return $product;
            }
        }

        self::markTestSkipped('No salable simple product without required options in this instance.');
    }
}
