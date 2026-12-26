<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Cms\Block;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Mage_Cms_Block_Page as Subject;
use Mage_Cms_Model_Page;
use Mage_Core_Model_Store_Exception;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Base\NumericStringTrait;

final class PageTest extends OpenMageTest
{
    use NumericStringTrait;

    /**
     * @throws Mage_Core_Model_Store_Exception
     */
    #[Group('Block')]
    #[DataProvider('provideNumericString')]
    public function testGetPage(string $pageId): void
    {
        $mock = $this->createPartialMock(Subject::class, []);
        $mock->setData('page_id', $pageId);

        self::assertInstanceOf(Subject::class, $mock);
        self::assertInstanceOf(Mage_Cms_Model_Page::class, $mock->getPage());
    }
}
