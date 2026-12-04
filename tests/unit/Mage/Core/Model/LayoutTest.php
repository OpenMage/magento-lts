<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model;

use Override;
use Error;
use Mage;
use Mage_Core_Block_Abstract;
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
    public function testCreateBlock(bool|string $expectedResult, bool $willReturnBlock, string $type, ?string $name, array $attributes): void
    {
        $result = self::$subject->createBlock($type, $name, $attributes);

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
