<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Cms\Model;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use Mage;
use Mage_Cms_Model_Page as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class PageTest extends OpenMageTest
{
    public const SKIP_WITH_LOCAL_DATA = 'Constant DATA_MAY_CHANGED is defined.';

    private static Subject $subject;

    protected function setUp(): void
    {
        self::$subject = Mage::getModel('cms/page');
    }

    #[Group('Model')]
    public function testLoad(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->load(null));
        self::assertInstanceOf(Subject::class, self::$subject->load(2));
    }

    #[Group('Model')]
    public function testCheckIdentifier(): void
    {
        self::assertIsString(self::$subject->checkIdentifier('home', 1));
    }

    #[Group('Model')]
    public function testGetCmsPageTitleByIdentifier(): void
    {
        if (defined('DATA_MAY_CHANGED')) {
            self::markTestSkipped(self::SKIP_WITH_LOCAL_DATA);
        }

        self::assertSame('Home page', self::$subject->getCmsPageTitleByIdentifier('home'));
    }

    #[Group('Model')]
    public function testGetCmsPageTitleById(): void
    {
        if (defined('DATA_MAY_CHANGED')) {
            self::markTestSkipped(self::SKIP_WITH_LOCAL_DATA);
        }

        self::assertSame('Home page', self::$subject->getCmsPageTitleById(2));
    }

    #[Group('Model')]
    public function testGetCmsPageIdentifierById(): void
    {
        self::assertSame('home', self::$subject->getCmsPageIdentifierById(2));
    }

    #[Group('Model')]
    public function testGetAvailableStatuses(): void
    {
        self::assertIsArray(self::$subject->getAvailableStatuses());
    }

    #[Group('Model')]
    #[DoesNotPerformAssertions]
    public function testGetUsedInStoreConfigCollection(): void
    {
        self::$subject->getUsedInStoreConfigCollection();
    }

    #[Group('Model')]
    public function testIsUsedInStoreConfig(): void
    {
        self::assertFalse(self::$subject->isUsedInStoreConfig());
    }
}
