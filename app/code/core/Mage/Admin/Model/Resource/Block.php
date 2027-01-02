<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Admin
 */

use Monolog\Level;

/**
 * Class Mage_Admin_Model_Resource_Block
 *
 * @package    Mage_Adminhtml
 */
class Mage_Admin_Model_Resource_Block extends Mage_Core_Model_Resource_Db_Abstract
{
    /**
     * Cache id
     */
    public const CACHE_ID = 'permission_block';

    /**
     * Disallowed names for block
     *
     * @var string[]
     */
    protected $disallowedBlockNames = ['install/end'];

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('admin/permission_block', 'block_id');
    }

    /**
     * Get allowed types
     *
     * @return array
     */
    public function getAllowedTypes()
    {
        $data = Mage::app()->getCacheInstance()->load(self::CACHE_ID);
        if ($data === false) {
            $this->_generateCache();
            $data = Mage::app()->getCacheInstance()->load(self::CACHE_ID);
        }

        return Mage::helper('core')->jsonDecode($data);
    }

    /**
     * Regenerate cache
     * @return void
     */
    protected function _generateCache()
    {
        /** @var Mage_Admin_Model_Resource_Block_Collection $collection */
        $collection = Mage::getResourceModel('admin/block_collection');
        $collection->addFieldToFilter('is_allowed', ['eq' => 1]);

        // filtered here rather than in SQL: the deny list is checked on the class a name resolves to, so
        // rows saved before that check existed (or under another spelling of a denied name) are dropped too
        $data = [];
        foreach ($collection->getColumnValues('block_name') as $blockName) {
            if (!is_string($blockName)) {
                continue;
            }

            if ($this->isBlockTypeDisallowed($blockName)) {
                Mage::log(
                    sprintf(
                        'Security problem: block %s is allowed, but is not a block that templates may create. It is ignored.',
                        preg_replace('/[^-_a-zA-Z0-9\/]/', '?', $blockName),
                    ),
                    Level::Warning,
                );
                continue;
            }

            $data[$blockName] = count($data);
        }

        Mage::app()->saveCache(
            Mage::helper('core')->jsonEncode($data),
            self::CACHE_ID,
            [Mage_Core_Model_Resource_Db_Collection_Abstract::CACHE_TAG],
        );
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

    /**
     *  Get disallowed names for block
     *
     * @return array
     */
    public function getDisallowedBlockNames()
    {
        return $this->disallowedBlockNames;
    }

    /**
     * Whether a block type may never be allowed for the {{block}} directive, whatever the allow-list says
     *
     * The template filter creates the block through Mage_Core_Model_Layout::createBlock(), which resolves
     * the type to a class through the configuration: only the first two "/" segments count, and the
     * group and class parts are matched case-insensitively. Comparing the type as written would let
     * another spelling of a denied type (an extra segment, another case) through, so the type is
     * compared on the class it resolves to:
     * - it must be exactly "group/class" (Mage_Admin_Model_Block::BLOCK_NAME_REGEX);
     * - its class must not be, or extend, the class of a name in getDisallowedBlockNames();
     * - it must be a block that a custom layout update may create: not an admin block and not a class
     *   on the validators/custom_layout/disallowed_block list or a subclass of one (see
     *   Mage_Core_Model_Layout_Validator), a list extensions can add to in their config.xml.
     */
    public function isBlockTypeDisallowed(string $type): bool
    {
        if (preg_match(Mage_Admin_Model_Block::BLOCK_NAME_REGEX, $type) !== 1) {
            return true;
        }

        $className = $this->_resolveBlockClassName($type);
        if ($className === '') {
            return true;
        }

        foreach ($this->getDisallowedBlockNames() as $disallowedBlockName) {
            $disallowedClassName = $this->_resolveBlockClassName((string) $disallowedBlockName);
            if ($disallowedClassName === '') {
                continue;
            }

            if (strcasecmp($className, $disallowedClassName) === 0
                || $this->_isSubclassOf($className, $disallowedClassName)
            ) {
                return true;
            }
        }

        $layoutUpdate = new Varien_Simplexml_Element('<config/>');
        $layoutUpdate->addChild('block')->addAttribute('type', $type);

        return !Mage::getModel('core/layout_validator')->isValid($layoutUpdate);
    }

    /**
     * Resolve a block type to the class name Mage_Core_Model_Layout::createBlock() would instantiate
     */
    protected function _resolveBlockClassName(string $type): string
    {
        try {
            return ltrim((string) Mage::getConfig()?->getBlockClassName($type), '\\');
        } catch (Throwable) {
            return '';
        }
    }

    /**
     * Whether $className extends $parentClassName, autoloading only classes that have a file
     */
    protected function _isSubclassOf(string $className, string $parentClassName): bool
    {
        foreach ([$className, $parentClassName] as $name) {
            if (!class_exists($name, false)
                && (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $name) !== 1 || !is_string(mageFindClassFile($name)))
            ) {
                return false;
            }
        }

        return is_subclass_of($className, $parentClassName);
    }
}
