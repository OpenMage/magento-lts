<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Varien\Image\Adapter;

use Mage;
use OpenMage\Tests\Unit\OpenMageTest;
use Varien_Image_Adapter_Abstract;
use Varien_Image_Adapter_Gd2 as Subject;

final class Gd2WatermarkTest extends OpenMageTest
{
    private bool $originalDeveloperMode;

    protected function setUp(): void
    {
        parent::setUp();
        $this->originalDeveloperMode = Mage::getIsDeveloperMode();
        Mage::setIsDeveloperMode(true);
    }

    protected function tearDown(): void
    {
        Mage::setIsDeveloperMode($this->originalDeveloperMode);
        parent::tearDown();
    }

    /**
     * @group Varien_Image
     */
    public function testWatermarkIsMergedIntoImage(): void
    {
        $imageFile = (string) tempnam(sys_get_temp_dir(), 'gd2-image-');
        $watermarkFile = (string) tempnam(sys_get_temp_dir(), 'gd2-watermark-');
        $target = (string) tempnam(sys_get_temp_dir(), 'gd2-target-');

        try {
            $image = imagecreatetruecolor(20, 20);
            imagefill($image, 0, 0, (int) imagecolorallocate($image, 255, 255, 255));
            imagepng($image, $imageFile);
            imagepng(imagecreatetruecolor(4, 4), $watermarkFile);

            $subject = new Subject();
            $subject->open($imageFile);
            $subject->setWatermarkPosition(Varien_Image_Adapter_Abstract::POSITION_TOP_LEFT);
            $subject->setWatermarkImageOpacity(100);
            $subject->watermark($watermarkFile);
            $subject->save(dirname($target), basename($target));

            $result = imagecreatefrompng($target);
            self::assertNotFalse($result);
            self::assertSame(0x000000, imagecolorat($result, 1, 1));
            self::assertSame(0xFFFFFF, imagecolorat($result, 15, 15));
        } finally {
            unlink($imageFile);
            unlink($watermarkFile);
            unlink($target);
        }
    }
}
