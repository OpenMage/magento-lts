<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */

/**
 * Core data helper
 *
 * @package    Mage_Core
 */
class Mage_Core_Helper_Translate extends Mage_Core_Helper_Abstract
{
    protected $_moduleName = 'Mage_Core';

    /**
     * Save translation data to database for the area of the current request
     *
     * The area decides which inline translation switch allows the write ("Enabled for Admin" or "Enabled for
     * Frontend"), so it is never taken from the caller: admin requests write admin translations and every other
     * request writes storefront translations.
     *
     * @param  array       $translate
     * @param  null|string $area       Ignored: the area follows the current store
     * @param  string      $returnType
     * @return bool|string
     * @phpstan-return ($returnType is 'json' ? string : bool)
     */
    public function apply($translate, $area, $returnType = 'json')
    {
        try {
            Mage::getDesign()->setArea($this->getAreaForCurrentStore());

            Mage::getModel('core/translate_inline')->processAjaxPost($translate);
            return $returnType == 'json' ? Mage::helper('core')->jsonEncode(['success' => true]) : true;
        } catch (Mage_Core_Exception $exception) {
            $message = $exception->getMessage();
        } catch (Exception $exception) {
            Mage::logException($exception);
            $message = $this->__('The translation could not be saved.');
        }

        return $returnType == 'json'
            ? Mage::helper('core')->jsonEncode(['error' => true, 'message' => $message])
            : false;
    }

    /**
     * Design area whose inline translation switch applies to the current store
     */
    protected function getAreaForCurrentStore(): string
    {
        return Mage::app()->getStore()->isAdmin()
            ? Mage_Core_Model_App_Area::AREA_ADMINHTML
            : Mage_Core_Model_App_Area::AREA_FRONTEND;
    }
}
