<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\SalesRule\Model;

use Mage;
use Mage_Sales_Model_Quote_Address;
use Mage_SalesRule_Model_Rule as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class RuleTest extends OpenMageTest
{
    /**
     * Clearing the cached result of one address leaves the other addresses of a multishipping quote alone
     *
     * @group Model
     */
    public function testUnsIsValidForAddress(): void
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('salesrule/rule');
        /** @var Mage_Sales_Model_Quote_Address $address */
        $address = Mage::getModel('sales/quote_address');
        $address->setId(7);
        /** @var Mage_Sales_Model_Quote_Address $other */
        $other = Mage::getModel('sales/quote_address');
        $other->setId(8);

        $subject->setIsValidForAddress($address, true)->setIsValidForAddress($other, true);

        self::assertSame($subject, $subject->unsIsValidForAddress($address));
        self::assertFalse($subject->hasIsValidForAddress($address));
        self::assertTrue($subject->hasIsValidForAddress($other));
    }
}
