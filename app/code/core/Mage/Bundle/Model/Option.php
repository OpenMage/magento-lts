<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Bundle
 */
/**
 * Bundle Option Model
 *
 * @package    Mage_Bundle
 *
 * @method Mage_Bundle_Model_Resource_Option            _getResource()
 * @method Mage_Bundle_Model_Resource_Option_Collection getCollection()
 * @method Mage_Bundle_Model_Resource_Option            getResource()
 * @method Mage_Bundle_Model_Resource_Option_Collection getResourceCollection()
 * @method $this                                        setParentId(int $value)
 * @method $this                                        setPosition(int $value)
 * @method $this                                        setRequired(int $value)
 * @method $this                                        setSelections(array $value)
 * @method $this                                        setStoreId(int $value)
 * @method $this                                        setType(string $value)
 */
class Mage_Bundle_Model_Option extends Mage_Core_Model_Abstract
{
    /**
     * Default selection object
     *
     * @var Mage_Bundle_Model_Selection
     */
    protected $_defaultSelection = null;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('bundle/option');
        parent::_construct();
    }

    /**
     * Add selection to option
     *
     * @param  Mage_Bundle_Model_Selection $selection
     * @return $this|false
     */
    public function addSelection($selection)
    {
        if (!$selection) {
            return false;
        }

        if (!$selections = $this->getDataByKey('selections')) {
            $selections = [];
        }

        $selections[] = $selection;
        $this->setSelections($selections);
        return $this;
    }

    /**
     * Check Is Saleable Option
     *
     * @return bool
     */
    public function isSaleable()
    {
        $saleable = 0;
        if ($this->getSelections()) {
            foreach ($this->getSelections() as $selection) {
                if ($selection->isSaleable()) {
                    $saleable++;
                }
            }

            return (bool) $saleable;
        }

        return false;
    }

    /**
     * Retrieve default Selection object
     *
     * @return Mage_Bundle_Model_Selection
     */
    public function getDefaultSelection()
    {
        if (!$this->_defaultSelection && $this->getSelections()) {
            foreach ($this->getSelections() as $selection) {
                if ($selection->getIsDefault()) {
                    $this->_defaultSelection = $selection;
                    break;
                }
            }
        }

        return $this->_defaultSelection;
    }

    /**
     * Check is multi Option selection
     *
     * @return bool
     */
    public function isMultiSelection()
    {
        if ($this->getType() === 'checkbox') {
            return true;
        }

        return $this->getType() === 'multi';
    }

    /**
     * Retrieve options searchable data
     *
     * @param  int   $productId
     * @param  int   $storeId
     * @return array
     */
    public function getSearchableData($productId, $storeId)
    {
        return $this->_getResource()
            ->getSearchableData($productId, $storeId);
    }

    /**
     * Return selection by it's id
     *
     * @param  int                              $selectionId
     * @return false|Mage_Catalog_Model_Product
     */
    public function getSelectionById($selectionId)
    {
        $selections = $this->getSelections();
        $i = count($selections);

        while ($i-- && $selections[$i]->getSelectionId() != $selectionId) {
        }

        return $i === -1 ? false : $selections[$i];
    }
    /**
     * @return null|string
     */
    public function getDefaultTitle()
    {
        return $this->getDataByKey('default_title');
    }
    /**
     * @return null|int
     */
    public function getOptionId()
    {
        return $this->getDataByKey('option_id');
    }
    /**
     * @return null|int
     */
    public function getParentId()
    {
        return $this->getDataByKey('parent_id');
    }
    /**
     * @return null|int
     */
    public function getPosition()
    {
        return $this->getDataByKey('position');
    }
    /**
     * @return null|int
     */
    public function getRequired()
    {
        return $this->getDataByKey('required');
    }
    /**
     * @return null|Mage_Catalog_Model_Product[]
     */
    public function getSelections()
    {
        return $this->getDataByKey('selections');
    }
    /**
     * @return null|int
     */
    public function getStoreId()
    {
        return $this->getDataByKey('store_id');
    }
    /**
     * @return null|string
     */
    public function getTitle()
    {
        return $this->getDataByKey('title');
    }
    /**
     * @return null|string
     */
    public function getType()
    {
        return $this->getDataByKey('type');
    }
}
