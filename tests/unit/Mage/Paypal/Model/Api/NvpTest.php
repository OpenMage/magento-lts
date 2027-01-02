<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Model\Api;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Core_Model_Logger;
use Mage_Paypal_Model_Api_Nvp as Subject;
use Mage_Paypal_Model_Config;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Paypal\Model\Api\NvpTrait;
use ReflectionMethod;
use ReflectionProperty;

final class NvpTest extends OpenMageTest
{
    use NvpTrait;

    protected function tearDown(): void
    {
        Mage::unregister('_singleton/core/logger');
        parent::tearDown();
    }

    /**
     * The debug log leaves out the API credentials and the shipping options callback URL, whose signature is a
     * credential for the quote
     */
    #[Group('Model')]
    public function testDebugLogLeavesOutCredentialsAndCallbackUrl(): void
    {
        $logged = [];
        $logger = $this->createPartialMock(Mage_Core_Model_Logger::class, ['log']);
        $logger->method('log')->willReturnCallback(static function (mixed $message) use (&$logged): void {
            $logged[] = $message;
        });
        Mage::unregister('_singleton/core/logger');
        Mage::register('_singleton/core/logger', $logger);

        $config = new Mage_Paypal_Model_Config([Mage_Paypal_Model_Config::METHOD_WPP_EXPRESS]);
        (new ReflectionProperty(Mage_Paypal_Model_Config::class, '_config'))->setValue($config, ['debug' => '1']);
        $subject = new Subject();
        $subject->setConfigObject($config);

        $callbackUrl = 'https://example.com/paypal/express/shippingOptionsCallback/quote_id/42/signature/' . str_repeat('a', 64) . '/';
        (new ReflectionMethod(Subject::class, '_debug'))->invoke($subject, [
            'url' => 'https://api-3t.paypal.com/nvp',
            'SetExpressCheckout' => [
                'METHOD' => 'SetExpressCheckout',
                'PWD' => 'secret-password',
                'SIGNATURE' => 'api-signature',
                'CALLBACK' => $callbackUrl,
                'CALLBACKTIMEOUT' => 6,
            ],
        ]);

        self::assertCount(1, $logged);
        self::assertIsArray($logged[0]);
        $request = $logged[0]['SetExpressCheckout'];
        self::assertSame('****', $request['CALLBACK']);
        self::assertSame('****', $request['PWD']);
        self::assertSame('****', $request['SIGNATURE']);
        self::assertSame(6, $request['CALLBACKTIMEOUT']);
        self::assertStringNotContainsString(str_repeat('a', 64), (string) json_encode($logged));
    }
}
