<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Product\Attribute;

use Mage_Catalog_Model_Resource_Attribute;
use Mage_Catalog_Model_Resource_Eav_Attribute;
use Override;

/**
 * Product attribute that loads from $stored and records the data it would save instead of using the database
 */
final class ApiTestFixture extends Mage_Catalog_Model_Resource_Eav_Attribute
{
    public const NEW_ATTRIBUTE_ID = 987;

    /**
     * @var null|array<string, mixed>
     */
    public static ?array $saved = null;

    /**
     * Attribute rows by id
     *
     * @var array<int, array<string, mixed>>
     */
    public static array $stored = [];

    /**
     * Resource model that looks up attribute ids by code
     */
    public static ?Mage_Catalog_Model_Resource_Attribute $resource = null;

    #[Override]
    public function load($id, $field = null)
    {
        $this->setData(self::$stored[(int) $id] ?? []);
        $this->setOrigData();
        return $this;
    }

    #[Override]
    public function getResource()
    {
        return self::$resource ?? parent::getResource();
    }

    #[Override]
    public function save()
    {
        if ($this->getId() === null) {
            $this->setId(self::NEW_ATTRIBUTE_ID);
        }

        self::$saved = $this->getData();
        return $this;
    }
}
