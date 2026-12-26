<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\App;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Mage;
use Mage_Core_Model_App_Area;
use Mage_Core_Model_App_Emulation as Subject;
use Mage_Core_Model_Locale;
use Mage_Core_Model_Store;
use Mage_Core_Model_Translate;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\App\EmulationTrait;
use ReflectionProperty;

final class EmulationTest extends OpenMageTest
{
    use EmulationTrait;

    private static Subject $subject;

    private Mage_Core_Model_Store $store;

    private ?string $originalStoreLocale;

    private string $originalStoreCode;

    private mixed $originalDesignStore;

    private mixed $originalFallbackStore;

    private ?string $originalDesignArea;

    private ?string $originalLocaleCode;

    private ?string $originalTranslatorLocale;

    private string $originalTranslatorArea;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('core/app_emulation');
    }

    protected function setUp(): void
    {
        parent::setUp();
        $store = Mage::app()->getDefaultStoreView();
        self::assertInstanceOf(Mage_Core_Model_Store::class, $store);
        $this->store = $store;
        $this->originalStoreLocale = $this->store->getConfig(Mage_Core_Model_Locale::XML_PATH_DEFAULT_LOCALE);

        $design = Mage::getDesign();
        $translator = Mage::app()->getTranslator();
        $this->originalStoreCode = Mage::app()->getStore()->getCode();
        $this->originalDesignStore = $this->getProperty($design, '_store');
        $this->originalFallbackStore = $this->getProperty($this->getProperty($design, '_fallback'), '_store');
        $this->originalDesignArea = $this->getProperty($design, '_area');
        $this->originalLocaleCode = $this->getProperty(Mage::app()->getLocale(), '_localeCode');
        $this->originalTranslatorLocale = $this->getProperty($translator, '_locale');
        $this->originalTranslatorArea = $translator->getConfig(Mage_Core_Model_Translate::CONFIG_KEY_AREA)
            ?? Mage_Core_Model_App_Area::AREA_FRONTEND;

        Mage::app()->setCurrentStore(Mage_Core_Model_Store::ADMIN_CODE);
        Mage::getDesign()->setArea(Mage_Core_Model_App_Area::AREA_ADMINHTML);
        Mage::app()->getLocale()->setLocaleCode('en_US');
        Mage::app()->getTranslator()->setLocale('en_US')->init(Mage_Core_Model_App_Area::AREA_ADMINHTML, true);
    }

    protected function tearDown(): void
    {
        $this->store->setConfig(Mage_Core_Model_Locale::XML_PATH_DEFAULT_LOCALE, $this->originalStoreLocale);
        Mage::app()->setCurrentStore($this->originalStoreCode);

        $design = Mage::getDesign();
        $fallback = $this->getProperty($design, '_fallback');
        $this->setProperty($design, '_store', $this->originalDesignStore);
        $this->setProperty($fallback, '_store', $this->originalFallbackStore);
        $this->setProperty($fallback, '_cachedSchemes', []);
        $this->setProperty($design, '_area', $this->originalDesignArea);
        $this->setProperty(Mage::app()->getLocale(), '_localeCode', $this->originalLocaleCode);

        $translator = Mage::app()->getTranslator();
        $this->setProperty($translator, '_locale', $this->originalTranslatorLocale);
        $translator->init($this->originalTranslatorArea, true);
        parent::tearDown();
    }

    #[Group('Model')]
    #[DataProvider('provideStopEnvironmentEmulationData')]
    public function testStopEnvironmentEmulationRestoresTranslator(string $storeLocale): void
    {
        $this->store->setConfig(Mage_Core_Model_Locale::XML_PATH_DEFAULT_LOCALE, $storeLocale);
        $translator = Mage::app()->getTranslator();

        $initialEnvironmentInfo = self::$subject->startEnvironmentEmulation((int) $this->store->getId());
        $emulatedArea = $translator->getConfig(Mage_Core_Model_Translate::CONFIG_KEY_AREA);
        self::assertSame(Mage_Core_Model_App_Area::AREA_FRONTEND, $emulatedArea);
        self::assertSame($storeLocale, Mage::app()->getLocale()->getLocaleCode());

        self::$subject->stopEnvironmentEmulation($initialEnvironmentInfo);
        self::assertSame(Mage_Core_Model_App_Area::AREA_ADMINHTML, $translator->getConfig(Mage_Core_Model_Translate::CONFIG_KEY_AREA));
        self::assertSame(Mage_Core_Model_App_Area::AREA_ADMINHTML, Mage::getDesign()->getArea());
        self::assertSame('en_US', Mage::app()->getLocale()->getLocaleCode());
    }

    private function getProperty(object $object, string $property): mixed
    {
        return (new ReflectionProperty($object, $property))->getValue($object);
    }

    private function setProperty(object $object, string $property, mixed $value): void
    {
        (new ReflectionProperty($object, $property))->setValue($object, $value);
    }
}
