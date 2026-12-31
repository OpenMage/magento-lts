<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Customer
 */
/**
 * Address abstract model
 *
 * @package    Mage_Customer
 *
 * @method $this setCity(string $value)
 * @method $this setCountryId(string $value)
 * @method $this setFirstname(string $value)
 * @method $this setForceProcess(bool $value)
 * @method $this setIsCustomerSaveTransaction(bool $value)
 * @method $this setIsDefaultBilling(bool $value)
 * @method $this setIsDefaultShipping(bool $value)
 * @method $this setIsPrimaryBilling(bool $value)
 * @method $this setIsPrimaryShipping(bool $value)
 * @method $this setLastname(string $value)
 * @method $this setMiddlename(string $value)
 * @method $this setParentId(int $value)
 * @method $this setPostcode(string $value)
 * @method $this setPrefix(string $value)
 * @method $this setRegion(string $value)
 * @method $this setStoreId(int $value)
 * @method $this setSuffix(string $value)
 * @method $this setTelephone(string $value)
 * @method $this unsRegion()
 */
class Mage_Customer_Model_Address_Abstract extends Mage_Core_Model_Abstract
{
    /**
     * Possible customer address types
     */
    public const TYPE_BILLING  = 'billing';

    public const TYPE_SHIPPING = 'shipping';

    /**
     * Prefix of model events
     *
     * @var string
     */
    protected $_eventPrefix = 'customer_address';

    /**
     * Name of event object
     *
     * @var string
     */
    protected $_eventObject = 'customer_address';

    /**
     * List of errors
     *
     * @var array
     */
    protected $_errors = [];

    /**
     * Directory country models
     *
     * @var array
     */
    protected static $_countryModels = [];

    /**
     * Directory region models
     *
     * @var array
     */
    protected static $_regionModels = [];

    /**
     * Get full customer name
     *
     * @return string
     */
    public function getName()
    {
        $name = '';
        $config = Mage::getSingleton('eav/config');
        if ($config->getAttribute('customer_address', 'prefix')->getIsVisible() && $this->getPrefix()) {
            $name .= $this->getPrefix() . ' ';
        }

        $name .= $this->getFirstname();
        if ($config->getAttribute('customer_address', 'middlename')->getIsVisible() && $this->getMiddlename()) {
            $name .= ' ' . $this->getMiddlename();
        }

        $name .=  ' ' . $this->getLastname();
        if ($config->getAttribute('customer_address', 'suffix')->getIsVisible() && $this->getSuffix()) {
            $name .= ' ' . $this->getSuffix();
        }

        return $name;
    }

    /**
     * get address street
     *
     * @param  int          $line address line index
     * @return array|string
     */
    public function getStreet($line = 0)
    {
        $street = parent::getData('street');
        if ($line === -1) {
            return $street;
        }

        $arr = is_array($street) ? $street : explode("\n", (string) $street);
        if ($line === 0 || $line === null) {
            return $arr;
        }

        return $arr[$line - 1] ?? '';
    }

    /**
     * @return string
     */
    public function getStreet1()
    {
        return $this->getStreet(1);
    }

    /**
     * @return string
     */
    public function getStreet2()
    {
        return $this->getStreet(2);
    }

    /**
     * @return string
     */
    public function getStreet3()
    {
        return $this->getStreet(3);
    }

    /**
     * @return string
     */
    public function getStreet4()
    {
        return $this->getStreet(4);
    }

    /**
     * @return string
     */
    public function getStreetFull()
    {
        return $this->getDataByKey('street');
    }

    /**
     * @param  string                               $street
     * @return Mage_Customer_Model_Address_Abstract
     */
    public function setStreetFull($street)
    {
        return $this->setStreet($street);
    }

    /**
     * set address street
     *
     * @param  array|string $street
     * @return $this
     */
    public function setStreet($street)
    {
        if (is_array($street)) {
            $street = trim(implode("\n", $street));
        }

        $this->setData('street', $street);
        return $this;
    }

    /**
     * Create fields street1, street2, etc.
     *
     * To be used in controllers for views data
     */
    public function explodeStreetAddress()
    {
        $streetLines = $this->getStreet();
        foreach ($streetLines as $i => $line) {
            $this->setData('street' . ($i + 1), $line);
        }

        return $this;
    }

    /**
     * To be used when processing _POST
     */
    public function implodeStreetAddress()
    {
        $this->setStreet($this->getDataByKey('street'));
        return $this;
    }

    /**
     * Retrieve region name
     *
     * @return string
     */
    public function getRegion()
    {
        $regionId = $this->getDataByKey('region_id');
        $region   = $this->getDataByKey('region');

        if ($regionId && $this->getRegionModel($regionId)->getCountryId() == $this->getCountryId()) {
            $region = $this->getRegionModel($regionId)->getName();
            $this->setData('region', $region);
        }

        if (!empty($region) && is_string($region)) {
            $this->setData('region', $region);
        } elseif (!$regionId && is_numeric($region)) {
            if ($this->getRegionModel($region)->getCountryId() == $this->getCountryId()) {
                $this->setData('region', $this->getRegionModel($region)->getName());
                $this->setData('region_id', $region);
            }
        } elseif ($regionId && !$region) {
            if ($this->getRegionModel($regionId)->getCountryId() == $this->getCountryId()) {
                $this->setData('region', $this->getRegionModel($regionId)->getName());
            }
        }

        return $this->getDataByKey('region');
    }

