<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block;

use PHPUnit\Framework\Attributes\Group;
use Mage_Adminhtml_Block_Cache as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class CacheTest extends OpenMageTest
{
    private static Subject $subject;

    protected function setUp(): void
    {
        self::$subject = new Subject();
    }

    #[Group('Block')]
    public function testGetFlushStorageUrl(): void
    {
        self::assertStringStartsWith('http', self::$subject->getFlushStorageUrl());
    }

    #[Group('Block')]
    public function testGetFlushSystemUrl(): void
    {
        self::assertStringStartsWith('http', self::$subject->getFlushSystemUrl());
    }
}
