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
use Exception;
use Mage;
use Mage_Checkout_CartController as Subject;
use Mage_Checkout_Model_Cart;
use Mage_Core_Block_Messages;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Exception;
use Mage_Sales_Model_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;

final class CartControllerTest extends OpenMageTest
{
    private const CART_SINGLETON = '_singleton/checkout/cart';

    protected function tearDown(): void
    {
        Mage::unregister(self::CART_SINGLETON);
        parent::tearDown();
    }

    /**
     * The minicart shows the error of a refused update, and a generic one for an unexpected failure
     */
    #[DataProvider('provideAjaxUpdateErrors')]
    public function testAjaxUpdateReportsTheRefusal(?Exception $quoteException, string $expectedError): void
    {
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['getItemById']);
        $quote->method('getItemById')->willReturn(false);
        $cart = $this->createPartialMock(Mage_Checkout_Model_Cart::class, ['getQuote']);
        if ($quoteException instanceof Exception) {
            $cart->method('getQuote')->willThrowException($quoteException);
        } else {
            $cart->method('getQuote')->willReturn($quote);
        }

        $result = $this->dispatchAjax('ajaxUpdate', $cart, ['id' => '5', 'qty' => '2'], static fn(Subject $controller) => $controller->ajaxUpdateAction());

        self::assertSame(['success' => 0, 'error' => $expectedError], $result);
    }

    public static function provideAjaxUpdateErrors(): iterable
    {
        yield 'item not in the cart' => [null, 'Quote item is not found.'];
        yield 'unexpected failure' => [new RuntimeException('connection lost'), 'Can not save item.'];
    }

    #[DataProvider('provideAjaxDeleteErrors')]
    public function testAjaxDeleteReportsTheRefusal(Exception $removeException, string $expectedError): void
    {
        $cart = $this->createPartialMock(Mage_Checkout_Model_Cart::class, ['removeItem']);
        $cart->method('removeItem')->willThrowException($removeException);

        $result = $this->dispatchAjax('ajaxDelete', $cart, ['id' => '5'], static fn(Subject $controller) => $controller->ajaxDeleteAction());

        self::assertSame(['success' => 0, 'error' => $expectedError], $result);
    }

    public static function provideAjaxDeleteErrors(): iterable
    {
        yield 'refused' => [new Mage_Core_Exception('The item cannot be removed.'), 'The item cannot be removed.'];
        yield 'unexpected failure' => [new RuntimeException('connection lost'), 'Can not remove the item.'];
    }

    /**
     * @param  array<string, string>   $params
     * @param  callable(Subject): void $runAction
     * @return array<string, mixed>
     */
    private function dispatchAjax(string $action, Mage_Checkout_Model_Cart $cart, array $params, callable $runAction): array
    {
        Mage::unregister(self::CART_SINGLETON);
        Mage::register(self::CART_SINGLETON, $cart);

        $request = new Mage_Core_Controller_Request_Http('http://localhost/checkout/cart/' . $action);
        $request->setParams($params + ['form_key' => Mage::getSingleton('core/session')->getFormKey()]);
        $request->setActionName($action);

        $response = new Mage_Core_Controller_Response_Http();

        $runAction(new Subject($request, $response));

        $body = $response->getBody();
        self::assertIsString($body);

        return json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * @throws Mage_Core_Exception
     */
    #[Group('Controller')]
    public function testEstimatePostSanitizesInvalidCountryIdErrorMessage(): void
    {
        $unsanitaryText = '<script>alert("xss")</script>';

        $request = new Mage_Core_Controller_Request_Http('http://localhost/checkout/cart/estimatePost');
        $request->setParam('country_id', $unsanitaryText);
        $request->setParam('form_key', Mage::getSingleton('core/session')->getFormKey());
        // Need to set request's action name to anything b/c CartController's implementation assumes it's not null
        $request->setActionName('test');

        $response = new Mage_Core_Controller_Response_Http();

        (new Subject($request, $response))->estimatePostAction();

        // When the country_id is invalid, the controller writes an error to the
        // session and redirects the client back to the previous page, which
        // will render a Mage_Core_Block_Messages. If the invalid country_id is
        // rendered in a message without being sanitized, the test fails.

        $session = Mage::getSingleton('checkout/session');

        /** @var Mage_Core_Block_Messages $block */
        $block = Mage::getModel('core/layout')->createBlock('core/messages', 'test_xss_messages');
        $block->addMessages($session->getMessages(true));

        $html = $block->toHtml();

        self::assertStringNotContainsString(
            '<script',
            (string) $html,
            'XSS payload in country_id was rendered unescaped in message output',
        );
    }
}