    /**
     * Return 2 letter state code if available, otherwise full region name
     */
    public function getRegionCode()
    {
        $regionId = $this->getDataByKey('region_id');
        $region   = $this->getDataByKey('region');

        if (!$regionId && is_numeric($region)) {
            if ($this->getRegionModel($region)->getCountryId() == $this->getCountryId()) {
                $this->setData('region_code', $this->getRegionModel($region)->getCode());
            }
        } elseif ($regionId) {
            if ($this->getRegionModel($regionId)->getCountryId() == $this->getCountryId()) {
                $this->setData('region_code', $this->getRegionModel($regionId)->getCode());
            }
        } elseif (is_string($region)) {
            $this->setData('region_code', $region);
        }

        return $this->getDataByKey('region_code');
    }

    /**
     * @return int
     */
    public function getRegionId()
    {
        $regionId = $this->getDataByKey('region_id');
        $region   = $this->getDataByKey('region');
        if (!$regionId) {
            if (is_numeric($region)) {
                $this->setData('region_id', $region);
                $this->unsRegion();
            } else {
                $regionModel = Mage::getModel('directory/region')
                    ->loadByCode($this->getRegionCode(), $this->getCountryId());
                $this->setData('region_id', $regionModel->getId());
            }
        }

        return $this->getDataByKey('region_id');
    }

    /**
     * @return string
     */
    public function getCountry()
    {
        /*if ($this->getDataByKey('country_id') && !$this->getDataByKey('country')) {
            $this->setData('country', Mage::getModel('directory/country')
                ->load($this->getDataByKey('country_id'))->getIso2Code());
        }
        return $this->getDataByKey('country');*/
        $country = $this->getCountryId();
        return $country ? $country : $this->getDataByKey('country');
    }

    /**
     * Retrieve country model
     *
     * @return Mage_Directory_Model_Country
     * @SuppressWarnings("PHPMD.CamelCaseVariableName")
     */
    public function getCountryModel()
    {
        self::$_countryModels[$this->getCountryId()] ??= Mage::getModel('directory/country')
            ->load($this->getCountryId());

        return self::$_countryModels[$this->getCountryId()];
    }

    /**
     * Retrieve country model
     *
     * @param  null|int                     $region
     * @return Mage_Directory_Model_Country
     * @SuppressWarnings("PHPMD.CamelCaseVariableName")
     */
    public function getRegionModel($region = null)
    {
        $region ??= $this->getRegionId();

        self::$_regionModels[$region] ??= Mage::getModel('directory/region')->load($region);

        return self::$_regionModels[$region];
    }

    #[Deprecated(message: 'for public function format')]
    public function getHtmlFormat()
    {
        return $this->getConfig()->getFormatByCode('html');
    }

    /**
     * @param  bool   $html
     * @return string
     */
    #[Deprecated(message: 'for public function format')]
    public function getFormated($html = false)
    {
        return $this->format($html ? 'html' : 'text');
        //Mage::getModel('directory/country')->load($this->getCountryId())->formatAddress($this, $html);
    }

    /**
     * @param  string      $type
     * @return null|string
     */
    public function format($type)
    {
        if (!($formatType = $this->getConfig()->getFormatByCode($type))
            || !$formatType->getRenderer()
        ) {
            return null;
        }

        Mage::dispatchEvent('customer_address_format', ['type' => $formatType, 'address' => $this]);
        return $formatType->getRenderer()->render($this);
    }

