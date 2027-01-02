<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Resource\Helper;

use Mage;
use Mage_Catalog_Model_Resource_Helper_Mysql4 as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Resource\Helper\Mysql4Trait;

final class Mysql4Test extends OpenMageTest
{
    use Mysql4Trait;

    public function testFlatDdlUsesCompleteTypeNamesAndPreservesShape(): void
    {
        $helper = Mage::getResourceHelper('catalog');
        self::assertInstanceOf(Subject::class, $helper);
        $column = ['type' => 'text', 'length' => 255, 'nullable' => true, 'unsigned' => false, 'default' => null];
        $description = [
            'DATA_TYPE' => 'varchar', 'LENGTH' => '255', 'SCALE' => null, 'PRECISION' => null,
            'UNSIGNED' => null, 'NULLABLE' => true, 'DEFAULT' => null, 'IDENTITY' => false,
        ];
        self::assertTrue($helper->compareIndexColumnProperties($column, $description));
        foreach (['LENGTH' => 254, 'NULLABLE' => false, 'DEFAULT' => '', 'DATA_TYPE' => 'text'] as $field => $value) {
            self::assertFalse($helper->compareIndexColumnProperties($column, [$field => $value] + $description));
        }

        $column = ['type' => 'decimal', 'length' => '12,4'] + $column;
        $description = ['DATA_TYPE' => 'decimal', 'PRECISION' => '12', 'SCALE' => '4', 'LENGTH' => null] + $description;
        self::assertTrue($helper->compareIndexColumnProperties($column, $description));
        self::assertFalse($helper->compareIndexColumnProperties($column, ['SCALE' => '2'] + $description));

        $column = ['type' => 'integer', 'unsigned' => true, 'length' => null] + $column;
        $description = ['DATA_TYPE' => 'int', 'UNSIGNED' => true, 'PRECISION' => null, 'SCALE' => null] + $description;
        self::assertTrue($helper->compareIndexColumnProperties($column, $description));
        self::assertTrue($helper->compareIndexColumnProperties($column, ['DATA_TYPE' => 'int unsigned'] + $description));
        self::assertFalse($helper->compareIndexColumnProperties($column, ['UNSIGNED' => false] + $description));
    }
}
