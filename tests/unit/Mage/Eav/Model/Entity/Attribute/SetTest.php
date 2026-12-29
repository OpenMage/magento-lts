<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Eav\Model\Entity\Attribute;

use Mage;
use Mage_Eav_Exception;
use Mage_Eav_Model_Entity_Attribute_Set as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Eav\Model\Entity\Attribute\SetTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

final class SetTest extends OpenMageTest
{
    use SetTrait;

    public static function provideNewSetNames(): iterable
    {
        yield 'plain' => ['Shoes', 'Shoes'];
        yield 'surrounding spaces' => ['  Shoes  ', 'Shoes'];
        yield 'ampersand' => ['Shoes & Boots', 'Shoes & Boots'];
        yield 'image with handler' => ['<img src=x onerror=alert(document.domain)>Shoes', 'Shoes'];
        yield 'script' => ['Shoes<script>alert(1)</script>', 'Shoesalert(1)'];
    }

    /**
     * @group Model
     */
    #[DataProvider('provideNewSetNames')]
    public function testNewSetNameIsStrippedOfTags(string $name, string $expected): void
    {
        $subject = Mage::getModel('eav/entity_attribute_set');
        $subject->setAttributeSetName($name);

        $this->prepareAttributeSetName($subject);

        self::assertSame($expected, $subject->getAttributeSetName());
    }

    /**
     * @group Model
     */
    public function testChangedSetNameIsStrippedOfTags(): void
    {
        $subject = Mage::getModel('eav/entity_attribute_set');
        $subject->setId(9)->setAttributeSetName('Shoes')->setOrigData();
        $subject->setAttributeSetName('<b onmouseover=alert(1)>Boots</b>');

        $this->prepareAttributeSetName($subject);

        self::assertSame('Boots', $subject->getAttributeSetName());
    }

    /**
     * Names stored before the upgrade are kept until they are changed.
     *
     * @group Model
     */
    public function testUnchangedSetNameIsKept(): void
    {
        $subject = Mage::getModel('eav/entity_attribute_set');
        $subject->setId(9)->setAttributeSetName('<b>Shoes</b>')->setOrigData();

        $this->prepareAttributeSetName($subject);

        self::assertSame('<b>Shoes</b>', $subject->getAttributeSetName());
    }

    public static function provideInvalidSetNames(): iterable
    {
        yield 'only tags' => ['<img src=x onerror=alert(1)>', 'The attribute set name cannot be empty.'];
        yield 'empty' => ['', 'The attribute set name cannot be empty.'];
        yield 'missing' => [null, 'The attribute set name cannot be empty.'];
        yield 'array from the API' => [['Shoes'], 'The attribute set name is not valid.'];
    }

    /**
     * @group Model
     */
    #[DataProvider('provideInvalidSetNames')]
    public function testInvalidSetNameIsRefused(mixed $name, string $message): void
    {
        $subject = Mage::getModel('eav/entity_attribute_set');
        $subject->setData('attribute_set_name', $name);

        $this->expectException(Mage_Eav_Exception::class);
        $this->expectExceptionMessage($message);

        $this->prepareAttributeSetName($subject);
    }

    private function prepareAttributeSetName(Subject $subject): void
    {
        (new ReflectionMethod(Subject::class, '_prepareAttributeSetName'))->invoke($subject);
    }
}
