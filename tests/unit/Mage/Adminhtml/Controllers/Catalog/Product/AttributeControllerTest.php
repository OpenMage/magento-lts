<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Controllers\Catalog\Product;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Iterator;
use Mage;
use Mage_Adminhtml_Catalog_Product_AttributeController as Subject;
use Mage_Adminhtml_Model_Session;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Model_Config;
use Mage_Eav_Model_Entity_Attribute_Group;
use Mage_Eav_Model_Entity_Attribute_Set;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionProperty;

/**
 * The product attribute editor saves the product attribute its URL names, or a new one, and the posted form
 * chooses neither the attribute id, entity type and user-defined flag nor the storage and model classes
 */
final class AttributeControllerTest extends OpenMageTest
{
    private const PRODUCT_TYPE = 4;

    private const CUSTOMER_TYPE = 1;

    private const PRODUCT_ATTRIBUTE_ID = 135;

    private const CUSTOMER_ATTRIBUTE_ID = 12;

    /**
     * Where Mage::getModel('catalog/resource_eav_attribute') looks up its class name
     */
    private const MODEL_CLASS_CACHE = ['global/models', 'catalog', 'resource_eav_attribute'];

    /**
     * Keys the form does not post, with values the attribute must not end up with
     */
    private const PROTECTED_INPUT = [
        'attribute_id' => '12',
        'attribute_model' => 'core/session',
        'backend_model' => 'core/session',
        'backend_table' => 'customer_entity_varchar',
        'backend_type' => 'static',
        'entity_type_id' => '1',
        'frontend_input_renderer' => 'core/text',
        'frontend_model' => 'core/session',
        'is_user_defined' => '0',
        'source_model' => 'core/session',
        'swatch_mode' => 'image',
        'attribute_set_id' => '1',
        'attribute_group_id' => '1',
        'entity_attribute_id' => '1',
    ];

    private ?string $previousModelClass = null;

    protected function setUp(): void
    {
        parent::setUp();
        $_POST = [];
        AttributeControllerTestFixture::$saved = null;
        AttributeControllerTestFixture::$stored = [
            self::PRODUCT_ATTRIBUTE_ID => [
                'attribute_id' => self::PRODUCT_ATTRIBUTE_ID,
                'entity_type_id' => (string) self::PRODUCT_TYPE,
                'attribute_code' => 'color',
                'frontend_input' => 'select',
                'backend_type' => 'int',
                'backend_model' => null,
                'backend_table' => null,
                'frontend_model' => null,
                'source_model' => 'eav/entity_attribute_source_table',
                'frontend_input_renderer' => null,
                'is_user_defined' => '1',
            ],
            self::CUSTOMER_ATTRIBUTE_ID => [
                'attribute_id' => self::CUSTOMER_ATTRIBUTE_ID,
                'entity_type_id' => (string) self::CUSTOMER_TYPE,
                'attribute_code' => 'password_hash',
                'frontend_input' => 'text',
                'backend_type' => 'varchar',
                'is_user_defined' => '0',
            ],
        ];

        [$root, $group, $class] = self::MODEL_CLASS_CACHE;
        $cache = $this->getClassNameCache();
        $this->previousModelClass = $cache[$root][$group][$class] ?? null;
        $cache[$root][$group][$class] = AttributeControllerTestFixture::class;
        $this->setClassNameCache($cache);
    }

    protected function tearDown(): void
    {
        $_POST = [];
        [$root, $group, $class] = self::MODEL_CLASS_CACHE;
        $cache = $this->getClassNameCache();
        if ($this->previousModelClass === null) {
            unset($cache[$root][$group][$class]);
        } else {
            $cache[$root][$group][$class] = $this->previousModelClass;
        }

        $this->setClassNameCache($cache);
        parent::tearDown();
    }

    /**
     * A save URL without an attribute id creates an attribute, whatever attribute id the form posts
     */
    #[DataProvider('provideNewAttributeId')]
    #[Group('Controller')]
    public function testSaveNewAttributeIgnoresPostedId(string $routeId): void
    {
        $subject = $this->createSubject();
        $subject->getRequest()->setParam('attribute_id', $routeId);
        $subject->getRequest()->setPost([
            'attribute_code' => 'new_code',
            'frontend_input' => 'text',
            'frontend_label' => ['New label'],
        ] + self::PROTECTED_INPUT);

        $subject->saveAction();

        $saved = AttributeControllerTestFixture::$saved;
        self::assertIsArray($saved);
        self::assertSame(AttributeControllerTestFixture::NEW_ATTRIBUTE_ID, $saved['attribute_id']);
        self::assertSame('new_code', $saved['attribute_code']);
        self::assertSame((string) self::PRODUCT_TYPE, $saved['entity_type_id']);
        self::assertSame(1, $saved['is_user_defined']);
        self::assertSame('varchar', $saved['backend_type']);
        self::assertNull($saved['source_model']);
        self::assertNull($saved['backend_model']);
        $this->assertNotPosted($saved);
    }

    public static function provideNewAttributeId(): Iterator
    {
        yield 'zero in the URL' => ['0'];
        yield 'empty in the URL' => [''];
    }

