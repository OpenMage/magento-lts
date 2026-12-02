<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Product\Attribute\Media;

use Generator;

trait ApiTrait
{
    /**
     * @return Generator<string, array{string}>
     */
    public static function provideReplaceImageFileRefusedNameData(): Generator
    {
        yield 'parent segments to the media root' => ['/../outside.png'];
        yield 'parent segments through an existing directory' => ['/c/a/../../../outside.png'];
        yield 'parent segments with backslashes' => ['\\c\\a\\..\\..\\..\\outside.png'];
        yield 'NUL byte' => ["/c/a/canary.png\0.php"];
        yield 'php extension' => ['/c/a/canary.php'];
        yield 'phtml extension' => ['/c/a/canary.phtml'];
        yield 'svg extension' => ['/c/a/canary.svg'];
        yield 'no extension' => ['/c/a/canary'];
    }
}
