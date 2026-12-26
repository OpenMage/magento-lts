<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Page\Block\Html;

use Mage;
use Mage_Core_Model_Layout_Element;
use Mage_Page_Block_Html_Head as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use Override;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

final class HeadTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = new Subject();
    }

    /**
     * @group Block
     */
    public function testAddCss(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->addCss('test'));
    }

    /**
     * @group Block
     */
    public function testAddJs(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->addJs('test'));
    }

    /**
     * @group Block
     */
    #[IgnoreDeprecations]
    public function testAddCssIe(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->addCssIe('test'));
    }

    /**
     * @group Block
     */
    #[IgnoreDeprecations]
    public function testAddJsIe(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->addJsIe('test'));
    }

    /**
     * @group Block
     */
    public function testAddLinkRel(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->addLinkRel('test', 'ref'));
    }

    /**
     * @group Block
     */
    public function testEmptyLayoutConditionRendersItem(): void
    {
        $head = new Subject();
        $head->addItem(
            'js',
            'empty-condition.js',
            new Mage_Core_Model_Layout_Element('<params/>'),
            new Mage_Core_Model_Layout_Element('<if/>'),
            new Mage_Core_Model_Layout_Element('<cond/>'),
        );

        self::assertStringContainsString('empty-condition.js', $head->getCssJsHtml());
    }

    /**
     * @group Block
     */
    public function testUnmergedAssetsKeepLayoutOrderAcrossParams(): void
    {
        $store = Mage::app()->getStore();
        $originalCssMerge = $store->getConfig('dev/css/merge_css_files');
        $originalJsMerge = $store->getConfig('dev/js/merge_files');
        $store->setConfig('dev/css/merge_css_files', '0');
        $store->setConfig('dev/js/merge_files', '0');

        try {
            $head = new Subject();
            $head->addCss('a.css');
            $head->addCss('b.css', 'media="print"');
            $head->addCss('c.css');
            $head->addCss('first.css', 'media="print"', '*', true);
            $head->addJs('a.js');
            $head->addJs('b.js', 'defer');
            $head->addJs('c.js');
            $head->addJs('first.js', 'defer', '*', true);

            preg_match_all('/(?:first|a|b|c)\.(?:css|js)/', $head->getCssJsHtml(), $matches);
            self::assertSame(
                ['first.css', 'a.css', 'b.css', 'c.css', 'first.js', 'a.js', 'b.js', 'c.js'],
                $matches[0],
            );
        } finally {
            $store->setConfig('dev/css/merge_css_files', $originalCssMerge);
            $store->setConfig('dev/js/merge_files', $originalJsMerge);
        }
    }

    /**
     * @group Block
     */
    public function testUnmergedAssetsKeepNamedReferenceOrderAcrossParams(): void
    {
        $store = Mage::app()->getStore();
        $originalCssMerge = $store->getConfig('dev/css/merge_css_files');
        $store->setConfig('dev/css/merge_css_files', '0');

        try {
            $head = new Subject();
            $head->addCss('a.css');
            $head->addCss('b.css', 'media="print"');
            $head->addCss('c.css');
            $head->addCss('x.css', 'media="all"', 'b.css', false);

            preg_match_all('/[abcx]\.css/', $head->getCssJsHtml(), $matches);
            self::assertSame(['a.css', 'b.css', 'x.css', 'c.css'], $matches[0]);
        } finally {
            $store->setConfig('dev/css/merge_css_files', $originalCssMerge);
        }
    }

    /**
     * @group Block
     */
    public function testUnmergedAssetsKeepTypePriority(): void
    {
        $store = Mage::app()->getStore();
        $originalCssMerge = $store->getConfig('dev/css/merge_css_files');
        $originalJsMerge = $store->getConfig('dev/js/merge_files');
        $store->setConfig('dev/css/merge_css_files', '0');
        $store->setConfig('dev/js/merge_files', '0');

        try {
            $head = new Subject();
            $head->addCss('skin-first.css');
            $head->addItem('js_css', 'static-css.css');
            $head->addItem('skin_js', 'skin-first.js');
            $head->addJs('static-js.js');

            preg_match_all('/(?:skin-first|static-css|static-js)\.(?:css|js)/', $head->getCssJsHtml(), $matches);
            self::assertSame(['static-css.css', 'skin-first.css', 'static-js.js', 'skin-first.js'], $matches[0]);
        } finally {
            $store->setConfig('dev/css/merge_css_files', $originalCssMerge);
            $store->setConfig('dev/js/merge_files', $originalJsMerge);
        }
    }
}
