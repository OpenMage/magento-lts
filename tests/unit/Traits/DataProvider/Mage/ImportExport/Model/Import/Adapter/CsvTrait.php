<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\ImportExport\Model\Import\Adapter;

use Generator;

trait CsvTrait
{
    /**
     * @return Generator<string, array{string}>
     */
    public static function provideReadData(): Generator
    {
        $rows = "A-1,Café\r\nA-2,Tea\r\n";

        yield 'without byte order mark' => ["sku,name\r\n" . $rows];
        yield 'with byte order mark' => ["\xEF\xBB\xBFsku,name\r\n" . $rows];
        yield 'with byte order mark and quotes' => ["\xEF\xBB\xBF\"sku\",\"name\"\r\n" . $rows];
    }
}
