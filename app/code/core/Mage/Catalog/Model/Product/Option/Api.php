<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */

/**
 * Catalog product options api
 *
 * @package    Mage_Catalog
 */
class Mage_Catalog_Model_Product_Option_Api extends Mage_Catalog_Model_Api_Resource
{
    /**
     * Fields taken from additional_fields for options that are not of a select type
     *
     * Other keys are ignored: copying every key let a caller set any option data, such as a values list with
     * the ids of another product's option values.
     *
     * @var string[]
     */
    protected $_optionAdditionalFields = [
        'price',
        'price_type',
        'sku',
        'max_characters',
        'file_extension',
        'image_size_x',
        'image_size_y',
    ];

    /**
     * Add custom option to product
     *
     * @param  string          $productId
     * @param  array           $data
     * @param  null|int|string $store
     * @return bool            $isAdded
     */
    public function add($productId, $data, $store = null)
    {
        $product = $this->_getProduct($productId, $store);
        if (!(is_array($data['additional_fields']) && count($data['additional_fields']))) {
            $this->_fault('invalid_data');
        }

        if (!$this->_isTypeAllowed($data['type'])) {
            $this->_fault('invalid_type');
        }

        // Drop the ids from the rows as sent, so that select rows are added as new values rather than keyed by
        // their value_id, and again from the prepared data, which is what the option model saves.
        $data = $this->_removeExistingIds($data);
        $this->_prepareAdditionalFields(
            $data,
            $product->getOptionInstance()->getGroupByType($data['type']),
        );
        $data = $this->_removeExistingIds($data);
        $this->_saveProductCustomOption($product, $data);
        return true;
    }

    /**
     * Remove the ids that would make add() save over an existing option or option value
     *
     * The option model updates (or with is_delete, deletes) the option or value an id names, whichever
     * product it belongs to, so add() would change another product's options. The ids are dropped rather
     * than refused because info() returns value_id for each row, so copying an option to another product
     * sends them.
     *
     * @param  array<string, mixed> $data
     * @return array<string, mixed>
     */
    protected function _removeExistingIds(array $data)
    {
        unset($data['option_id']);
        foreach (['additional_fields', 'values'] as $rowsKey) {
            if (!isset($data[$rowsKey])) {
                continue;
            }

            if (!is_array($data[$rowsKey])) {
                continue;
            }

            foreach ($data[$rowsKey] as $index => $row) {
                if (is_array($row)) {
                    unset($row['option_id'], $row['option_type_id'], $row['value_id']);
                    $data[$rowsKey][$index] = $row;
                }
            }
        }

        return $data;
    }

    /**
     * Update product custom option data
     *
     * @param  string          $optionId
     * @param  array           $data
     * @param  null|int|string $store
     * @return bool
     */
    public function update($optionId, $data, $store = null)
    {
        /** @var Mage_Catalog_Model_Product_Option $option */
        $option = Mage::getModel('catalog/product_option')->load($optionId);
        if (!$option->getId()) {
            $this->_fault('option_not_exists');
        }

        $product = $this->_getProduct($option->getProductId(), $store);
        $option = $product->getOptionById($optionId);
        if (isset($data['type']) && !$this->_isTypeAllowed($data['type'])) {
            $this->_fault('invalid_type');
        }

        if (isset($data['additional_fields'])) {
            $this->_prepareAdditionalFields(
                $data,
                $option->getGroupByType(),
            );
        }

        foreach ($option->getValues() as $valueId => $value) {
            if (isset($data['values'][$valueId])) {
                $data['values'][$valueId] = array_merge($value->getData(), $data['values'][$valueId]);
            }
        }

        $data = array_merge($option->getData(), $data);
        $this->_saveProductCustomOption($product, $data);
        return true;
    }

    /**
     * Prepare custom option data for saving by model. Used for custom option add and update
     *
     * @param array  $data
     * @param string $groupType
     */
    protected function _prepareAdditionalFields(&$data, $groupType)
    {
        if (is_array($data['additional_fields'])) {
            if ($groupType != Mage_Catalog_Model_Product_Option::OPTION_GROUP_SELECT) {
                // reset can be used as there should be the only
                // element in 'additional_fields' for options of all types except those from Select group
                $field = reset($data['additional_fields']);
                if (!(is_array($field) && count($field))) {
                    $this->_fault('invalid_data');
                } else {
                    foreach (array_intersect_key($field, array_flip($this->_optionAdditionalFields)) as $key => $value) {
                        $data[$key] = $value;
                    }
                }
            } else {
                // convert Select rows array to appropriate format for saving in the model
                foreach ($data['additional_fields'] as $row) {
                    if (!(is_array($row) && count($row))) {
                        $this->_fault('invalid_data');
                    } else {
                        foreach ($row as $key => $value) {
                            $row[$key] = Mage::helper('catalog')->stripTags($value);
                        }

                        if (!empty($row['value_id'])) {
                            // map 'value_id' to 'option_type_id'
                            $row['option_type_id'] = $row['value_id'];
                            unset($row['value_id']);
                            $data['values'][$row['option_type_id']] = $row;
                        } else {
                            $data['values'][] = $row;
                        }
                    }
                }
            }
        }

        unset($data['additional_fields']);
    }

