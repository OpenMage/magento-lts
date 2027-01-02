<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Controllers;

use PHPUnit\Framework\Attributes\Group;
use Iterator;
use Mage;
use Mage_Checkout_CartController as Subject;
use Mage_Checkout_Model_Session;
use Mage_Core_Controller_Request_Http;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\ShippingRatesTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;

/**
 * The cart page's shipping estimate stores only a shipping method offered for the estimated address.
 */
final class CartControllerShippingMethodTest extends OpenMageTest
{
    use ShippingRatesTrait;

    #[DataProvider('provideEstimateMethods')]
    #[Group('Controller')]
    public function testEstimateUpdatePostStoresOnlyOfferedMethod(mixed $method, bool $accepted, bool $error): void
    {
        $address = $this->createPartialMock(Mage_Sales_Model_Quote_Address::class, ['save']);
        $address->expects($accepted ? self::once() : self::never())->method('save')->willReturnSelf();
        $this->setShippingRates($address, [
            $this->createShippingRate('flatrate_flatrate', 5.0),
            $this->createCarrierErrorRate('tablerate'),
        ]);

        $session = $this->createPartialMock(Mage_Checkout_Model_Session::class, ['addError']);
        $session->expects($error ? self::once() : self::never())->method('addError')->with('Invalid shipping method.');

        $request = new Mage_Core_Controller_Request_Http();
        $request->setParam('estimate_method', $method);
        $request->setParam('form_key', Mage::getSingleton('core/session')->getFormKey());

        $subject = $this->getMockWithCalledMethods(Subject::class, [
            '_getQuote' => $this->getMockWithCalledMethods(Mage_Sales_Model_Quote::class, ['getShippingAddress' => $address]),
            '_getSession' => $session,
            '_goBack' => self::WILL_RETURN_SELF,
        ]);
        (new ReflectionProperty($subject, '_request'))->setValue($subject, $request);

        $subject->estimateUpdatePostAction();

        self::assertSame($accepted ? $method : null, $address->getShippingMethod());
    }

    public static function provideEstimateMethods(): Iterator
    {
        yield 'offered rate' => ['flatrate_flatrate', true, false];
        yield 'carrier error row' => ['tablerate_error', false, true];
        yield 'unknown rate' => ['ups_GND', false, true];
        yield 'array' => [['flatrate_flatrate'], false, false];
    }
}
