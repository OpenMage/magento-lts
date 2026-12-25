<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Sales
 */

declare(strict_types=1);

/**
 * @package    Mage_Sales
 */
abstract class Mage_Sales_Block_Order_Email_Items_AbstractDefault extends Mage_Core_Block_Template
{
    /**
     * @return array{options?: array<int, array<string, mixed>>, additional_options?: array<int, array<string, mixed>>, attributes_info?: array<int, array<string, mixed>>}
     */
    abstract public function getItemOptionsData(): array;

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getItemOptions()
    {
        $result = [];
        $options = $this->getItemOptionsData();
        if ($options !== []) {
            if (isset($options['options'])) {
                $result = array_merge($result, $options['options']);
            }

            if (isset($options['additional_options'])) {
                $result = array_merge($result, $options['additional_options']);
            }

            if (isset($options['attributes_info'])) {
                /** @var Mage_Catalog_Helper_Product_Configuration $helper */
                $helper = Mage::helper('catalog/product_configuration');
                $result = array_merge($result, $helper->escapeAttributesInfo($options['attributes_info']));
            }
        }

        return $result;
    }

    /**
     * @param  array{qty: int, title: string, price: float}|string $value
     * @return string
     */
    public function getValueHtml($value)
    {
        if (is_array($value)) {
            return sprintf('%d', $value['qty']) . ' x ' . $this->escapeHtml($value['title']) . ' '
                . $this->getItem()->getOrder()->formatPrice($value['price']);
        }

        return $this->escapeHtml($value);
    }
}
