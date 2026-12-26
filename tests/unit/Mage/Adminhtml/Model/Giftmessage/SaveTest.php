<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Model\Giftmessage;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage_Adminhtml_Model_Giftmessage_Save as Subject;
use Mage_Core_Exception;
use Mage_GiftMessage_Model_Message;
use Mage_Sales_Model_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Model\Giftmessage\SaveTrait;
use ReflectionMethod;

final class SaveTest extends OpenMageTest
{
    use SaveTrait;

    private const MESSAGE = ['sender' => 'Ann', 'recipient' => 'Bob', 'message' => 'Happy birthday'];

    /**
     * Each caller saves only its own kind of message: the order create form those of the
     * session quote, the order view those of an order. A single message of another kind
     * refuses the whole request before anything is saved.
     *
     * @param array<mixed> $posted
     */
    #[Group('Model')]
    #[DataProvider('provideSaveAllData')]
    public function testSaveAll(string $method, array $posted, bool $expectSaved): void
    {
        $subject = $this->createPartialMock(Subject::class, ['_saveOne']);
        $subject->expects($expectSaved ? self::exactly(count($posted)) : self::never())->method('_saveOne')->willReturnSelf();
        $subject->setGiftmessages($posted);

        if (!$expectSaved) {
            $this->expectException(Mage_Core_Exception::class);
            $this->expectExceptionMessage('An error occurred while saving the gift message.');
        }

        if ($method === 'saveAllInOrder') {
            $subject->saveAllInOrder();
        } else {
            $subject->saveAllInQuote();
        }
    }

    /**
     * @return Generator<string, array<mixed>>
     */
    public static function provideSaveAllData(): Generator
    {
        $message = self::MESSAGE;

        yield 'quote: quote message' => ['saveAllInQuote', [5 => ['type' => 'main', ...$message]], true];
        yield 'quote: quote item message' => ['saveAllInQuote', [51 => ['type' => 'item', ...$message]], true];
        yield 'quote: both' => ['saveAllInQuote', [5 => ['type' => 'main', ...$message], 51 => ['type' => 'item', ...$message]], true];
        yield 'quote: order message refused' => ['saveAllInQuote', [7 => ['type' => 'order', ...$message]], false];
        yield 'quote: order item message refused' => ['saveAllInQuote', [70 => ['type' => 'order_item', ...$message]], false];
        yield 'quote: one order message refuses all' => [
            'saveAllInQuote',
            [5 => ['type' => 'main', ...$message], 7 => ['type' => 'order', ...$message]],
            false,
        ];
        yield 'quote: message without type refused' => ['saveAllInQuote', [5 => $message], false];
        yield 'quote: unknown type refused' => ['saveAllInQuote', [5 => ['type' => 'quote', ...$message]], false];
        yield 'quote: non-array message refused' => ['saveAllInQuote', [5 => 'main'], false];
        yield 'order: order message' => ['saveAllInOrder', [7 => ['type' => 'order', ...$message]], true];
        yield 'order: order item message' => ['saveAllInOrder', [70 => ['type' => 'order_item', ...$message]], true];
        yield 'order: quote message refused' => ['saveAllInOrder', [5 => ['type' => 'main', ...$message]], false];
        yield 'order: quote item message refused' => ['saveAllInOrder', [51 => ['type' => 'item', ...$message]], false];
    }

    /**
     * A posted gift_message_id or customer_id does not change which message is saved or whose it is.
     */
    #[Group('Model')]
    public function testSaveOneKeepsOnlyMessageFields(): void
    {
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, []);
        $quote->setGiftMessageId(0);

        $message = $this->createPartialMock(Mage_GiftMessage_Model_Message::class, ['load', 'save', 'getId']);
        $message->expects(self::never())->method('load');
        $message->expects(self::once())->method('save')->willReturnSelf();
        $message->method('getId')->willReturn(33);

        $subject = $this->createPartialMock(Subject::class, ['_getGiftmessageModel', '_getQuote']);
        $subject->method('_getGiftmessageModel')->willReturn($message);
        $subject->method('_getQuote')->willReturn($quote);

        (new ReflectionMethod($subject, '_saveOne'))->invoke(
            $subject,
            5,
            ['type' => 'main', 'gift_message_id' => '99', 'customer_id' => '4', ...self::MESSAGE],
        );

        self::assertSame(['type' => 'main', ...self::MESSAGE], $message->getData());
        self::assertSame(33, $quote->getGiftMessageId());
    }
}
