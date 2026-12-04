<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model;

use Generator;
use Mage_Adminhtml_Block_Api_Buttons;
use Mage_Adminhtml_Block_Catalog_Category_Helper_Pricestep;
use Mage_Cms_Block_Block;

trait LayoutTrait
{
    /**
     * @return Generator<string, list{class-string|false, bool, string}, void, void>
     */
    public static function provideCreateBlock(): Generator
    {
        yield 'instance of Mage_Core_Block_Abstract' => [
            Mage_Cms_Block_Block::class,
            true,
            'cms/block',
        ];
        yield 'not instance of Mage_Core_Block_Abstract' => [
            false,
            false,
            'rule/conditions',
        ];
    }


    /**
     * @return Generator<class-string, list{class-string, bool, string}, void, void>
     */
    public static function provideGetBlockSingleton(): Generator
    {
        $notInstanceOfMageCoreBlockAbstract = static::getBlockClassesNotInstanceOfMageCoreBlockAbstract();

        $ignoredClasses = array_merge(
            static::getAbstractBlockClasses(),
            static::getBlockClassesToMock(),
            static::getBlockClassesWithErrors(),
            static::getBlockClassesWithSessions(),
        );

        #$allBlocks = static::getAllBlockClasses();
        $allBlocks = [
            'adminhtml/api_buttons' => Mage_Adminhtml_Block_Api_Buttons::class,
            'adminhtml/catalog_category_helper_pricestep' => Mage_Adminhtml_Block_Catalog_Category_Helper_Pricestep::class,
        ];

        foreach ($allBlocks as $alias => $className) {
            if (!in_array($className, $ignoredClasses, true)) {
                yield $className => [
                    $className,
                    !in_array($className, $notInstanceOfMageCoreBlockAbstract, true),
                    $alias,
                ];
            }
        }
    }

    /**
     * @return Generator<string, array{string, string, array<mixed>}>
     */
    public static function provideGenerateActionTranslate(): Generator
    {
        yield 'argument' => [
            'title',
            '<title>a</title><block>b</block>',
            ['T:a', 'b'],
        ];
        yield 'several arguments' => [
            'title block',
            '<title>a</title><block>b</block>',
            ['T:a', 'T:b'],
        ];
        yield 'nested argument' => [
            'info.title',
            '<info><title>a</title><block>b</block></info>',
            [['title' => 'T:a', 'block' => 'b']],
        ];
        yield 'path that goes on below an argument' => [
            'block.x',
            '<title>a</title><block>b</block>',
            ['a', 'b'],
        ];
        yield 'path that goes on below a nested argument' => [
            'info.title.x',
            '<info><title>a</title><block>b</block></info>',
            [['title' => 'a', 'block' => 'b']],
        ];
        yield 'path that ends at an array' => [
            'info',
            '<info><title>a</title><block>b</block></info>',
            [['title' => 'a', 'block' => 'b']],
        ];
        yield 'missing argument' => [
            'missing other.path',
            '<title>a</title>',
            ['a'],
        ];
        yield 'attribute value of a nested argument' => [
            'd.x.@.a',
            '<d><x a="v">y</x></d>',
            [['x' => ['@' => ['a' => 'T:v'], 0 => 'y']]],
        ];
        yield 'repeated argument' => [
            'v.1',
            '<v>a</v><v>b</v>',
            [['a', 'T:b']],
        ];
        yield 'repeated path' => [
            'title block title',
            '<title>a</title><block>b</block>',
            ['T:a', 'T:b'],
        ];
        yield 'repeated nested path' => [
            'info.title info.title',
            '<info><title>a</title><block>b</block></info>',
            [['title' => 'T:a', 'block' => 'b']],
        ];
    }
}
