<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Sales\Model\Quote;

use Mage_Sales_Model_Quote_Item as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Sales\Model\Quote\ItemTrait;

final class ItemTest extends OpenMageTest
{
    use ItemTrait;

    /**
     * The tax total (Mage_Tax_Model_Sales_Total_Quote_Tax) writes tax_amount and base_tax_amount on every quote item;
     * reading them is not deprecated
     *
     * @group Model
     */
    public function testTaxAmountGettersAreNotDeprecated(): void
    {
        $subject = $this->createSubject();

        $deprecations = $this->collectDeprecations(static function () use ($subject): void {
            self::assertSame(1.65, $subject->getTaxAmount());
            self::assertSame(1.5, $subject->getBaseTaxAmount());
        });

        self::assertSame([], $deprecations);
    }

    /**
     * Placing an order copies the quote item's fieldset sales_convert_quote_item (to_order_item, which holds
     * tax_amount and base_tax_amount) with Mage_Core_Helper_Data::copyFieldset(), which reads each field with
     * getDataUsingMethod(): no deprecation per order line
     *
     * @group Model
     */
    public function testReadingTheTaxFieldsByNameLogsNoDeprecation(): void
    {
        $subject = $this->createSubject();

        $deprecations = $this->collectDeprecations(static function () use ($subject): void {
            self::assertSame(1.65, $subject->getDataUsingMethod('tax_amount'));
            self::assertSame(1.5, $subject->getDataUsingMethod('base_tax_amount'));
        });

        self::assertSame([], $deprecations);
    }

    private function createSubject(): Subject
    {
        $subject = new Subject();
        $subject->setData('tax_amount', 1.65);
        $subject->setData('base_tax_amount', 1.5);

        return $subject;
    }

    /**
     * The deprecations raised while the callback runs (PHP 8.4's #[Deprecated] raises E_USER_DEPRECATED)
     *
     * @return list<string>
     */
    private function collectDeprecations(callable $callback): array
    {
        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_DEPRECATED | E_USER_DEPRECATED);

        try {
            $callback();
        } finally {
            restore_error_handler();
        }

        return $deprecations;
    }
}
