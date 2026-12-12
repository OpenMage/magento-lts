<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Eav\Model\Attribute\Data;

use Generator;

trait ImageTrait
{
    /**
     * Uploaded name, detected image type (IMAGETYPE_*), allow-list, expected result of validateValue()
     *
     * @return Generator<string, array{string, IMAGETYPE_GIF|IMAGETYPE_JPEG|IMAGETYPE_PNG, null|string, list<string>|true}>
     */
    public static function provideUploadImageName(): Generator
    {
        $refused = ['"Photo" is not a valid file extension.'];

        yield 'html, no allow-list' => ['photo.html', IMAGETYPE_GIF, null, $refused];
        yield 'svg, no allow-list' => ['photo.svg', IMAGETYPE_GIF, null, $refused];
        yield 'shtml upper case, no allow-list' => ['photo.SHTML', IMAGETYPE_GIF, null, $refused];
        yield 'svg before another extension, no allow-list' => ['photo.svg.png', IMAGETYPE_PNG, null, $refused];
        yield 'protected extension, no allow-list' => ['photo.php', IMAGETYPE_GIF, null, ['File with an extension "php" is protected and cannot be uploaded']];
        yield 'png, no allow-list' => ['photo.png', IMAGETYPE_PNG, null, true];
        yield 'png, listed' => ['photo.png', IMAGETYPE_PNG, 'png, jpg', true];
        yield 'gif, not listed' => ['photo.gif', IMAGETYPE_GIF, 'png, jpg', $refused];
        // the allow-list applies to the detected type, which the image is stored with, in any letter case
        yield 'upper case jpg, listed' => ['IMG_0001.JPG', IMAGETYPE_JPEG, 'jpg, png', true];
        yield 'jpeg, jpg listed' => ['photo.jpeg', IMAGETYPE_JPEG, 'jpg, png', true];
        yield 'jpg, jpeg listed' => ['photo.jpg', IMAGETYPE_JPEG, 'jpeg', true];
        yield 'jpg, listed upper case' => ['photo.jpg', IMAGETYPE_JPEG, 'JPG, PNG', true];
        yield 'png named gif, png listed' => ['photo.gif', IMAGETYPE_PNG, 'png', true];
        yield 'gif named png, png listed' => ['photo.png', IMAGETYPE_GIF, 'png', $refused];
        yield 'png, jpeg listed' => ['photo.png', IMAGETYPE_PNG, 'jpeg', $refused];
    }

    public static function provideStoredImageName(): Generator
    {
        yield 'detected extension' => ['photo.gif', 'photo.gif'];
        yield 'other image extension' => ['photo.gif', 'photo.png'];
        yield 'upper case extension' => ['photo.gif', 'photo.GIF'];
        yield 'active-content extension' => ['photo.gif', 'photo.html'];
        yield 'several extensions' => ['photo.svg.gif', 'photo.svg.x'];
        yield 'no extension' => ['photo.gif', 'photo'];
    }
}
