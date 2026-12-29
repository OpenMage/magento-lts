<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Admin
 */

/**
 * Admin Data Helper
 *
 * @package    Mage_Admin
 */
class Mage_Admin_Helper_Data extends Mage_Core_Helper_Abstract
{
    protected $_moduleName = 'Mage_Admin';

    /**
     * Configuration path to expiration period of reset password link
     */
    public const XML_PATH_ADMIN_RESET_PASSWORD_LINK_EXPIRATION_PERIOD
        = 'default/admin/emails/password_reset_link_expiration_period';

    /**
     * Generate unique token for reset password confirmation link
     *
     * @return string
     */
    public function generateResetPasswordLinkToken()
    {
        return Mage::helper('core')->uniqHash();
    }

    /**
     * Value stored in place of a reset password link token
     *
     * Only the hash of a token is stored, so a token read from the database cannot reset a password.
     */
    public function hashResetPasswordLinkToken(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * Whether a stored value is a reset password link token hash
     *
     * Tokens stored in clear before tokens were hashed are not, and no longer validate.
     */
    public function isResetPasswordLinkTokenHash(mixed $value): bool
    {
        return is_string($value) && strlen($value) === 64 && ctype_xdigit($value);
    }

    /**
     * Retrieve customer reset password link expiration period in days
     *
     * @return int
     */
    public function getResetPasswordLinkExpirationPeriod()
    {
        return (int) Mage::getConfig()->getNode(self::XML_PATH_ADMIN_RESET_PASSWORD_LINK_EXPIRATION_PERIOD);
    }
}
