<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Bundle\Model\Product;

use PHPUnit\Framework\Attributes\Group;
use Mage_Bundle_Model_Product_Price as Subject;
use Mage_Catalog_Model_Product;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Bundle\Model\Product\PriceTrait;

final class PriceTest extends OpenMageTest
{
    use PriceTrait;

    /**
     * The bundle product page prices every selection with getSelectionPreFinalPrice(); it must not go through the
     * deprecated getSelectionPrice(), and must pass the same arguments that method did
     */
    #[Group('Model')]
    public function testGetSelectionPreFinalPriceRaisesNoDeprecation(): void
    {
        $bundle = new Mage_Catalog_Model_Product();
        $selection = new Mage_Catalog_Model_Product();

        $subject = $this->createPartialMock(Subject::class, ['getSelectionFinalTotalPrice']);
        $subject->expects(self::once())
            ->method('getSelectionFinalTotalPrice')
            ->with($bundle, $selection, 0, 2.0)
            ->willReturn(42.5);

        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            $price = $subject->getSelectionPreFinalPrice($bundle, $selection, 2.0);
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertSame(42.5, $price);
    }
}
