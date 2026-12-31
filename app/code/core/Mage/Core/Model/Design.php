<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */
/**
 * @package    Mage_Core
 *
 * @method Mage_Core_Model_Resource_Design            _getResource()
 * @method Mage_Core_Model_Resource_Design_Collection getCollection()
 * @method Mage_Core_Model_Resource_Design            getResource()
 * @method Mage_Core_Model_Resource_Design_Collection getResourceCollection()
 * @method $this                                      setDateFrom(string $value)
 * @method $this                                      setDateTo(string $value)
 * @method $this                                      setDesign(string $value)
 * @method $this                                      setStoreId(int $value)
 */
class Mage_Core_Model_Design extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('core/design');
    }

    /**
     * @return $this
     */
    public function validate()
    {
        $this->getResource()->validate($this);
        return $this;
    }

    /**
     * @param  int         $storeId
     * @param  null|string $date
     * @return $this
     */
    public function loadChange($storeId, $date = null)
    {
        $result = $this->getResource()
            ->loadChange($storeId, $date);

        if (!empty($result)) {
            if (!empty($result['design'])) {
                $tmp = explode('/', $result['design']);
                $result['package'] = $tmp[0];
                $result['theme'] = $tmp[1];
            }

            $this->setData($result);
        }

        return $this;
    }
    /**
     * @return null|string
     */
    public function getDateFrom()
    {
        return $this->getDataByKey('date_from');
    }
    /**
     * @return null|string
     */
    public function getDateTo()
    {
        return $this->getDataByKey('date_to');
    }
    /**
     * @return null|string
     */
    public function getDesign()
    {
        return $this->getDataByKey('design');
    }
    /**
     * @return null|string
     */
    public function getPackage()
    {
        return $this->getDataByKey('package');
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
    public function getTheme()
    {
        return $this->getDataByKey('theme');
    }
}
