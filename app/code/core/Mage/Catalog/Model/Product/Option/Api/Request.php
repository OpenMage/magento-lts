<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Catalog
 */

/**
 * Request without client input, passed to the events the custom option API dispatches
 *
 * The custom option API dispatches catalog_product_prepare_save, whose observers read form fields from the
 * request, such as the downloadable links or bundle options of the admin product form. A
 * Mage_Core_Controller_Request_Http reads the PHP superglobals, which PHP fills from the HTTP request that
 * carried the API call. This request has no POST, query or cookie data, header or body: it returns only
 * the values set on it.
 *
 * @package    Mage_Catalog
 */
class Mage_Catalog_Model_Product_Option_Api_Request extends Mage_Core_Controller_Request_Http
{
    /**
     * POST data set with setPost()
     *
     * @var array<mixed>
     */
    protected $_post = [];

    /**
     * Query, POST and cookie data are never read, only the parameters set on the request
     *
     * @return array{}
     */
    #[Override]
    public function getParamSources()
    {
        return [];
    }

    /**
     * @param  null|string                                   $key
     * @param  mixed                                         $default
     * @return ($key is null ? array<string, mixed> : mixed)
     */
    #[Override]
    public function getQuery($key = null, $default = null)
    {
        return $key === null ? [] : $default;
    }

    /**
     * @param  null|string                                   $key
     * @param  mixed                                         $default
     * @return ($key is null ? array<string, mixed> : mixed)
     */
    #[Override]
    public function getPost($key = null, $default = null)
    {
        if ($key === null) {
            return $this->_post;
        }

        return $this->_post[$key] ?? $default;
    }

    /**
     * Set POST data on this request only, the $_POST superglobal is not changed
     *
     * @param  array<mixed>|string $key
     * @param  mixed               $value
     * @return $this
     */
    #[Override]
    public function setPost($key, $value = null)
    {
        if (is_array($key)) {
            $this->_post = $key;
        } else {
            $this->_post[$key] = $value;
        }

        return $this;
    }

    /**
     * @param  null|string                                   $key
     * @param  mixed                                         $default
     * @return ($key is null ? array<string, mixed> : mixed)
     */
    #[Override]
    public function getCookie($key = null, $default = null)
    {
        return $key === null ? [] : $default;
    }

    /**
     * @param  string $key
     * @return mixed
     */
    #[Override]
    public function __get($key)
    {
        return $this->_params[$key] ?? null;
    }

    /**
     * @param  string $key
     * @return bool
     */
    #[Override]
    public function __isset($key)
    {
        return isset($this->_params[$key]);
    }

    /**
     * @return false
     */
    #[Override]
    public function getRawBody()
    {
        return false;
    }

    /**
     * @param  string $header
     * @return false
     */
    #[Override]
    public function getHeader($header)
    {
        return false;
    }
}
