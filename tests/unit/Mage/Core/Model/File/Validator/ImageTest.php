<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\File\Validator;

use Mage;
use Mage_Core_Model_File_Validator_Image as Subject;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\File\Validator\ImageTrait;

final class ImageTest extends OpenMageTest
{
    use ImageTrait;

    private static Subject $subject;

    private bool $originalDeveloperMode;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('core/file_validator_image');
    }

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
     * @param callable-string $outputFunction
     * @dataProvider provideValidateImageTypes
     * @group Model
     */
    public function testValidateReprocessesImage(int $imageType, string $outputFunction): void
    {
        $filePath = (string) tempnam(sys_get_temp_dir(), 'validator-image-');

        try {
            $outputFunction(imagecreatetruecolor(16, 8), $filePath);

            self::$subject->validate($filePath);

            $size = getimagesize($filePath);
            self::assertIsArray($size);
            self::assertSame(16, $size[0]);
            self::assertSame(8, $size[1]);
            self::assertSame($imageType, $size[2]);
        } finally {
            unlink($filePath);
        }
    }
}
