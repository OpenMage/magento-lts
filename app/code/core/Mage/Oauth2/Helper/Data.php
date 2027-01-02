<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Oauth2
 */

declare(strict_types=1);

/**
 * @package    Mage_Oauth2
 */
class Mage_Oauth2_Helper_Data extends Mage_Core_Helper_Abstract
{
    public const XML_PATH_TOKEN_LIFETIME = 'oauth2/token/lifetime';

    public const DEFAULT_TOKEN_LIFETIME_HOURS = 4;

    public const MAX_TOKEN_LIFETIME_HOURS = 720;

    protected $_moduleName = 'Mage_Oauth2';

    /**
     * Client secrets and access tokens: 256 bits from the CSPRNG, base64url without padding
     */
    public function generateSecret(): string
    {
        return rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
    }

    public function generateClientId(): string
    {
        return bin2hex(random_bytes(16));
    }

    /**
     * Secrets and tokens are 256-bit random values, so a fast hash is enough; a slow password hash
     * would only add CPU cost per request without making them harder to guess.
     */
    public function hash(#[SensitiveParameter] string $secret): string
    {
        return hash('sha256', $secret);
    }

    public function getTokenLifetime(): int
    {
        $hours = (int) Mage::getStoreConfig(self::XML_PATH_TOKEN_LIFETIME);

        if ($hours <= 0) {
            $hours = self::DEFAULT_TOKEN_LIFETIME_HOURS;
        }

        return min($hours, self::MAX_TOKEN_LIFETIME_HOURS) * 3600;
    }

    /**
     * Bearer credentials travel in plain text, so they are refused outside HTTPS except in developer mode
     */
    public function isTransportAllowed(): bool
    {
        return Mage::getIsDeveloperMode() || Mage::app()->isCurrentlySecure();
    }
}
