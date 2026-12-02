<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\App;

use Mage;
use Mage_Core_Model_App_Area;
use Mage_Core_Model_App_Emulation as Subject;
use Mage_Core_Model_Locale;
use Mage_Core_Model_Store;
use Mage_Core_Model_Translate;
use Override;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\App\EmulationTrait;

final class EmulationTest extends OpenMageTest
{
    use EmulationTrait;

    private static Subject $subject;

    private Mage_Core_Model_Store $store;

    private ?string $originalStoreLocale;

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
        Mage::app()->setCurrentStore(Mage_Core_Model_Store::ADMIN_CODE);
        Mage::getDesign()->setArea(Mage_Core_Model_App_Area::AREA_ADMINHTML);
        Mage::app()->getLocale()->setLocaleCode('en_US');
        Mage::app()->getTranslator()->setLocale('en_US')->init(Mage_Core_Model_App_Area::AREA_ADMINHTML, true);
    }

    protected function tearDown(): void
    {
        $this->store->setConfig(Mage_Core_Model_Locale::XML_PATH_DEFAULT_LOCALE, $this->originalStoreLocale);
        Mage::app()->setCurrentStore($this->store->getCode());
        Mage::getDesign()->setArea(Mage_Core_Model_App_Area::AREA_FRONTEND);
        Mage::app()->getTranslator()->init(Mage_Core_Model_App_Area::AREA_FRONTEND, true);
        parent::tearDown();
    }

    /**
     * @dataProvider provideStopEnvironmentEmulationData
     *
     * @group Model
     */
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
}
