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
use Mage_Checkout_Block_Cart_Shipping as Subject;
use Mage_Core_Model_Session;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Checkout\Block\Cart\ShippingTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class ShippingTest extends OpenMageTest
{
    use ShippingTrait;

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
     * Both shipping estimate form URLs carry the session form key, which the cart controller requires
     *
     * @param 'getFormActionUrl'|'getUpdateFormActionUrl' $method
     */
    #[DataProvider('provideFormActionUrl')]
    #[Group('Block')]
    public function testFormActionUrlCarriesFormKey(string $method, string $route): void
    {
        $subject = new Subject();
        $result = match ($method) {
            'getFormActionUrl' => $subject->getFormActionUrl(),
            'getUpdateFormActionUrl' => $subject->getUpdateFormActionUrl(),
        };

        self::assertStringContainsString('/checkout/cart/' . $route . '/', $result);
        self::assertStringContainsString('/form_key/' . self::FORM_KEY . '/', $result);
    }

    /**
     * @return iterable<string, array{'getFormActionUrl'|'getUpdateFormActionUrl', string}>
     */
    public static function provideFormActionUrl(): iterable
    {
        yield 'estimate' => ['getFormActionUrl', 'estimatePost'];
        yield 'update estimate' => ['getUpdateFormActionUrl', 'estimateUpdatePost'];
    }
}
