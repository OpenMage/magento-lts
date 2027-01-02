<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Admin
 */

use Monolog\Level;

/**
 * Resource model for manipulate system variables
 *
 * @package    Mage_Admin
 */
class Mage_Admin_Model_Resource_Variable extends Mage_Core_Model_Resource_Db_Abstract
{
    public const CACHE_ID = 'permission_variable';

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('admin/permission_variable', 'variable_id');
    }

    /**
     * @return void
     */
    protected function _generateCache()
    {
        /** @var Mage_Admin_Model_Resource_Variable_Collection $collection */
        $collection = Mage::getResourceModel('admin/variable_collection');
        $collection->addFieldToFilter('is_allowed', ['eq' => 1]);

        $data = $this->filterAllowedPaths($collection->getColumnValues('variable_name'));

        Mage::app()->saveCache(
            Mage::helper('core')->jsonEncode($data),
            self::CACHE_ID,
            [Mage_Core_Model_Resource_Db_Collection_Abstract::CACHE_TAG],
        );
    }

    /**
     * Drop the paths that may never be allowed, whatever the allow-list says
     *
     * A path that holds an encrypted value, or a group that contains one, is refused when a row is saved
     * (Mage_Admin_Model_Variable::validate()). Rows saved before that check existed are dropped here and logged.
     *
     * @param  array<mixed>       $variableNames
     * @return array<string, int> allowed path => position
     */
    public function filterAllowedPaths(array $variableNames): array
    {
        /** @var Mage_Adminhtml_Model_Email_PathValidator $pathValidator */
        $pathValidator = Mage::getModel('adminhtml/email_pathValidator');
        $data = [];
        foreach ($variableNames as $variableName) {
            if (!is_string($variableName)) {
                continue;
            }

            if ($pathValidator->isValid($variableName)) {
                Mage::log(
                    sprintf(
                        'Security problem: config path %s is allowed, but holds an encrypted value. It is ignored.',
                        preg_replace('/[^-_a-zA-Z0-9\/]/', '?', $variableName),
                    ),
                    Level::Warning,
                );
                continue;
            }

            $data[$variableName] = count($data);
        }

        return $data;
    }

    /**
     * Get allowed types
     * @return mixed
     */
    public function getAllowedPaths()
    {
        $data = Mage::app()->getCacheInstance()->load(self::CACHE_ID);
        if ($data === false) {
            $this->_generateCache();
            $data = Mage::app()->getCacheInstance()->load(self::CACHE_ID);
        }

        return Mage::helper('core')->jsonDecode($data);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _afterSave(Mage_Core_Model_Abstract $object)
    {
        $this->_generateCache();
        return parent::_afterSave($object);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _afterDelete(Mage_Core_Model_Abstract $object)
    {
        $this->_generateCache();
        return parent::_afterDelete($object);
    }
}
