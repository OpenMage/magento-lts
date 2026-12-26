<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Eav\Model;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Eav_Model_Config as Subject;
use Mage_Eav_Model_Entity_Type;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Eav\Model\ConfigTrait;
use Override;

final class ConfigTest extends OpenMageTest
{
    use ConfigTrait;

    #[Override]
    protected function tearDown(): void
    {
        Mage::app()->setCurrentStore(Mage::app()->getDefaultStoreView());
    }

    #[Group('Model')]
    public function testGetAttributesAfterSwitchingStore(): void
    {
        $subject = new Subject();

        Mage::app()->setCurrentStore(0);
        $subject->getEntityType('catalog_product');

        Mage::app()->setCurrentStore(1);
        $attributes = $subject->getAttributes('catalog_product');

        self::assertContains('sku', array_map(static fn($attribute) => $attribute->getAttributeCode(), $attributes));
    }

    #[Group('Model')]
    public function testGetAttributesOfAnEntityTypeNotLoadedYet(): void
    {
        $subject = new Subject();
        $entityType = new Mage_Eav_Model_Entity_Type();
        $entityType->setId(999999);

        self::assertSame([], $subject->getAttributes($entityType));
    }
}
