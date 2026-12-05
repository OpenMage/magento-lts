<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Media\Model\File;

use Mage;
use Mage_Media_Model_File_Image as Subject;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Media\Model\File\ImageTrait;

final class ImageTest extends OpenMageTest
{
    use ImageTrait;

    private static Subject $subject;

    private bool $originalDeveloperMode;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getResourceSingleton('media/image');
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
     * @group Model
     */
    public function testDestroyResource(): void
    {
        $image = imagecreatetruecolor(4, 4);

        self::assertSame(self::$subject, self::$subject->destroyResource($image));
    }
}
