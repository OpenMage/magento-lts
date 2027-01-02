<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\ConfigurableSwatches\Model\Option;

use Iterator;
use Mage;
use Mage_Core_Exception;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

#[Group('Mage_ConfigurableSwatches')]
final class SvgTest extends OpenMageTest
{
    private const ROOT = '<svg xmlns="http://www.w3.org/2000/svg"';

    public function testRebuildsStaticArtwork(): void
    {
        $drawing = self::ROOT . ' viewBox="0 0 16 16"><g fill="#a02"><path d="M0 0h8v8z"/></g></svg>';
        $input = '<?xml version="1.0"?>' . str_replace('<g ', '<!-- editor note --><g ', $drawing);
        self::assertSame($drawing, Mage::getModel('configurableswatches/option_svg')->sanitize($input));
    }

    /**
     * @return Iterator<string, array{string}>
     */
    public static function provideUnsupportedSvg(): Iterator
    {
        yield 'empty upload' => [''];
        yield 'incomplete document' => [self::ROOT . '>'];
        yield 'wrong namespace' => ['<svg xmlns="urn:other"/>'];
        yield 'document type' => ['<!DOCTYPE svg>' . self::ROOT . '/>'];
        yield 'script' => [self::ROOT . '><script/></svg>'];
        yield 'event attribute' => [self::ROOT . ' onload="test()"/>'];
        yield 'external reference' => [self::ROOT . '><image href="https://example.org/tile.png"/></svg>'];
        yield 'paint reference' => [self::ROOT . '><path fill="url(#gradient)"/></svg>'];
        yield 'style' => [self::ROOT . '><circle style="fill:red"/></svg>'];
        yield 'large dimension' => [self::ROOT . ' width="2049px"/>'];
        yield 'nested drawing' => [self::ROOT . '><svg/></svg>'];
        yield 'deep tree' => [self::ROOT . '>' . str_repeat('<g>', 33) . str_repeat('</g>', 33) . '</svg>'];
        yield 'many elements' => [self::ROOT . '>' . str_repeat('<rect/>', 1024) . '</svg>'];
    }

    #[DataProvider('provideUnsupportedSvg')]
    public function testRejectsUnsupportedSvg(string $input): void
    {
        $this->expectException(Mage_Core_Exception::class);
        Mage::getModel('configurableswatches/option_svg')->sanitize($input);
    }
}
