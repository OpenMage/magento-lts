<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Catalog\Model\Product\Attribute\Backend;

use Generator;

trait MediaTrait
{
    /**
     * @return Generator<string, array{string}>
     */
    public static function provideTraversalFileData(): Generator
    {
        yield 'parent segments' => ['/../../../../protected.txt'];
        yield 'parent segments with tmp suffix' => ['/../../../../protected.txt.tmp'];
        yield 'parent segment in the middle' => ['/a/../../../b/image.jpg'];
        yield 'trailing parent segment' => ['/a/b/..'];
        yield 'backslash parent segments' => ['\\..\\..\\..\\..\\protected.txt'];
        yield 'NUL byte' => ["/a/b/image.jpg\0.tmp"];
        yield 'empty string' => [''];
    }

    /**
     * @return Generator<string, array{string}>
     */
    public static function provideValidFileData(): Generator
    {
        yield 'dispersed tmp upload' => ['/a/b/image.jpg.tmp'];
        yield 'dispersed upload' => ['/a/b/image.jpg'];
        yield 'double dot inside a name' => ['/a/b/image..jpg'];
    }

    /**
     * @return Generator<string, array{string}>
     */
    public static function provideUnsafeNewImageFileData(): Generator
    {
        yield 'single quotes' => ["/a/b/x'onmouseover='alert(1)'.jpg.tmp"];
        yield 'double quote and markup' => ['/a/b/x"><img src=x onerror=alert(1)>.jpg'];
        yield 'space' => ['/a/b/my image.jpg'];
        yield 'not an image extension' => ['/a/b/image.php.tmp'];
        yield 'no extension' => ['/a/b/image'];
        yield 'double tmp suffix' => ['/a/b/image.jpg.tmp.tmp'];
        yield 'trailing newline' => ["/a/b/image.jpg\n"];
    }
}
