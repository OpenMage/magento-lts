<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\ConfigurableSwatches\Block\Catalog\Media\Js;

use PHPUnit\Framework\Attributes\Group;
use Mage_ConfigurableSwatches_Block_Catalog_Media_Js_Product as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionMethod;

/**
 * The image fallback is keyed by attribute option labels and written into a script block, where themes based on
 * older templates still wrap it in a single-quoted string for JSON.parse()
 */
final class ImageFallbackStringTest extends OpenMageTest
{
    #[Group('Block')]
    public function testOptionLabelsCannotEndTheScriptOrAString(): void
    {
        $label = "men's \"slim\" & <tall> \\ </script>";
        $fallback = [
            'option_labels' => [$label => ['configurable_product' => ['small_image' => null], 'products' => ['12']]],
            'small_image' => ['12' => 'https://example.com/media/a.jpg'],
            'image' => [],
        ];

        $json = (new ReflectionMethod(Subject::class, '_getJsImageFallbackString'))
            ->invoke(new Subject(), $fallback);

        self::assertIsString($json);
        foreach (["'", '<', '>', '&'] as $character) {
            self::assertStringNotContainsString($character, $json);
        }

        self::assertSame($fallback, json_decode($json, true, 512, JSON_THROW_ON_ERROR));
    }

    /**
     * js.phtml passes the fallback to JSON.parse() as a string literal, so every label stays an own key of the
     * parsed object, "__proto__" included (an object literal would set the prototype instead)
     */
    #[Group('Block')]
    public function testStringLiteralForJsonParseKeepsEveryLabel(): void
    {
        $fallback = [
            'option_labels' => [
                '__proto__' => ['configurable_product' => ['small_image' => null], 'products' => ['12']],
                "men's \"slim\" & <tall> \\ </script>" => ['configurable_product' => ['small_image' => null], 'products' => ['13']],
            ],
            'small_image' => ['12' => 'https://example.com/media/a.jpg'],
            'image' => [],
        ];

        $subject = new Subject();
        $json = (new ReflectionMethod(Subject::class, '_getJsImageFallbackString'))->invoke($subject, $fallback);
        self::assertIsString($json);

        $literal = $subject->getImageFallbackStringLiteral($json);

        self::assertMatchesRegularExpression('/^"[^"\'<>&]*"$/D', $literal);
        $decoded = json_decode($literal, true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($json, $decoded);
        self::assertSame($fallback, json_decode($decoded, true, 512, JSON_THROW_ON_ERROR));
    }
}
