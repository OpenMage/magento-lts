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
use Mage_Checkout_Model_Type_Multishipping_State;
use Mage_Checkout_MultishippingController as Subject;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Exception;
use Mage_Customer_Model_Address;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionProperty;

final class MultishippingControllerTest extends OpenMageTest
{
    /**
     * The shipping step is reached only once the posted items and addresses are accepted.
     *
     * @group Controller
     */
    public function testAddressesPostDoesNotAdvanceWhenRowsAreRefused(): void
    {
        $ship = [[11 => ['qty' => 10, 'address' => 8]]];

        $checkout = $this->createPartialMock(
            Mage_Checkout_Model_Type_Multishipping::class,
            ['getCustomerDefaultShippingAddress', 'setShippingItemsInformation'],
        );
        $checkout->method('getCustomerDefaultShippingAddress')->willReturn($this->createMock(Mage_Customer_Model_Address::class));
        $checkout->expects(self::once())->method('setShippingItemsInformation')->with($ship)
            ->willThrowException(new Mage_Core_Exception('Please check shipping address information.'));

        $state = $this->createPartialMock(Mage_Checkout_Model_Type_Multishipping_State::class, ['setActiveStep', 'setCompleteStep']);
        $state->expects(self::never())->method('setActiveStep');
        $state->expects(self::never())->method('setCompleteStep');

        $session = $this->createPartialMock(Mage_Checkout_Model_Session::class, ['addError']);
        $session->expects(self::once())->method('addError')->with('Please check shipping address information.');

        $request = new Mage_Core_Controller_Request_Http();
        $request->setParam('continue', '1');
        $request->setPost('ship', $ship);

        $subject = $this->createPartialMock(Subject::class, [
            'isFormkeyValidationOnCheckoutEnabled', '_validateFormKey', '_getCheckout', '_getState', '_getCheckoutSession', '_redirect',
        ]);
        $subject->method('isFormkeyValidationOnCheckoutEnabled')->willReturn(false);
        $subject->method('_validateFormKey')->willReturn(true);
        $subject->method('_getCheckout')->willReturn($checkout);
        $subject->method('_getState')->willReturn($state);
        $subject->method('_getCheckoutSession')->willReturn($session);
        $subject->expects(self::once())->method('_redirect')->with('*/*/addresses')->willReturnSelf();
        (new ReflectionProperty($subject, '_request'))->setValue($subject, $request);

        $subject->addressesPostAction();
    }
}
