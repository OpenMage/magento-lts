<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Api2\Product;

use Mage_Catalog_Model_Resource_Product_Collection;
use Mage_Core_Model_Config_Element;
use Mage_Eav_Model_Entity_Attribute_Interface;
use Override;

/**
 * Product collection without a database that records the store scope the REST product list asks for, for RestTest
 */
final class RestTestProductCollectionStub extends Mage_Catalog_Model_Resource_Product_Collection
{
    /** @var list<self> */
    public static array $instances = [];

    public ?int $requestedStoreId = null;

    public mixed $storeFilter = null;

    // @phpstan-ignore constructor.missingParentCall (the parent constructor connects to the database)
    public function __construct()
    {
        self::$instances[] = $this;
    }

    #[Override]
    public function setStoreId($storeId)
    {
        parent::setStoreId($storeId);
        $this->requestedStoreId = $this->getStoreId();
        return $this;
    }

    #[Override]
    public function addStoreFilter($store = null)
    {
        $this->storeFilter = $store;
        return $this;
    }

    #[Override]
    public function addPriceData($customerGroupId = null, $websiteId = null)
    {
        return $this;
    }

    /**
     * @param array<mixed>|int|Mage_Core_Model_Config_Element|string $attribute
     */
    #[Override]
    public function addAttributeToSelect($attribute, $joinType = false)
    {
        return $this;
    }

    /**
     * @param array<mixed>|int|Mage_Eav_Model_Entity_Attribute_Interface|string $attribute
     * @param null|array<mixed>|int|string                                      $condition
     */
    #[Override]
    public function addAttributeToFilter($attribute, $condition = null, $joinType = 'inner')
    {
        return $this;
    }

    #[Override]
    public function load($printQuery = false, $logQuery = false)
    {
        return $this;
    }
}