    /**
     * Retrieve address config object
     *
     * @return Mage_Customer_Model_Address_Config
     */
    public function getConfig()
    {
        return Mage::getSingleton('customer/address_config');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _beforeSave()
    {
        parent::_beforeSave();
        $this->getRegion();
        return $this;
    }

    /**
     * Validate address attribute values
     *
     * @return array|bool
     */
    public function validate()
    {
        $this->_resetErrors();

        $this->implodeStreetAddress();

        $this->_basicCheck();

        Mage::dispatchEvent('customer_address_validation_after', ['address' => $this]);

        $errors = $this->_getErrors();

        $this->_resetErrors();

        if (empty($errors) || $this->getShouldIgnoreValidation()) {
            return true;
        }

        return $errors;
    }

    /**
     * Perform basic validation
     */
    protected function _basicCheck()
    {
        $validator  = $this->getValidationHelper();
        $violations = new ArrayObject();

        $violations->append($validator->validateNotEmpty(
            value: $this->getFirstname(),
            message: Mage::helper('customer')->__('Please enter the first name.'),
        ));

        $violations->append($validator->validateNotEmpty(
            value: $this->getLastname(),
            message: Mage::helper('customer')->__('Please enter the last name.'),
        ));

        $violations->append($validator->validateNotEmpty(
            value: $this->getStreet(1),
            message: Mage::helper('customer')->__('Please enter the street.'),
        ));

        $violations->append($validator->validateNotEmpty(
            value: $this->getCity(),
            message: Mage::helper('customer')->__('Please enter the city.'),
        ));

        $violations->append($validator->validateNotEmpty(
            value: $this->getTelephone(),
            message: Mage::helper('customer')->__('Please enter the telephone number.'),
        ));

        foreach ($violations as $violation) {
            foreach ($violation as $error) {
                $this->addError($error->getMessage());
            }
        }

        $havingOptionalZip = Mage::helper('directory')->getCountriesWithOptionalZip();
        if (Mage_Core_Helper_Validate::hasBidiControl((string) $this->getPostcode())) {
            $this->addError(Mage::helper('core')->__('Please enter a valid zip code.'));
        } elseif (!in_array($this->getCountryId(), $havingOptionalZip)
            && $validator->validateNotEmpty($this->getPostcode())->count() > 0
        ) {
            $this->addError(Mage::helper('customer')->__('Please enter the zip/postal code.'));
        }

        if ($validator->validateNotEmpty($this->getCountryId())->count() > 0) {
            $this->addError(Mage::helper('customer')->__('Please enter the country.'));
        }

        if ($this->getCountryModel()->getRegionCollection()->getSize()
            && $validator->validateNotEmpty($this->getRegionId())->count() > 0
            && Mage::helper('directory')->isRegionRequired($this->getCountryId())
        ) {
            $this->addError(Mage::helper('customer')->__('Please enter the state/province.'));
        }
    }

    /**
     * Add error
     *
     * @param  string $error
     * @return $this
     */
    public function addError($error)
    {
        $this->_errors[] = $error;
        return $this;
    }

    /**
     * Retrieve errors
     *
     * @return array
     */
    protected function _getErrors()
    {
        return $this->_errors;
    }

    /**
     * Reset errors array
     *
     * @return $this
     */
    protected function _resetErrors()
    {
        $this->_errors = [];
        return $this;
    }
    /**
     * @return null|string
     */
    public function getCity()
    {
        return $this->getDataByKey('city');
    }
    /**
     * @return null|string
     */
    public function getCountryId()
    {
        return $this->getDataByKey('country_id');
    }
    /**
     * @return null|string
     */
    public function getCustomerId()
    {
        return $this->getDataByKey('customer_id');
    }
    /**
     * @return null|string
     */
    public function getFirstname()
    {
        return $this->getDataByKey('firstname');
    }
    /**
     * @return null|bool
     */
    public function getForceProcess()
    {
        return $this->getDataByKey('force_process');
    }
    /**
     * @return null|bool
     */
    public function getIsCustomerSaveTransaction()
    {
        return $this->getDataByKey('is_customer_save_transaction');
    }
    /**
     * @return null|(null | bool)
     */
    public function getIsDefaultBilling()
    {
        return $this->getDataByKey('is_default_billing');
    }
    /**
     * @return null|(null | bool)
     */
    public function getIsDefaultShipping()
    {
        return $this->getDataByKey('is_default_shipping');
    }
    /**
     * @return null|bool
     */
    public function getIsPrimaryBilling()
    {
        return $this->getDataByKey('is_primary_billing');
    }
    /**
     * @return null|bool
     */
    public function getIsPrimaryShipping()
    {
        return $this->getDataByKey('is_primary_shipping');
    }
    /**
     * @return null|string
     */
    public function getLastname()
    {
        return $this->getDataByKey('lastname');
    }
    /**
     * @return null|string
     */
    public function getMiddlename()
    {
        return $this->getDataByKey('middlename');
    }
    /**
     * @return null|int
     */
    public function getParentId()
    {
        return $this->getDataByKey('parent_id');
    }
    /**
     * @return null|string
     */
    public function getPostcode()
    {
        return $this->getDataByKey('postcode');
    }
    /**
     * @return null|string
     */
    public function getPrefix()
    {
        return $this->getDataByKey('prefix');
    }
    /**
     * @return null|bool
     */
    public function getShouldIgnoreValidation()
    {
        return $this->getDataByKey('should_ignore_validation');
    }
    /**
     * @return null|string
     */
    public function getSuffix()
    {
        return $this->getDataByKey('suffix');
    }
    /**
     * @return null|string
     */
    public function getTelephone()
    {
        return $this->getDataByKey('telephone');
    }
    /**
     * @return null|string
     */
    public function getVatId()
    {
        return $this->getDataByKey('vat_id');
    }
    /**
     * @return null|int
     */
    public function getVatIsValid()
    {
        return $this->getDataByKey('vat_is_valid');
    }
    /**
     * @return null|string
     */
    public function getVatRequestDate()
    {
        return $this->getDataByKey('vat_request_date');
    }
    /**
     * @return null|string
     */
    public function getVatRequestId()
    {
        return $this->getDataByKey('vat_request_id');
    }
    /**
     * @return null|int
     */
    public function getVatRequestSuccess()
    {
        return $this->getDataByKey('vat_request_success');
    }
}
