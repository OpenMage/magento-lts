<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model;

use ArrayObject;
use Override;
use Error;
use Mage;
use Mage_Core_Block_Abstract;
use Mage_Core_Block_Text;
use Mage_Core_Helper_Abstract;
use Mage_Core_Model_Layout as Subject;
use Mage_Core_Model_Layout_Element;
use Mage_Core_Model_Layout_Validator;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\LayoutTrait;
use OpenMage\Tests\Unit\Traits\PhpStormMetaData\BlocksTrait;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionMethod;

final class LayoutTest extends OpenMageTest
{
    use BlocksTrait;

    use LayoutTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('core/layout');
    }

    /**
     * @dataProvider provideCreateBlock
     * @group Model
     *
     * @param bool|class-string $expectedResult
     */
    public function testCreateBlock(bool|string $expectedResult, bool $willReturnBlock, string $type): void
    {
        $result = self::$subject->createBlock($type);

        if ($willReturnBlock && is_string($expectedResult)) {
            self::assertInstanceOf($expectedResult, $result);
        } else {
            self::assertFalse($result);
        }
    }

    /**
     * @covers Mage_Core_Model_Layout::getBlockSingleton()
     * @dataProvider provideGetBlockSingleton
     * @group Model
     *
     * @param class-string $expectedResult
     */
    public function testGetBlockSingleton(string $expectedResult, bool $isAbstractBlock, string $type): void
    {
        $result = self::$subject->getBlockSingleton($type);

        self::assertInstanceOf($expectedResult, $result);

        if ($isAbstractBlock) {
            self::assertInstanceOf(Mage_Core_Block_Abstract::class, $result);
        } else {
            self::assertNotInstanceOf(Mage_Core_Block_Abstract::class, $result);
        }
    }

    /**
     * @covers Mage_Core_Model_Layout::getBlockSingleton()
     * @group Model
     */
    public function testGetBlockSingletonError(): void
    {
        $this->expectException(Error::class);
        $this->expectExceptionMessage('Class "Mage_Invalid_Block_Type" not found');

        self::$subject->getBlockSingleton('invalid/type');
    }

    /**
     * @covers Mage_Core_Model_Layout::_getBlockInstance()
     * @group Model
     */
    public function testCreateBlockByClassName(): void
    {
        self::assertInstanceOf(Mage_Core_Block_Text::class, self::$subject->createBlock(Mage_Core_Block_Text::class));
    }

    /**
     * @covers Mage_Core_Model_Layout::_getBlockInstance()
     * @group Model
     */
    public function testCreateBlockWithMissingClassReturnsFalse(): void
    {
        self::assertFalse(self::$subject->createBlock('OpenMageLayoutTest_Missing_Block'));
        self::assertFalse(self::$subject->createBlock('invalid/type'));
    }

    /**
     * A block class outside the include path (e.g. loaded by Composer) can be created as well
     *
     * @covers Mage_Core_Model_Layout::_getBlockInstance()
     * @group Model
     */
    public function testCreateBlockLoadedByAnotherAutoloader(): void
    {
        $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('openmage_layout_', true) . '.php';
        file_put_contents($file, "<?php\n\nclass OpenMageLayoutTest_Autoloaded_Block extends Mage_Core_Block_Text\n{\n}\n");

        $autoloader = static function (string $class) use ($file): void {
            if ($class === 'OpenMageLayoutTest_Autoloaded_Block') {
                require_once $file;
            }
        };
        spl_autoload_register($autoloader);

        try {
            $block = self::$subject->createBlock('OpenMageLayoutTest_Autoloaded_Block');
        } finally {
            spl_autoload_unregister($autoloader);
            unlink($file);
        }

        self::assertInstanceOf(Mage_Core_Block_Text::class, $block);
        self::assertTrue(class_exists('OpenMageLayoutTest_Autoloaded_Block', false));
    }

    /**
     * A class that is not a block is rejected before it is constructed
     *
     * @covers Mage_Core_Model_Layout::_getBlockInstance()
     * @group Model
     */
    public function testCreateBlockDoesNotConstructOtherClasses(): void
    {
        $file = sys_get_temp_dir() . DIRECTORY_SEPARATOR . uniqid('openmage_layout_', true) . '.php';
        file_put_contents($file, "<?php\n\nclass OpenMageLayoutTest_Not_A_Block\n{\n    public function __construct(array \$attributes)\n    {\n        \$attributes['probe']['constructed'] = true;\n    }\n}\n");

        $autoloader = static function (string $class) use ($file): void {
            if ($class === 'OpenMageLayoutTest_Not_A_Block') {
                require_once $file;
            }
        };
        spl_autoload_register($autoloader);
        $probe = new ArrayObject();

        try {
            $block = self::$subject->createBlock('OpenMageLayoutTest_Not_A_Block', '', ['probe' => $probe]);
        } finally {
            spl_autoload_unregister($autoloader);
            unlink($file);
        }

        self::assertFalse($block);
        self::assertTrue(class_exists('OpenMageLayoutTest_Not_A_Block', false));
        self::assertArrayNotHasKey('constructed', $probe);
    }

    /**
     * Regression test for https://github.com/OpenMage/magento-lts/pull/5670
     *
     * On PHP 8+, call_user_func_array() treats a string-keyed array as named arguments.
     * The helper argument array built from the layout XML child node names (e.g. "value", "len")
     * does not match the helper method's parameter names (e.g. "$string", "$length"), so passing
     * it directly used to throw "Unknown named parameter". Wrapping it in array_values() restores
     * the pre-PHP8 positional-argument behavior.
     *
     * @covers Mage_Core_Model_Layout::_generateAction()
     * @group Model
     */
    public function testGenerateActionWithHelperCallbackArgument(): void
    {
        $block = self::$subject->createBlock('core/text', 'generateActionHelperCallbackTestBlock');
        self::assertInstanceOf(Mage_Core_Block_Text::class, $block);

        $xml = <<<'XML'
            <action method="setText" block="generateActionHelperCallbackTestBlock">
                <text helper="core/string/truncate">
                    <value>Hello World Long String</value>
                    <len>10</len>
                </text>
            </action>
            XML;

        $node = new Mage_Core_Model_Layout_Element($xml);

        (new ReflectionMethod(Subject::class, '_generateAction'))->invoke(self::$subject, $node, $node);

        self::assertSame('Hello W...', $block->getText());
    }

    /**
     * Only a string that the whole "translate" path leads to is translated, and the custom layout update
     * validator checks every value the generator passes after translation
     *
     * @covers Mage_Core_Model_Layout::_translateLayoutNode()
     * @covers Mage_Core_Model_Layout_Validator::_getValueCandidates()
     * @dataProvider provideGenerateActionTranslate
     * @group Model
     * @param array<mixed> $expectedArgs
     */
    public function testGenerateActionTranslate(string $translate, string $arguments, array $expectedArgs): void
    {
        $helper = new class extends Mage_Core_Helper_Abstract {
            #[Override]
            public function __()
            {
                return 'T:' . func_get_arg(0);
            }
        };

        $block = new class extends Mage_Core_Block_Abstract {
            /** @var array<mixed> */
            public array $captured = [];

            public function capture(mixed ...$args): void
            {
                $this->captured = $args;
            }
        };

        $layout = Mage::getModel('core/layout');
        $layout->setBlock('translateTestBlock', $block);

        $node = new Mage_Core_Model_Layout_Element(sprintf(
            '<action method="capture" block="translateTestBlock" translate="%s" module="openmagetest">%s</action>',
            $translate,
            $arguments,
        ));

        Mage::register('_helper/openmagetest', $helper);
        try {
            (new ReflectionMethod(Subject::class, '_generateAction'))->invoke($layout, $node, $node);
            $candidates = (new ReflectionMethod(Mage_Core_Model_Layout_Validator::class, '_getValueCandidates'))
                ->invoke(Mage::getModel('core/layout_validator'), $node);
        } finally {
            Mage::unregister('_helper/openmagetest');
        }

        self::assertSame($expectedArgs, $block->captured);

        self::assertIsArray($candidates);
        array_walk_recursive($block->captured, static function (mixed $value) use ($candidates): void {
            self::assertContains($value, $candidates);
        });
    }
}
