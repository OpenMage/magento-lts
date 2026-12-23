<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Uploader\Model\Config;

use Generator;

trait BrowsebuttonTrait
{
    /**
     * @return Generator<string, string[], void, void>
     */
    public static function provideGetMimeTypesByExtensions(): Generator
    {
        yield 'xxx' => ['application/octet-stream', 'xxx'];
        yield 'jpg' => ['image/jpeg', 'jpg'];
        yield 'css' => ['text/css', 'css'];
    }
}