    /**
     * Save product custom option data. Used for custom option add and update.
     *
     * @param Mage_Catalog_Model_Product $product
     * @param array                      $data
     */
    protected function _saveProductCustomOption($product, $data)
    {
        foreach ($data as $key => $value) {
            if (is_string($value)) {
                $data[$key] = Mage::helper('catalog')->stripTags($value);
            }
        }

        try {
            if (!$product->getOptionsReadonly()) {
                $product
                    ->getOptionInstance()
                    ->setOptions([$data]);

                $product->setHasOptions(true);

                // Observers read form fields of the admin product form from the request. The request carries
                // none, so that they cannot be taken from the HTTP request of the API call.
                Mage::dispatchEvent(
                    'catalog_product_prepare_save',
                    ['product' => $product, 'request' => new Mage_Catalog_Model_Product_Option_Api_Request()],
                );

                $product->save();
            }
        } catch (Exception $exception) {
            $this->_fault('save_option_error', $exception->getMessage());
        }
    }

    /**
     * Read list of possible custom option types from module config
     *
     * @return array
     */
    public function types()
    {
        $path = Mage_Adminhtml_Model_System_Config_Source_Product_Options_Type::PRODUCT_OPTIONS_GROUPS_PATH;
        $types = [];
        foreach (Mage::getConfig()->getNode($path)->children() as $group) {
            $groupTypes = Mage::getConfig()->getNode($path . '/' . $group->getName() . '/types')->children();
            /** @var Mage_Core_Model_Config_Element $type */
            foreach ($groupTypes as $type) {
                $labelPath = $path . '/' . $group->getName() . '/types/' . $type->getName() . '/label';
                $types[] = [
                    'label' => (string) Mage::getConfig()->getNode($labelPath),
                    'value' => $type->getName(),
                ];
            }
        }

        return $types;
    }

    /**
     * Get full information about custom option in product
     *
     * @param  int|string           $optionId
     * @param  null|int|string      $store
     * @return array<string, mixed>
     */
    public function info($optionId, $store = null)
    {
        /** @var Mage_Catalog_Model_Product_Option $option */
        $option = Mage::getModel('catalog/product_option')->load($optionId);
        if (!$option->getId()) {
            $this->_fault('option_not_exists');
        }

        $product = $this->_getProduct($option->getProductId(), $store);
        $option = $product->getOptionById($optionId);
        $result = [
            'title' => $option->getTitle(),
            'type' => $option->getType(),
            'is_require' => $option->getIsRequire(),
            'sort_order' => $option->getSortOrder(),
            // additional_fields should be two-dimensional array for all option types
            'additional_fields' => [
                [
                    'price' => $option->getPrice(),
                    'price_type' => $option->getPriceType(),
                    'sku' => $option->getSku(),
                ],
            ],
        ];
        // Set additional fields to each type group
        switch ($option->getGroupByType()) {
            case Mage_Catalog_Model_Product_Option::OPTION_GROUP_TEXT:
                $result['additional_fields'][0]['max_characters'] = $option->getMaxCharacters();
                break;
            case Mage_Catalog_Model_Product_Option::OPTION_GROUP_FILE:
                $result['additional_fields'][0]['file_extension'] = $option->getFileExtension();
                $result['additional_fields'][0]['image_size_x'] = $option->getImageSizeX();
                $result['additional_fields'][0]['image_size_y'] = $option->getImageSizeY();
                break;
            case Mage_Catalog_Model_Product_Option::OPTION_GROUP_SELECT:
                $result['additional_fields'] = [];
                foreach ($option->getValuesCollection() as $value) {
                    $result['additional_fields'][] = [
                        'value_id' => $value->getId(),
                        'title' => $value->getTitle(),
                        'price' => $value->getPrice(),
                        'price_type' => $value->getPriceType(),
                        'sku' => $value->getSku(),
                        'sort_order' => $value->getSortOrder(),
                    ];
                }

                break;
            default:
                break;
        }

        return $result;
    }

    /**
     * Retrieve list of product custom options
     *
     * @param  string          $productId
     * @param  null|int|string $store
     * @return array
     */
    public function items($productId, $store = null)
    {
        $result = [];
        $product = $this->_getProduct($productId, $store);
        /** @var Mage_Catalog_Model_Product_Option $option */
        foreach ($product->getProductOptionsCollection() as $option) {
            $result[] = [
                'option_id' => $option->getId(),
                'title' => $option->getTitle(),
                'type' => $option->getType(),
                'is_require' => $option->getIsRequire(),
                'sort_order' => $option->getSortOrder(),
            ];
        }

        return $result;
    }

    /**
     * Remove product custom option
     *
     * @param  string $optionId
     * @return bool
     */
    public function remove($optionId)
    {
        /** @var Mage_Catalog_Model_Product_Option $option */
        $option = Mage::getModel('catalog/product_option')->load($optionId);
        if (!$option->getId()) {
            $this->_fault('option_not_exists');
        }

        try {
            $option->getValueInstance()->deleteValue($optionId);
            $option->deletePrices($optionId);
            $option->deleteTitles($optionId);
            $option->delete();
        } catch (Exception) {
            $this->_fault('delete_option_error');
        }

        return true;
    }

    /**
     * Check is type in allowed set
     *
     * @param  string $type
     * @return bool
     */
    protected function _isTypeAllowed($type)
    {
        /** @var Mage_Catalog_Model_Product_Option $option */
        $option = Mage::getModel('catalog/product_option');
        return $option->isConfiguredType($type);
    }
}
