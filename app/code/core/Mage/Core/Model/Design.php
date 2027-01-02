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
 * @method string                                     getDateFrom()
 * @method string                                     getDateTo()
 * @method string                                     getDesign()
 * @method string                                     getPackage()
 * @method Mage_Core_Model_Resource_Design            getResource()
 * @method Mage_Core_Model_Resource_Design_Collection getResourceCollection()
 * @method int                                        getStoreId()
 * @method string                                     getTheme()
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
     * @throws Mage_Core_Exception
     */
    public function validate()
    {
        $validator  = $this->getValidationHelper();
        $violations = new ArrayObject();

        $violations->append($validator->validateNotEmpty(
            value: $this->getStoreId(),
            message: Mage::helper('core')->__('Store is required field.'),
        ));

        $violations->append($validator->validateNotEmpty(
            value: $this->getDesign(),
            message: Mage::helper('core')->__('Custom Design is required field.'),
        ));

        $errors = $validator->getErrorMessages($violations);
        if ($errors instanceof ArrayObject) {
            Mage::throwException(implode("\n", iterator_to_array($errors)));
        }

        return $this;
    }

    /**
     * @inheritDoc
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave()
    {
        $this->validate();
        return parent::_beforeSave();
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
}
