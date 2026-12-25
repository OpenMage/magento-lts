<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Media\Model\File;

use Generator;
use Mage_Media_Model_Image;

trait ImageTrait
{
    /**
     * @return Generator<string, array<null|Mage_Media_Model_Image>, void, void>
     */
    public static function provideLoad(): Generator
    {
        yield 'tmp' => [self::getImageModel(), null, null];
    }

    /**
     * @return Generator<string, array<Mage_Media_Model_Image>, void, void>
     */
    public static function provideSave(): Generator
    {
        yield 'tmp' => [self::getImageModel()];
    }

    /**
     * @return Generator<string, array<Mage_Media_Model_Image>, void, void>
     */
    public static function provideDelete(): Generator
    {
        yield 'tmp' => [self::getImageModel()];
    }

    /**
     * @return Generator<string, array<Mage_Media_Model_Image>, void, void>
     */
    public static function provideGetImage(): Generator
    {
        $img = self::getImageModel();
        yield 'exception' => ['The image does not exist or is invalid.', $img];
    }

    /**
     * @return Generator<string, array<Mage_Media_Model_Image>, void, void>
     */
    public static function provideTmpGetImage(): Generator
    {
        yield 'tmp' => [self::getImageModel()];
    }

    /**
     * @return Generator<string, array<Mage_Media_Model_Image>, void, void>
     */
    public static function provideResize(): Generator
    {
        yield 'tmp' => [self::getImageModel()];
    }

    /**
     * @return Generator<string, array<Mage_Media_Model_Image>, void, void>
     */
    public static function provideWatermark(): Generator
    {
        yield 'tmp' => [self::getImageModel()];
    }

    /**
     * @return Generator<string, array<Mage_Media_Model_Image|string>, void, void>
     */
    public static function provideSaveAs(): Generator
    {
        yield 'tmp' => [self::getImageModel(), 'jpg'];
    }

    /**
     * @return Generator<string, array<Mage_Media_Model_Image>, void, void>
     */
    public static function provideGetDimensions(): Generator
    {
        yield 'tmp' => [self::getImageModel()];
    }

    /**
     * @return Generator<string, array<null>, void, void>
     */
    public static function provideDestroyResource(): Generator
    {
        yield 'null' => [null, null];
    }

    /**
     * @return Generator<string, list{bool, Mage_Media_Model_Image}, void, void>
     */
    public static function provideHasSpecialImage(): Generator
    {
        yield 'empty model' => [false, self::getImageModel()];
    }

    public static function getImageModel(): Mage_Media_Model_Image
    {
        return new Mage_Media_Model_Image();
    }
}
