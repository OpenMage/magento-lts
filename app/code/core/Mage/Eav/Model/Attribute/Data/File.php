<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Eav
 */

/**
 * EAV Entity Attribute File Data Model
 *
 * @package    Mage_Eav
 */
class Mage_Eav_Model_Attribute_Data_File extends Mage_Eav_Model_Attribute_Data_Abstract
{
    /**
     * Validator for check not protected extensions
     *
     * @var Mage_Core_Model_File_Validator_NotProtectedExtension
     */
    protected $_validatorNotProtectedExtensions;

    /**
     * Extract data from request and return value
     *
     * @return array|false|string
     * @SuppressWarnings("PHPMD.Superglobals")
     */
    public function extractValue(Zend_Controller_Request_Http $request)
    {
        if ($this->getIsAjaxRequest()) {
            return false;
        }

        $extend = $this->_getRequestValue($request);

        $attrCode  = $this->getAttribute()->getAttributeCode();
        if ($this->_requestScope) {
            $value  = [];
            if (str_contains($this->_requestScope, '/')) {
                $scopes = explode('/', $this->_requestScope);
                $mainScope  = array_shift($scopes);
            } else {
                $mainScope  = $this->_requestScope;
                $scopes     = [];
            }

            if (!empty($_FILES[$mainScope])) {
                foreach ($_FILES[$mainScope] as $fileKey => $scopeData) {
                    foreach ($scopes as $scopeName) {
                        if (isset($scopeData[$scopeName])) {
                            $scopeData = $scopeData[$scopeName];
                        } else {
                            $scopeData[$scopeName] = [];
                        }
                    }

                    if (isset($scopeData[$attrCode])) {
                        $value[$fileKey] = $scopeData[$attrCode];
                    }
                }
            } else {
                $value = [];
            }
        } elseif (isset($_FILES[$attrCode])) {
            $value = $_FILES[$attrCode];
        } else {
            $value = [];
        }

        if (!empty($extend['delete'])) {
            $value['delete'] = true;
        }

        return $value;
    }

    /**
     * Validate file by attribute validate rules
     * Return array of errors
     *
     * @param  array $value
     * @return array
     */
    protected function _validateByRules($value)
    {
        $label  = $this->getAttribute()->getStoreLabel();
        $rules  = $this->getAttribute()->getValidateRules();

        $errors = $this->validateFileName((string) $value['name'], (string) $label);
        if ($errors !== []) {
            return $errors;
        }

        if (!$this->isUploadedFile((string) $value['tmp_name'])) {
            return [
                Mage::helper('eav')->__('"%s" is not a valid file.', $label),
            ];
        }

        if (!empty($rules['max_file_size'])) {
            $size = $value['size'];
            if ($rules['max_file_size'] < $size) {
                return [
                    Mage::helper('eav')->__('"%s" exceeds the allowed file size.', $label),
                ];
            }
        }

        return [];
    }

    /**
     * Whether the file was uploaded with the request
     */
    protected function isUploadedFile(string $tmpName): bool
    {
        return is_uploaded_file($tmpName);
    }

    /**
     * Check the extensions of an uploaded file name
     *
     * With a "file_extensions" validate rule the extension must be listed, in any letter case. Without one, a
     * name with any active-content extension (Mage_Core_Helper_File::ACTIVE_CONTENT_EXTENSIONS) is refused,
     * since the file is stored under the name it was uploaded with; an attribute that lists such a type
     * explicitly still accepts it. Protected extensions are always refused.
     *
     * @param  null|string  $storedExtension the extension the file is stored with when it is not the extension of
     *                                       its name; the allow-list is checked against it
     * @return list<string> error messages, empty when the name is accepted
     */
    protected function validateFileName(string $fileName, string $label, ?string $storedExtension = null): array
    {
        $rules      = $this->getAttribute()->getValidateRules();
        $extension  = pathinfo($fileName, PATHINFO_EXTENSION);

        if (!empty($rules['file_extensions'])) {
            if (!$this->isAllowedFileExtension($storedExtension ?? $extension, (string) $rules['file_extensions'])) {
                return [
                    Mage::helper('eav')->__('"%s" is not a valid file extension.', $label),
                ];
            }
        } elseif (Mage::helper('core/file')->hasActiveContentExtension($fileName)) {
            return [
                Mage::helper('eav')->__('"%s" is not a valid file extension.', $label),
            ];
        }

        /**
         * Check protected file extension
         */
        /** @var Mage_Core_Model_File_Validator_NotProtectedExtension $validator */
        $validator = Mage::getSingleton('core/file_validator_notProtectedExtension');
        if (!$validator->isValid($extension)) {
            return array_values($validator->getMessages());
        }

        return [];
    }

