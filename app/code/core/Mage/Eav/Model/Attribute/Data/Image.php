<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Eav
 */

/**
 * EAV Entity Attribute Image File Data Model
 *
 * @package    Mage_Eav
 */
class Mage_Eav_Model_Attribute_Data_Image extends Mage_Eav_Model_Attribute_Data_File
{
    /**
     * Accepted image types (IMAGETYPE_* as getimagesize() detects them) and the extension a file of the type is
     * stored with
     */
    protected const IMAGE_TYPE_EXTENSIONS = [
        IMAGETYPE_GIF   => 'gif',
        IMAGETYPE_JPEG  => 'jpg',
        IMAGETYPE_PNG   => 'png',
        IMAGETYPE_WEBP  => 'webp',
    ];

    /**
     * Other extensions of JPEG images, which an allow-list may name instead of "jpg"
     */
    protected const JPEG_EXTENSION_ALIASES = ['jpeg', 'jpe'];

    /**
     * Validate file by attribute validate rules
     * Return array of errors
     *
     * @param  array $value
     * @return array
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    #[Override]
    protected function _validateByRules($value)
    {
        $label  = Mage::helper('eav')->__($this->getAttribute()->getStoreLabel());
        $rules  = $this->getAttribute()->getValidateRules();

        $imageProp = @getimagesize($value['tmp_name']);

        if (!$this->isUploadedFile((string) $value['tmp_name']) || !$imageProp) {
            return [
                Mage::helper('eav')->__('"%s" is not a valid file', $label),
            ];
        }

        $storedExtension = self::IMAGE_TYPE_EXTENSIONS[$imageProp[2]] ?? null;
        if ($storedExtension === null) {
            return [
                Mage::helper('eav')->__('"%s" is not a valid image format', $label),
            ];
        }

        // the same extension rules as any file attribute, but the allow-list applies to the extension of the
        // detected image type, which the file is stored with (see getUploadFileName())
        $fileNameErrors = $this->validateFileName((string) $value['name'], $label, $storedExtension);
        if ($fileNameErrors !== []) {
            return $fileNameErrors;
        }

        $errors = [];
        if (!empty($rules['max_file_size'])) {
            $size = $value['size'];
            if ($rules['max_file_size'] < $size) {
                $errors[] = Mage::helper('eav')->__('"%s" exceeds the allowed file size.', $label);
            }
        }

        if (!empty($rules['max_image_width']) && $rules['max_image_width'] < $imageProp[0]) {
            $rule = $rules['max_image_width'];
            $errors[] = Mage::helper('eav')->__('"%s" width exceeds allowed value of %s px.', $label, $rule);
        }

        if (!empty($rules['max_image_heght']) && $rules['max_image_heght'] < $imageProp[1]) {
            $rule = $rules['max_image_heght'];
            $errors[] = Mage::helper('eav')->__('"%s" height exceeds allowed value of %s px.', $label, $rule);
        }

        return $errors;
    }

    /**
     * Whether a "file_extensions" validate rule lists the extension, ignoring letter case
     *
     * A JPEG image is stored as "jpg", so an allow-list that names JPEG by another of its extensions accepts it.
     */
    #[Override]
    protected function isAllowedFileExtension(string $extension, string $allowList): bool
    {
        if (parent::isAllowedFileExtension($extension, $allowList)) {
            return true;
        }

        if (strtolower($extension) !== self::IMAGE_TYPE_EXTENSIONS[IMAGETYPE_JPEG]) {
            return false;
        }

        foreach (self::JPEG_EXTENSION_ALIASES as $alias) {
            if (parent::isAllowedFileExtension($alias, $allowList)) {
                return true;
            }
        }

        return false;
    }

    /**
     * The uploaded name with the extension of the detected image type, so the file is served as that type
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    #[Override]
    protected function getUploadFileName(array $value): string
    {
        $fileName = parent::getUploadFileName($value);
        $imageProp = @getimagesize((string) $value['tmp_name']);
        $extension = $imageProp === false ? null : (self::IMAGE_TYPE_EXTENSIONS[$imageProp[2]] ?? null);
        if ($extension === null) {
            // validation refuses such a file, so it is not stored
            Mage::throwException(Mage::helper('eav')->__('"%s" is not a valid image format', $this->getAttribute()->getStoreLabel()));
        }

        if (pathinfo($fileName, PATHINFO_EXTENSION) === $extension) {
            return $fileName;
        }

        return pathinfo($fileName, PATHINFO_FILENAME) . '.' . $extension;
    }
}
