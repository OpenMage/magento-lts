<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model;

use PHPUnit\Framework\Attributes\Group;
use Override;
use Mage;
use Mage_Core_Model_Resource_Store_Collection;
use Mage_Core_Model_Resource_Store_Group_Collection;
use Mage_Core_Model_Website as Subject;
use Mage_Directory_Model_Currency;
use OpenMage\Tests\Unit\OpenMageTest;
use Varien_Db_Select;

final class WebsiteTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('core/website');
    }

    #[Group('Model')]
    public function testLoad(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->load(1));
        self::assertInstanceOf(Subject::class, self::$subject->load('default'));
    }

    #[Group('Model')]
    public function testLoadConfig(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->loadConfig('1'));
        self::assertInstanceOf(Subject::class, self::$subject->loadConfig('default'));
    }

    #[Group('Model')]
    public function testGetStoreCollection(): void
    {
        self::assertInstanceOf(Mage_Core_Model_Resource_Store_Collection::class, self::$subject->getStoreCollection());
    }

    #[Group('Model')]
    public function testGetGroupCollection(): void
    {
        self::assertInstanceOf(Mage_Core_Model_Resource_Store_Group_Collection::class, self::$subject->getGroupCollection());
    }

    #[Group('Model')]
    public function testGetStores(): void
    {
        self::assertIsArray(self::$subject->getStores());
    }

    #[Group('Model')]
    public function testGetStoreIds(): void
    {
        self::assertIsArray(self::$subject->getStoreIds());
    }

    #[Group('Model')]
    public function testGetStoreCodes(): void
    {
        self::assertIsArray(self::$subject->getStoreCodes());
    }

    #[Group('Model')]
    public function testGetStoresCount(): void
    {
        self::assertIsInt(self::$subject->getStoresCount());
    }

    #[Group('Model')]
    public function testGetGroups(): void
    {
        self::assertIsArray(self::$subject->getGroups());
    }

    #[Group('Model')]
    public function testGetGroupIds(): void
    {
        self::assertIsArray(self::$subject->getGroupIds());
    }

    #[Group('Model')]
    public function testGetGroupsCount(): void
    {
        self::assertIsInt(self::$subject->getGroupsCount());
    }

    #[Group('Model')]
    public function testGetBaseCurrency(): void
    {
        self::assertIsObject(self::$subject->getBaseCurrency());
        self::assertInstanceOf(Mage_Directory_Model_Currency::class, self::$subject->getBaseCurrency());
    }

    //    /**
    //     * @group Model
    //     */
    //    public function testGetDefaultStore(): void
    //    {
    //        $this->assertIsObject(self::$subject->getDefaultStore());
    //        $this->assertInstanceOf(Mage_Core_Model_Store::class, self::$subject->getDefaultStore());
    //    }
    #[Group('Model')]
    public function testGetDefaultStoresSelect(): void
    {
        self::assertIsObject(self::$subject->getDefaultStoresSelect());
        self::assertInstanceOf(Varien_Db_Select::class, self::$subject->getDefaultStoresSelect(true));
    }

    #[Group('Model')]
    public function testIsReadOnly(): void
    {
        self::assertFalse(self::$subject->isReadOnly());
        self::assertTrue(self::$subject->isReadOnly(true));
    }
}
