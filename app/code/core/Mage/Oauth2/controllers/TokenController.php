<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Oauth2
 */

declare(strict_types=1);

/**
 * OAuth 2.0 token endpoint: POST /oauth2/token
 *
 * @package    Mage_Oauth2
 */
class Mage_Oauth2_TokenController extends Mage_Core_Controller_Front_Action
{
    /**
     * No session or cookies: the endpoint is called by API clients, not browsers
     *
     * @inheritDoc
     */
    #[Override]
    public function preDispatch()
    {
        $this->setFlag('', self::FLAG_NO_START_SESSION, 1);
        $this->setFlag('', self::FLAG_NO_CHECK_INSTALLATION, 1);
        $this->setFlag('', self::FLAG_NO_COOKIES_REDIRECT, 0);
        $this->setFlag('', self::FLAG_NO_PRE_DISPATCH, 1);

        return parent::preDispatch();
    }

    public function indexAction(): void
    {
        /** @var Mage_Oauth2_Model_Server $server */
        $server = Mage::getModel('oauth2/server');
        $response = $this->getResponse();

        try {
            $body = $server->issueToken($this->getRequest());
            $status = 200;
        } catch (Mage_Oauth2_Exception $exception) {
            $body = ['error' => $exception->getError(), 'error_description' => $exception->getMessage()];
            $status = $exception->getHttpStatus();
            if ($status === 401 && $server->usedBasicAuth()) {
                $response->setHeader('WWW-Authenticate', 'Basic realm="oauth2"', true);
            }
        } catch (Throwable $throwable) {
            Mage::logException($throwable);
            $body = [
                'error' => Mage_Oauth2_Exception::SERVER_ERROR,
                'error_description' => $this->__('An error occurred while issuing the access token.'),
            ];
            $status = 500;
        }

        $response->setHttpResponseCode($status)
            ->setHeader('Content-Type', 'application/json; charset=UTF-8', true)
            ->setHeader('Cache-Control', 'no-store', true)
            ->setHeader('Pragma', 'no-cache', true)
            ->setBody(Mage::helper('core')->jsonEncode($body));
    }
}
