<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Controllers\Sales\Order;

use PHPUnit\Framework\Attributes\Group;
use Generator;
use Mage_Adminhtml_Model_Session_Quote;
use Mage_Adminhtml_Sales_Order_CreateController as Subject;
use Mage_Sales_Model_Quote_Item;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

final class CreateControllerTest extends OpenMageTest
{
    /**
     * The configure dialog of the order items shows only an item of the order being built.
     */
    #[DataProvider('provideQuoteItems')]
    #[Group('Controller')]
    public function testIsSessionQuoteItem(int $sessionQuoteId, int $itemQuoteId, bool $expected): void
    {
        $session = $this->createPartialMock(Mage_Adminhtml_Model_Session_Quote::class, []);
        $session->setQuoteId($sessionQuoteId === 0 ? null : $sessionQuoteId);

        $quoteItem = new Mage_Sales_Model_Quote_Item();
        $quoteItem->setId(31)->setQuoteId($itemQuoteId);

        $subject = $this->createPartialMock(Subject::class, ['_getSession']);
        $subject->method('_getSession')->willReturn($session);

        self::assertSame($expected, (new ReflectionMethod($subject, 'isSessionQuoteItem'))->invoke($subject, $quoteItem));
    }

    /**
     * Session quote (0: none), the quote of the item, whether the item may be configured.
     *
     * @return Generator<string, array{int, int, bool}>
     */
    public static function provideQuoteItems(): Generator
    {
        yield 'item of the session quote' => [545, 545, true];
        yield 'item of another quote' => [545, 546, false];
        yield 'no session quote' => [0, 546, false];
        yield 'item without a quote' => [0, 0, false];
    }
}
