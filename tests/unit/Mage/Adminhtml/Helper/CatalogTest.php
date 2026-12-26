<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Helper;

use PHPUnit\Framework\Attributes\Group;
use Override;
use Mage;
use Mage_Adminhtml_Helper_Catalog as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class CatalogTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::helper('adminhtml/catalog');
    }

    #[Group('Helper')]
    public function testSetAttributeTabBlock(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setAttributeTabBlock(''));
    }

    #[Group('Helper')]
    public function testSetCategoryAttributeTabBlock(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->setCategoryAttributeTabBlock(''));
    }

    #[Group('Helper')]
    public function testGetSitemapValidPaths(): void
    {
        $assert = [
            'available' => [
                'any_path'  => '/*/*.xml',
            ],
            'protected' => [
                'app'       => '/app/*/*',
                'dev'       => '/dev/*/*',
                'errors'    => '/errors/*/*',
                'js'        => '/js/*/*',
                'lib'       => '/lib/*/*',
                'shell'     => '/shell/*/*',
                'skin'      => '/skin/*/*',
            ],
        ];
        self::assertSame($assert, self::$subject->getSitemapValidPaths());
    }
}
