<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */

use Monolog\Level;

/**
 * @package    Mage_Core
 */
class Mage_Core_Model_Email_Transport extends Zend_Mail_Transport_Sendmail
{
    /**
     * Characters refused in an envelope sender: whitespace and control characters split the value into
     * further sendmail arguments when PHP mail() runs the command through the shell, quotes and backslashes
     * change how the shell parses it.
     */
    public const RETURN_PATH_FORBIDDEN_CHARACTERS = '/[\x00-\x20\x7F"\\\\]/';

    /**
     * Check that an address can be passed to sendmail as the envelope sender (-f)
     */
    public static function isValidReturnPath(mixed $email): bool
    {
        return is_string($email)
            && $email !== ''
            && preg_match(self::RETURN_PATH_FORBIDDEN_CHARACTERS, $email) === 0
            && filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Create a sendmail transport that sets the envelope sender (-f) to the Return-Path email
     *
     * Returns null when no Return-Path is set. An address that fails isValidReturnPath() is never passed
     * to sendmail: the email is then sent without -f and a warning is logged.
     */
    public static function createForReturnPath(mixed $email): ?self
    {
        if ($email === null) {
            return null;
        }

        if (!self::isValidReturnPath($email)) {
            // Logged even when logging is off, so that the misconfiguration is visible.
            // JSON-encoded so that control characters in the value cannot forge log lines.
            $printable = json_encode($email, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
            Mage::log(
                sprintf(
                    'Return-Path email %s is not a valid email address, so the email is sent without setting the envelope sender. Check the store email addresses and the Mail Sending Settings.',
                    $printable === false ? get_debug_type($email) : $printable,
                ),
                Level::Warning,
                forceLog: true,
            );
            return null;
        }

        return new self('-f' . $email);
    }
}
