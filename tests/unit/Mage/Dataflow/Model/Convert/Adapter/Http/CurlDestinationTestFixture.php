<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Dataflow\Model\Convert\Adapter\Http;

use Mage_Core_Helper_Network;
use Mage_Dataflow_Model_Convert_Adapter_Http_Curl;
use Override;
use Varien_Http_Adapter_Curl;

/**
 * Exposes the destination check of the Dataflow curl adapter, resolves host names from $dns
 * instead of DNS, adds $httpOptions to the curl adapter (and $forcedHttpOptions after the
 * destination check, over the options it sets), uses $httpAdapter instead of a new curl adapter
 * when it is set and, with $allowAnyAddress, lets the address check pass every address so that
 * a local listener can stand in for a remote host
 */
final class CurlDestinationTestFixture extends Mage_Dataflow_Model_Convert_Adapter_Http_Curl
{
    /**
     * @var array<string, list<string>>
     */
    public array $dns = [];

    /**
     * @var array<int, mixed>
     */
    public array $httpOptions = [];

    /**
     * @var array<int, mixed>
     */
    public array $forcedHttpOptions = [];

    public ?Varien_Http_Adapter_Curl $httpAdapter = null;

    public bool $allowAnyAddress = false;

    public function restrictDestinationWrapper(Varien_Http_Adapter_Curl $http, string $uri): string
    {
        return $this->_restrictDestination($http, $uri);
    }

    public function getCheckedAddress(): ?string
    {
        return $this->_checkedAddress;
    }

    #[Override]
    protected function _restrictDestination(Varien_Http_Adapter_Curl $http, string $uri): string
    {
        $url = parent::_restrictDestination($http, $uri);
        $http->addOptions($this->forcedHttpOptions);

        return $url;
    }

    /**
     * @return list<string>
     */
    #[Override]
    protected function _resolveHost(string $host): array
    {
        $host = trim($host, '[]');
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return [$host];
        }

        return $this->dns[$host] ?? [];
    }

    #[Override]
    protected function getHttpAdapter(): Varien_Http_Adapter_Curl
    {
        $http = $this->httpAdapter ?? parent::getHttpAdapter();
        $http->addOptions($this->httpOptions);

        return $http;
    }

    #[Override]
    protected function _getNetworkHelper(): Mage_Core_Helper_Network
    {
        if (!$this->allowAnyAddress) {
            return parent::_getNetworkHelper();
        }

        return new class extends Mage_Core_Helper_Network {
            #[Override]
            public function isAddressClassAllowed(string $class, bool $allowPrivateNetwork): bool
            {
                return true;
            }
        };
    }
}
