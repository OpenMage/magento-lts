<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace unit\Mage\Sales\Helper;

use PHPUnit\Framework\Attributes\Group;
use Override;
use Mage;
use Mage_Sales_Helper_Data as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class DataTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('sales/data');
    }

    #[Group('Helper')]
    public function testCanSendNewOrderConfirmationEmail(): void
    {
        self::assertIsBool(self::$subject->canSendNewOrderConfirmationEmail());
    }

    #[Group('Helper')]
    public function testCanSendNewOrderEmail(): void
    {
        self::assertIsBool(self::$subject->canSendNewOrderEmail());
    }

    #[Group('Helper')]
    public function testCanSendOrderCommentEmail(): void
    {
        self::assertIsBool(self::$subject->canSendOrderCommentEmail());
    }

    #[Group('Helper')]
    public function testCanSendNewShipmentEmail(): void
    {
        self::assertIsBool(self::$subject->canSendNewShipmentEmail());
    }

    #[Group('Helper')]
    public function testCanSendShipmentCommentEmail(): void
    {
        self::assertIsBool(self::$subject->canSendShipmentCommentEmail());
    }

    #[Group('Helper')]
    public function testCanSendNewInvoiceEmail(): void
    {
        self::assertIsBool(self::$subject->canSendNewInvoiceEmail());
    }

    #[Group('Helper')]
    public function testCanSendInvoiceCommentEmail(): void
    {
        self::assertIsBool(self::$subject->canSendInvoiceCommentEmail());
    }

    #[Group('Helper')]
    public function testCanSendNewCreditmemoEmail(): void
    {
        self::assertIsBool(self::$subject->canSendNewCreditmemoEmail());
    }

    #[Group('Helper')]
    public function testCanSendCreditmemoCommentEmail(): void
    {
        self::assertIsBool(self::$subject->canSendCreditmemoCommentEmail());
    }

    #[Group('Helper')]
    public function testGetOldFieldMap(): void
    {
        self::assertIsArray(self::$subject->getOldFieldMap('invalid_string'));
    }
}
