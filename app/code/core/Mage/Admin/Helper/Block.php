<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Admin
 */

use Monolog\Level;

/**
 * Admin Block Helper
 *
 * @package    Mage_Admin
 */
class Mage_Admin_Helper_Block
{
    /**
     * Types cache
     *
     * @var array
     */
    protected $_allowedTypes;

    /**
     * Result of isTypeDisallowed(), by block type
     *
     * @var array<string, bool>
     */
    protected $_disallowedTypes = [];

    public function __construct()
    {
        $this->_allowedTypes = Mage::getResourceModel('admin/block')->getAllowedTypes();
    }

    /**
     * Whether the {{block}} directive may create a block of this type
     *
     * The type must be on the allow-list exactly as written, and its class must not be denied (see
     * isTypeDisallowed()). The class is checked when the block is about to be created, not only when
     * the allow-list row is saved, because a rewrite or an extension can change the class later.
     *
     * @param  string $type
     * @return bool
     */
    public function isTypeAllowed($type)
    {
        if (!is_string($type) || !isset($this->_allowedTypes[$type])) {
            return false;
        }

        if ($this->isTypeDisallowed($type)) {
            Mage::log(
                sprintf('Security problem: block type %s is allowed, but resolves to a block that may not be used in content.', $type),
                Level::Warning,
            );
            return false;
        }

        return true;
    }

    /**
     * Whether a block type may never be allowed, compared on the class it resolves to
     *
     * @see Mage_Admin_Model_Resource_Block::isBlockTypeDisallowed()
     */
    public function isTypeDisallowed(string $type): bool
    {
        return $this->_disallowedTypes[$type] ??= Mage::getResourceModel('admin/block')->isBlockTypeDisallowed($type);
    }

    /**
     *  Get disallowed names for block
     *
     * @return array
     */
    public function getDisallowedBlockNames()
    {
        return Mage::getResourceModel('admin/block')->getDisallowedBlockNames();
    }
}
