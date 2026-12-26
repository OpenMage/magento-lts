<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Admin\Model\Resource;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Admin_Model_Resource_Block as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * GHSA-86q2-h4f7-v62q: the block allow-list deny check compares the class a block type resolves to
 */
final class BlockDisallowedTypeTest extends OpenMageTest
{
    #[Group('Model')]
    #[DataProvider('provideIsBlockTypeDisallowed')]
    public function testIsBlockTypeDisallowed(bool $expected, string $type): void
    {
        /** @var Subject $subject */
        $subject = Mage::getResourceModel('admin/block');
        self::assertSame($expected, $subject->isBlockTypeDisallowed($type));
    }

    public static function provideIsBlockTypeDisallowed(): Generator
    {
        yield 'core template' => [false, 'core/template'];
        yield 'new products list' => [false, 'catalog/product_new'];
        yield 'cms block' => [false, 'cms/block'];
        yield 'unknown module' => [false, 'test/block'];

        yield 'denied name' => [true, 'install/end'];
        yield 'denied name, extra segment' => [true, 'install/end/x'];
        yield 'denied name, trailing slash' => [true, 'install/end/'];
        yield 'denied name, class part case' => [true, 'install/End'];
        yield 'denied name, group part case' => [true, 'Install/end'];
        yield 'denied name, upper case' => [true, 'INSTALL/END'];
        yield 'allowed name, extra segment' => [true, 'core/template/x'];
        yield 'class name' => [true, 'Mage_Install_Block_End'];
        yield 'empty' => [true, ''];

        yield 'layout deny list: rss order' => [true, 'rss/order_new'];
        yield 'layout deny list: rss order, case' => [true, 'RSS/Order_New'];
        yield 'layout deny list: zend template' => [true, 'core/template_zend'];
        yield 'admin block' => [true, 'adminhtml/dashboard'];
        yield 'admin block, other module' => [true, 'adminhtml/permissions_block_grid'];
    }
}
