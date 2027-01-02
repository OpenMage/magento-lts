<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Checkout\Block\Cart;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Checkout_Block_Cart_Coupon as Subject;
use Mage_Core_Model_Session;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Block\Cart\CouponTrait;

final class CouponTest extends OpenMageTest
{
    use CouponTrait;

    private const FORM_KEY = 'TestFormKey123';

    protected function setUp(): void
    {
        parent::setUp();

        $coreSession = $this->createPartialMock(Mage_Core_Model_Session::class, ['getFormKey']);
        $coreSession->method('getFormKey')->willReturn(self::FORM_KEY);
        Mage::unregister('_singleton/core/session');
        Mage::register('_singleton/core/session', $coreSession);
    }

    protected function tearDown(): void
    {
        Mage::unregister('_singleton/core/session');

        parent::tearDown();
    }

    /**
     * The discount code form URL carries the session form key, which the cart controller requires
     */
    #[Group('Block')]
    public function testGetFormActionUrlCarriesFormKey(): void
    {
        $result = (new Subject())->getFormActionUrl();

        self::assertStringContainsString('/checkout/cart/couponPost/', $result);
        self::assertStringContainsString('/form_key/' . self::FORM_KEY . '/', $result);
    }
}
