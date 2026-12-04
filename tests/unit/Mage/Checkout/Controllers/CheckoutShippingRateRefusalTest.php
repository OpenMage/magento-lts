<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Controllers;

use Mage_Checkout_Model_Session;
use Mage_Checkout_Model_Type_Multishipping;
use Mage_Checkout_Model_Type_Onepage;
use Mage_Checkout_MultishippingController;
use Mage_Checkout_OnepageController;
use Mage_Core_Controller_Request_Http;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address_Rate_Exception;
use Mage_Sales_Model_Quote_Payment;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionProperty;

/**
 * An order refused because its shipping method is gone or its price changed sends the customer back to the
 * shipping method step with the refreshed rates.
 */
final class CheckoutShippingRateRefusalTest extends OpenMageTest
{
    private const MESSAGE = 'The shipping cost of your order has changed.';

    /**
     * @group Controller
     */
    public function testOnepageSaveOrderReturnsToShippingMethodStep(): void
    {
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['save']);
        $quote->expects(self::once())->method('save')->willReturnSelf();
        $onepage = $this->createPartialMock(Mage_Checkout_Model_Type_Onepage::class, ['saveOrder', 'getQuote', 'getCheckout']);
        $onepage->method('getQuote')->willReturn($quote);
        $onepage->method('saveOrder')->willThrowException(new Mage_Sales_Model_Quote_Address_Rate_Exception(self::MESSAGE));

        $result = null;
        $subject = $this->createPartialMock(Mage_Checkout_OnepageController::class, [
            'isFormkeyValidationOnCheckoutEnabled', '_validateFormKey', '_expireAjax', 'getOnepage', '_getShippingMethodsHtml', '_prepareDataJSON',
        ]);
        $subject->method('isFormkeyValidationOnCheckoutEnabled')->willReturn(false);
        $subject->method('_validateFormKey')->willReturn(true);
        $subject->method('_expireAjax')->willReturn(false);
        $subject->method('getOnepage')->willReturn($onepage);
        $subject->method('_getShippingMethodsHtml')->willReturn('<shipping methods>');
        $subject->expects(self::once())->method('_prepareDataJSON')->willReturnCallback(
            static function (array $response) use (&$result, $subject) {
                $result = $response;
                return $subject;
            },
        );
        (new ReflectionProperty($subject, '_request'))->setValue($subject, new Mage_Core_Controller_Request_Http());

        $subject->saveOrderAction();

        self::assertSame([
            'success' => false,
            'error' => true,
            'error_messages' => self::MESSAGE,
            'goto_section' => 'shipping_method',
            'update_section' => ['name' => 'shipping-method', 'html' => '<shipping methods>'],
        ], $result);
    }

    /**
     * @group Controller
     */
    public function testMultishippingOverviewPostReturnsToShippingStep(): void
    {
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getPayment']);
        $quote->method('getPayment')->willReturn($this->createMock(Mage_Sales_Model_Quote_Payment::class));
        $checkout = $this->createPartialMock(Mage_Checkout_Model_Type_Multishipping::class, ['getQuote', 'createOrders']);
        $checkout->method('getQuote')->willReturn($quote);
        $checkout->method('createOrders')->willThrowException(new Mage_Sales_Model_Quote_Address_Rate_Exception(self::MESSAGE));

        $session = $this->createPartialMock(Mage_Checkout_Model_Session::class, ['addError']);
        $session->expects(self::once())->method('addError')->with(self::MESSAGE);

        $subject = $this->createPartialMock(Mage_Checkout_MultishippingController::class, [
            '_validateFormKey', '_validateMinimumAmount', '_getCheckout', '_getCheckoutSession', '_redirect',
        ]);
        $subject->method('_validateFormKey')->willReturn(true);
        $subject->method('_validateMinimumAmount')->willReturn(true);
        $subject->method('_getCheckout')->willReturn($checkout);
        $subject->method('_getCheckoutSession')->willReturn($session);
        $subject->expects(self::once())->method('_redirect')->with('*/*/backToShipping')->willReturnSelf();
        (new ReflectionProperty($subject, '_request'))->setValue($subject, new Mage_Core_Controller_Request_Http());

        $subject->overviewPostAction();
    }
}
