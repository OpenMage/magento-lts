<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */
/**
 * String translation model
 *
 * @package    Mage_Core
 *
 * @method Mage_Core_Model_Resource_Translate_String _getResource()
 * @method Mage_Core_Model_Resource_Translate_String getResource()
 * @method $this                                     setLocale(string $value)
 * @method $this                                     setStoreId(int $value)
 * @method $this                                     setStoreTranslations(array $value)
 * @method $this                                     setTranslate(string $value)
 */
class Mage_Core_Model_Translate_String extends Mage_Core_Model_Abstract
{
    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('core/translate_string');
    }

    /**
     * @param  string $string
     * @return $this
     */
    public function setString($string)
    {
        $this->setData('string', $string);
        //$this->setData('string', strtolower($string));
        return $this;
    }

    /**
     * Retrieve string
     *
     * @return string
     */
    public function getString()
    {
        //return strtolower($this->getDataByKey('string'));
        return $this->getDataByKey('string');
    }
    /**
     * @return null|string
     */
    public function getLocale()
    {
        return $this->getDataByKey('locale');
    }
    /**
     * @return null|int
     */
    public function getStoreId()
    {
        return $this->getDataByKey('store_id');
    }
    /**
     * @return null|array
     */
    public function getStoreTranslations()
    {
        return $this->getDataByKey('store_translations');
    }
    /**
     * @return null|string
     */
    public function getTranslate()
    {
        return $this->getDataByKey('translate');
    }
}
