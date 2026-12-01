<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Model\Sales\Order;

use Mage_Adminhtml_Model_Sales_Order_Create as Subject;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Address;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Model\Sales\Order\CreateTrait;

final class CreateTest extends OpenMageTest
{
    use CreateTrait;

    /**
     * The order comment cannot point the quote at another gift message.
     *
     * @group Model
     */
    public function testImportPostDataIgnoresCommentGiftMessageId(): void
    {
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, []);
        $quote->setGiftMessageId(3);

        $subject = $this->createPartialMock(Subject::class, ['getQuote']);
        $subject->method('getQuote')->willReturn($quote);

        $subject->importPostData(['comment' => ['customer_note' => 'Leave at the door', 'gift_message_id' => '99']]);

        self::assertSame('Leave at the door', $quote->getCustomerNote());
        self::assertSame(3, $quote->getGiftMessageId());
    }

    /**
     * A posted address cannot point the order at another gift message.
     *
     * @group Model
     */
    public function testSetShippingAddressIgnoresGiftMessageId(): void
    {
        $quote = $this->createPartialMock(Mage_Sales_Model_Quote::class, ['isVirtual', 'setShippingAddress']);
        $quote->method('isVirtual')->willReturn(true);
        $quote->expects(self::once())->method('setShippingAddress')->with(self::callback(
            static fn(Mage_Sales_Model_Quote_Address $address): bool => $address->getCity() === 'Springfield'
                && !$address->hasData('gift_message_id'),
        ))->willReturnSelf();

        $subject = $this->createPartialMock(Subject::class, ['getQuote']);
        $subject->method('getQuote')->willReturn($quote);

        $subject->setShippingAddress(['city' => 'Springfield', 'gift_message_id' => '99']);
    }
}
