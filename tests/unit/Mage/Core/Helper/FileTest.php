<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Helper;

use Mage;
use Mage_Core_Helper_File as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Helper\FileTrait;
use PHPUnit\Framework\Attributes\DataProvider;

final class FileTest extends OpenMageTest
{
    use FileTrait;

    /**
     * @covers Mage_Core_Helper_File::hasActiveContentExtension()
     * @group Helper
     */
    #[DataProvider('provideHasActiveContentExtension')]
    public function testHasActiveContentExtension(bool $expected, string $fileName): void
    {
        $subject = Mage::helper('core/file');
        self::assertInstanceOf(Subject::class, $subject);
        self::assertSame($expected, $subject->hasActiveContentExtension($fileName));
    }
}