    /**
     * Editing keeps the stored id, entity type, user-defined flag, storage and models
     */
    #[Group('Controller')]
    public function testSaveExistingAttributeKeepsStoredProperties(): void
    {
        $subject = $this->createSubject();
        $subject->getRequest()->setParam('attribute_id', (string) self::PRODUCT_ATTRIBUTE_ID);
        $subject->getRequest()->setPost(['frontend_label' => ['New label']] + self::PROTECTED_INPUT);

        $subject->saveAction();

        $saved = AttributeControllerTestFixture::$saved;
        self::assertIsArray($saved);
        self::assertSame(self::PRODUCT_ATTRIBUTE_ID, $saved['attribute_id']);
        self::assertSame('color', $saved['attribute_code']);
        self::assertSame((string) self::PRODUCT_TYPE, $saved['entity_type_id']);
        self::assertSame('1', $saved['is_user_defined']);
        self::assertSame('int', $saved['backend_type']);
        self::assertSame('eav/entity_attribute_source_table', $saved['source_model']);
        self::assertNull($saved['backend_model']);
        self::assertNull($saved['backend_table']);
        self::assertNull($saved['frontend_model']);
        self::assertNull($saved['frontend_input_renderer']);
        self::assertSame(['New label'], $saved['frontend_label']);
        $this->assertNotPosted($saved);
    }

    /**
     * An attribute created from the product editor joins only a group of a product attribute set
     */
    #[DataProvider('provideAttributeGroup')]
    #[Group('Controller')]
    public function testSaveChecksAttributeSetAndGroup(string $setId, string $groupId, bool $isAccepted): void
    {
        $subject = $this->createSubject();
        $subject->method('_loadAttributeSet')->willReturnCallback(
            static fn(int $id): Mage_Eav_Model_Entity_Attribute_Set => new Mage_Eav_Model_Entity_Attribute_Set(
                match ($id) {
                    9 => ['attribute_set_id' => 9, 'entity_type_id' => (string) self::PRODUCT_TYPE],
                    1 => ['attribute_set_id' => 1, 'entity_type_id' => (string) self::CUSTOMER_TYPE],
                    default => [],
                },
            ),
        );
        $subject->method('_loadAttributeGroup')->willReturnCallback(
            static fn(int $id): Mage_Eav_Model_Entity_Attribute_Group => new Mage_Eav_Model_Entity_Attribute_Group(
                match ($id) {
                    10 => ['attribute_group_id' => 10, 'attribute_set_id' => '9'],
                    11 => ['attribute_group_id' => 11, 'attribute_set_id' => '1'],
                    default => [],
                },
            ),
        );
        $subject->getRequest()->setParam('set', $setId)->setParam('group', $groupId)->setParam('popup', '1');
        $subject->getRequest()->setPost([
            'attribute_code' => 'new_code',
            'frontend_input' => 'text',
            'frontend_label' => ['New label'],
        ]);

        $subject->saveAction();

        $saved = AttributeControllerTestFixture::$saved;
        if ($isAccepted) {
            self::assertIsArray($saved);
            self::assertSame((int) $setId, $saved['attribute_set_id']);
            self::assertSame((int) $groupId, $saved['attribute_group_id']);
        } else {
            self::assertNull($saved);
        }
    }

    public static function provideAttributeGroup(): Iterator
    {
        yield 'group of a product set' => ['9', '10', true];
        yield 'group of a customer set' => ['1', '11', false];
        yield 'group of another set' => ['9', '11', false];
        yield 'missing group' => ['9', '99', false];
        yield 'not a number' => ['9', '10 OR 1', false];
    }

    /**
     * @param array<string, mixed> $saved
     */
    private function assertNotPosted(array $saved): void
    {
        foreach (self::PROTECTED_INPUT as $key => $value) {
            self::assertNotSame($value, $saved[$key] ?? null, $key);
        }
    }

    /**
     * @return MockObject&Subject
     */
    private function createSubject(): MockObject
    {
        $session = $this->createPartialMock(Mage_Adminhtml_Model_Session::class, ['addError', 'addSuccess']);

        $subject = $this->createPartialMock(Subject::class, [
            '_getSession', '_redirect', '_loadAttributeSet', '_loadAttributeGroup',
        ]);
        $subject->method('_getSession')->willReturn($session);
        (new ReflectionProperty($subject, '_request'))->setValue($subject, new Mage_Core_Controller_Request_Http());
        (new ReflectionProperty($subject, '_entityTypeId'))->setValue($subject, (string) self::PRODUCT_TYPE);

        return $subject;
    }

    /**
     * @return array<string, array<string, array<string, string>>>
     */
    private function getClassNameCache(): array
    {
        return (new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache'))->getValue(Mage::app()->getConfig());
    }

    /**
     * @param array<string, array<string, array<string, string>>> $cache
     */
    private function setClassNameCache(array $cache): void
    {
        (new ReflectionProperty(Mage_Core_Model_Config::class, '_classNameCache'))->setValue(Mage::app()->getConfig(), $cache);
    }
}