    /**
     * Whether a "file_extensions" validate rule lists the extension, ignoring letter case
     *
     * @param string $allowList comma-separated extensions
     */
    protected function isAllowedFileExtension(string $extension, string $allowList): bool
    {
        $allowed = array_map(
            static fn(string $allowedExtension): string => strtolower(trim($allowedExtension)),
            explode(',', $allowList),
        );

        return in_array(strtolower($extension), $allowed, true);
    }

    /**
     * The name an uploaded file is stored under, before the uploader makes it unique
     *
     * @param array<string, mixed> $value the uploaded file, as in $_FILES
     */
    protected function getUploadFileName(array $value): string
    {
        return (string) $value['name'];
    }

    /**
     * Validate data
     *
     * @param  array|string        $value
     * @return array|true
     * @throws Mage_Core_Exception
     */
    public function validateValue($value)
    {
        if ($this->getIsAjaxRequest()) {
            return true;
        }

        $errors     = [];
        $attribute  = $this->getAttribute();
        $label      = $attribute->getStoreLabel();

        $toDelete   = !empty($value['delete']);
        $toUpload   = !empty($value['tmp_name']);

        if (!$toUpload && !$toDelete && $this->getEntity()->getData($attribute->getAttributeCode())) {
            return true;
        }

        if (!$attribute->getIsRequired() && !$toUpload) {
            if ($toDelete) {
                $attribute->setAttributeValidationAsPassed();
            }

            return true;
        }

        if ($attribute->getIsRequired() && !$toUpload) {
            $errors[] = Mage::helper('eav')->__('"%s" is a required value.', $label);
        }

        if ($toUpload) {
            $errors = array_merge($errors, $this->_validateByRules($value));
        }

        if (count($errors) == 0) {
            $attribute->setAttributeValidationAsPassed();
            return true;
        }

        return $errors;
    }

    /**
     * Export attribute value to entity model
     *
     * @param  array|string        $value
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function compactValue($value)
    {
        if ($this->getIsAjaxRequest()) {
            return $this;
        }

        $attribute = $this->getAttribute();
        if (!$attribute->isAttributeValidationPassed()) {
            return $this;
        }

        $original  = $this->getEntity()->getData($attribute->getAttributeCode());
        $toDelete  = false;
        if ($original) {
            if (!$attribute->getIsRequired() && !empty($value['delete'])) {
                $toDelete  = true;
            }

            if (!empty($value['tmp_name'])) {
                $toDelete  = true;
            }
        }

        $path   = Mage::getBaseDir('media') . DS . $attribute->getEntity()->getEntityTypeCode();

        // unlink entity file
        if ($toDelete) {
            $this->getEntity()->setData($attribute->getAttributeCode(), '');
            $file = $path . $original;
            $ioFile = new Varien_Io_File();
            if ($ioFile->fileExists($file)) {
                $ioFile->rm($file);
            }
        }

        if (!empty($value['tmp_name'])) {
            try {
                $uploader = new Varien_File_Uploader($value);
                $uploader->setFilesDispersion(true);
                $uploader->setFilenamesCaseSensitivity(false);
                $uploader->setAllowRenameFiles(true);
                $uploader->save($path, $this->getUploadFileName($value));
                $fileName = $uploader->getUploadedFileName();
                $this->getEntity()->setData($attribute->getAttributeCode(), $fileName);
            } catch (Exception $exception) {
                Mage::logException($exception);
            }
        }

        return $this;
    }

    /**
     * Restore attribute value from SESSION to entity model
     *
     * @param  array|string $value
     * @return $this
     */
    public function restoreValue($value)
    {
        return $this;
    }

    /**
     * Return formatted attribute value from entity model
     *
     * @param  string              $format
     * @return array|string
     * @throws Mage_Core_Exception
     */
    public function outputValue($format = Mage_Eav_Model_Attribute_Data::OUTPUT_FORMAT_TEXT)
    {
        $output = '';
        $value  = $this->getEntity()->getData($this->getAttribute()->getAttributeCode());
        if ($value && $format === Mage_Eav_Model_Attribute_Data::OUTPUT_FORMAT_JSON) {
            return [
                'value'     => $value,
                'url_key'   => Mage::helper('core')->urlEncode($value),
            ];
        }

        return $output;
    }
}
