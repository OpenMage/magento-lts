<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Oauth2
 */

declare(strict_types=1);

/**
 * Token endpoint error response (RFC 6749, section 5.2)
 *
 * @package    Mage_Oauth2
 */
class Mage_Oauth2_Exception extends Mage_Core_Exception
{
    public const INVALID_REQUEST = 'invalid_request';

    public const INVALID_CLIENT = 'invalid_client';

    public const UNAUTHORIZED_CLIENT = 'unauthorized_client';

    public const UNSUPPORTED_GRANT_TYPE = 'unsupported_grant_type';

    public const INVALID_SCOPE = 'invalid_scope';

    public const SERVER_ERROR = 'server_error';

    protected string $_error;

    protected int $_httpStatus;

    public function __construct(string $error, string $description, int $httpStatus = 400)
    {
        parent::__construct($description);
        $this->_error = $error;
        $this->_httpStatus = $httpStatus;
    }

    public function getError(): string
    {
        return $this->_error;
    }

    public function getHttpStatus(): int
    {
        return $this->_httpStatus;
    }
}
