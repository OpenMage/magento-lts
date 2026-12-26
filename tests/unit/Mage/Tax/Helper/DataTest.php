<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Tax\Helper;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use PHPUnit\Framework\Attributes\DataProvider;
use Override;
use Mage;
use Mage_Tax_Helper_Data as Subject;
use Mage_Tax_Model_Calculation;
use Mage_Tax_Model_Config;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Tax\TaxTrait;

final class DataTest extends OpenMageTest
{
    use TaxTrait;

    private static Subject $subject;

    public const SKIP_INCOMPLETE = 'incomplete';

    public const SKIP_WITH_LOCAL_DATA = 'Constant DATA_MAY_CHANGED is defined.';

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('tax/data');
    }

    #[Group('Helper')]
    public function testGetPostCodeSubStringLength(): void
    {
        self::assertSame(10, self::$subject->getPostCodeSubStringLength());
    }

    #[Group('Helper')]
    public function testGetConfig(): void
    {
        self::assertInstanceOf(Mage_Tax_Model_Config::class, self::$subject->getConfig());
    }

    #[Group('Helper')]
    public function testGetCalculator(): void
    {
        self::assertInstanceOf(Mage_Tax_Model_Calculation::class, self::$subject->getCalculator());
    }

    #[Group('Helper')]
    #[DoesNotPerformAssertions]
    public function testGetProductPrice(): void
    {
        self::markTestSkipped(self::SKIP_INCOMPLETE);
        /** @phpstan-ignore deadCode.unreachable */
        self::assertSame('', self::$subject->getProductPrice());
    }

    #[Group('Helper')]
    public function testPriceIncludesTax(): void
    {
        self::assertFalse(self::$subject->priceIncludesTax());
    }

    #[Group('Helper')]
    public function testApplyTaxAfterDiscount(): void
    {
        self::assertTrue(self::$subject->applyTaxAfterDiscount());
    }

    #[Group('Helper')]
    #[DataProvider('provideGetIncExcText')]
    public function testGetIncExcText(string $expectedResult, bool $flag): void
    {
        self::assertStringContainsString($expectedResult, self::$subject->getIncExcText($flag));
    }

    #[Group('Helper')]
    public function testGetPriceDisplayType(): void
    {
        self::assertSame(1, self::$subject->getPriceDisplayType());
    }

    #[Group('Helper')]
    #[DoesNotPerformAssertions]
    public function testNeedPriceConversion(): void
    {
        self::markTestSkipped(self::SKIP_INCOMPLETE);
        /** @phpstan-ignore deadCode.unreachable */
        self::assertSame(1, self::$subject->needPriceConversion());
    }

    #[Group('Helper')]
    #[DoesNotPerformAssertions]
    public function testGetPriceFormat(): void
    {
        self::markTestSkipped(self::SKIP_INCOMPLETE);
        /** @phpstan-ignore deadCode.unreachable */
        self::assertSame('', self::$subject->getPriceFormat());
    }

    #[Group('Helper')]
    public function testGetAllRatesByProductClass(): void
    {
        if (defined('DATA_MAY_CHANGED')) {
            self::markTestSkipped(self::SKIP_WITH_LOCAL_DATA);
        }

        self::assertSame('{"value_2":8.25,"value_4":0}', self::$subject->getAllRatesByProductClass());
    }

    #[Group('Helper')]
    #[DoesNotPerformAssertions]
    public function testGetPrice(): void
    {
        self::markTestSkipped(self::SKIP_INCOMPLETE);
        /** @phpstan-ignore deadCode.unreachable */
        self::assertFalse(self::$subject->getPrice());
    }

    #[Group('Helper')]
    public function testDisplayPriceIncludingTax(): void
    {
        self::assertFalse(self::$subject->displayPriceIncludingTax());
    }

    #[Group('Helper')]
    public function testDisplayPriceExcludingTax(): void
    {
        self::assertTrue(self::$subject->displayPriceExcludingTax());
    }

    #[Group('Helper')]
    public function testDisplayBothPrices(): void
    {
        self::assertFalse(self::$subject->displayBothPrices());
    }

    #[Group('Helper')]
    #[DataProvider('provideGetIncExcTaxLabel')]
    public function testGetIncExcTaxLabel(string $expectedResult, bool $flag): void
    {
        self::assertStringContainsString($expectedResult, self::$subject->getIncExcTaxLabel($flag));
    }

    #[Group('Helper')]
    public function testShippingPriceIncludesTax(): void
    {
        self::assertFalse(self::$subject->shippingPriceIncludesTax());
    }

    #[Group('Helper')]
    public function testGetShippingPriceDisplayType(): void
    {
        self::assertSame(1, self::$subject->getShippingPriceDisplayType());
    }

    #[Group('Helper')]
    public function testDisplayShippingPriceIncludingTax(): void
    {
        self::assertFalse(self::$subject->displayShippingPriceIncludingTax());
    }

    #[Group('Helper')]
    public function testDisplayShippingPriceExcludingTax(): void
    {
        self::assertTrue(self::$subject->displayShippingPriceExcludingTax());
    }

    #[Group('Helper')]
    public function testDisplayShippingBothPrices(): void
    {
        self::assertFalse(self::$subject->displayShippingBothPrices());
    }

    #[Group('Helper')]
    public function testGetShippingTaxClass(): void
    {
        self::assertSame(0, self::$subject->getShippingTaxClass(null));
    }

    #[Group('Helper')]
    public function testGetShippingPrice(): void
    {
        self::assertEqualsWithDelta(100.0, self::$subject->getShippingPrice(100.0), PHP_FLOAT_EPSILON);
    }

    #[Group('Helper')]
    public function testDiscountTax(): void
    {
        self::assertFalse(self::$subject->discountTax());
    }

    #[Group('Helper')]
    public function testGetTaxBasedOn(): void
    {
        self::assertSame('shipping', self::$subject->getTaxBasedOn());
    }

    #[Group('Helper')]
    public function testApplyTaxOnCustomPrice(): void
    {
        self::assertTrue(self::$subject->applyTaxOnCustomPrice());
    }

    #[Group('Helper')]
    public function testApplyTaxOnOriginalPrice(): void
    {
        self::assertFalse(self::$subject->applyTaxOnOriginalPrice());
    }

    #[Group('Helper')]
    public function testGetCalculationSequence(): void
    {
        self::assertSame('1_0', self::$subject->getCalculationSequence());
    }

    #[Group('Helper')]
    public function testGetCalculationAgorithm(): void
    {
        self::assertSame('TOTAL_BASE_CALCULATION', self::$subject->getCalculationAgorithm());
    }

    #[Group('Helper')]
    public function testIsWrongDisplaySettingsIgnored(): void
    {
        self::assertFalse(self::$subject->isWrongDisplaySettingsIgnored());
    }

    #[Group('Helper')]
    public function testIsWrongDiscountSettingsIgnored(): void
    {
        self::assertFalse(self::$subject->isWrongDiscountSettingsIgnored());
    }

    #[Group('Helper')]
    public function testIsConflictingFptTaxConfigurationSettingsIgnored(): void
    {
        self::assertFalse(self::$subject->isConflictingFptTaxConfigurationSettingsIgnored());
    }

    #[Group('Helper')]
    public function testIsCrossBorderTradeEnabled(): void
    {
        self::assertFalse(self::$subject->isCrossBorderTradeEnabled());
    }
}
