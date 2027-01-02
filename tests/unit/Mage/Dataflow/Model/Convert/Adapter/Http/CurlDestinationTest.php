<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Dataflow\Model\Convert\Adapter\Http;

use PHPUnit\Framework\Attributes\DataProvider;
use Iterator;
use Mage;
use Mage_Dataflow_Model_Convert_Adapter_Http_Curl as Subject;
use Mage_Dataflow_Model_Convert_Exception;
use OpenMage\Tests\Unit\OpenMageTest;
use Override;
use Varien_Http_Adapter_Curl;

/**
 * The Dataflow curl adapter refuses loopback, link-local and other restricted destinations,
 * optionally private ones, and pins curl to the checked address (GHSA-989j-pjxc-9hgp). Hosts
 * that curl would rewrite before it looks up the pin are refused, and a response from any other
 * address than the checked one is discarded.
 */
final class CurlDestinationTest extends OpenMageTest
{
    private CurlDestinationTestFixture $subject;

    private string $originalAllowedPrefixes;

    private string $originalAllowPrivateNetwork;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = new CurlDestinationTestFixture();
        $this->subject->dns = [
            'feeds.example' => ['93.184.216.34'],
            'feeds6.example' => ['2606:2800:220:1:248:1893:25c8:1946'],
            'lan.example' => ['192.168.10.5'],
            'metadata.example' => ['169.254.169.254'],
            'mixed.example' => ['93.184.216.34', '127.0.0.1'],
        ];
        $this->originalAllowedPrefixes = (string) Mage::getStoreConfig(Subject::XML_PATH_ALLOWED_URL_PREFIXES);
        $this->originalAllowPrivateNetwork = (string) Mage::getStoreConfig(Subject::XML_PATH_ALLOW_PRIVATE_NETWORK);
        $this->setConfig(Subject::XML_PATH_ALLOWED_URL_PREFIXES, '');
        $this->setConfig(Subject::XML_PATH_ALLOW_PRIVATE_NETWORK, '1');
    }

    protected function tearDown(): void
    {
        $this->setConfig(Subject::XML_PATH_ALLOWED_URL_PREFIXES, $this->originalAllowedPrefixes);
        $this->setConfig(Subject::XML_PATH_ALLOW_PRIVATE_NETWORK, $this->originalAllowPrivateNetwork);
        parent::tearDown();
    }

    public function testPrivateNetworkIsAllowedByDefault(): void
    {
        self::assertSame('1', (string) Mage::getConfig()?->getNode('default/' . Subject::XML_PATH_ALLOW_PRIVATE_NETWORK));
    }

    #[DataProvider('provideRestrictedDestinations')]
    public function testRefusesRestrictedAddresses(string $uri): void
    {
        $this->expectException(Mage_Dataflow_Model_Convert_Exception::class);
        $this->expectExceptionMessage('network address that may not be fetched');

        $this->subject->restrictDestinationWrapper(new Varien_Http_Adapter_Curl(), $uri);
    }

    public static function provideRestrictedDestinations(): Iterator
    {
        yield 'loopback' => ['http://127.0.0.1:9200/_cat/indices'];
        yield 'cloud metadata' => ['http://169.254.169.254/latest/meta-data/'];
        yield 'unspecified' => ['http://0.0.0.0/'];
        yield 'IPv6 loopback' => ['http://[::1]/'];
        yield 'IPv4-mapped IPv6 loopback' => ['http://[::ffff:127.0.0.1]/'];
        yield 'host name resolving to metadata' => ['https://metadata.example/latest/meta-data/'];
        yield 'host name with one restricted address' => ['https://mixed.example/export.csv'];
    }

    public function testRefusesUnresolvableHost(): void
    {
        $this->expectException(Mage_Dataflow_Model_Convert_Exception::class);
        $this->expectExceptionMessage('cannot be resolved');

        $this->subject->restrictDestinationWrapper(new Varien_Http_Adapter_Curl(), 'https://unknown.example/export.csv');
    }

    public function testAllowsPrivateAddressWhenPrivateNetworkIsAllowed(): void
    {
        $http = new Varien_Http_Adapter_Curl();

        $url = $this->subject->restrictDestinationWrapper($http, 'http://lan.example:8080/export.csv');

        self::assertSame('http://lan.example:8080/export.csv', $url);
        self::assertSame(['lan.example:8080:192.168.10.5'], $this->getCurlOptions($http)[CURLOPT_RESOLVE]);
        self::assertSame(
            'http://192.168.10.5/export.csv',
            $this->subject->restrictDestinationWrapper(new Varien_Http_Adapter_Curl(), 'http://192.168.10.5/export.csv'),
        );
    }

    #[DataProvider('providePrivateDestinations')]
    public function testRefusesPrivateAddressWhenPrivateNetworkIsNotAllowed(string $uri): void
    {
        $this->setConfig(Subject::XML_PATH_ALLOW_PRIVATE_NETWORK, '0');

        $this->expectException(Mage_Dataflow_Model_Convert_Exception::class);
        $this->expectExceptionMessage('private network address');

        $this->subject->restrictDestinationWrapper(new Varien_Http_Adapter_Curl(), $uri);
    }

    public static function providePrivateDestinations(): Iterator
    {
        yield 'RFC 1918 literal' => ['http://10.1.2.3/export.csv'];
        yield 'host name on a LAN' => ['http://lan.example/export.csv'];
        yield 'unique local IPv6' => ['http://[fd12:3456:789a::1]/export.csv'];
    }

    public function testPinsTheCheckedAddressAndDoesNotFollowRedirects(): void
    {
        $http = new Varien_Http_Adapter_Curl();

        $url = $this->subject->restrictDestinationWrapper($http, 'https://Feeds.Example/exports/products.csv?format=csv#top');

        self::assertSame('https://feeds.example/exports/products.csv?format=csv', $url);
        $options = $this->getCurlOptions($http);
        self::assertSame(['feeds.example:443:93.184.216.34'], $options[CURLOPT_RESOLVE]);
        self::assertFalse($options[CURLOPT_FOLLOWLOCATION]);
        self::assertSame('93.184.216.34', $this->subject->getCheckedAddress());
    }

    /**
     * A proxy resolves the host itself, so a fetch that is checked does not use one, whether it is set on the
     * curl handle or in the environment (an empty CURLOPT_PROXY makes curl ignore http_proxy and the like)
     */
    public function testCheckedFetchDoesNotUseAProxy(): void
    {
        $http = new Varien_Http_Adapter_Curl();
        $http->addOption(CURLOPT_PROXY, 'http://proxy.example:3128');

        $this->subject->restrictDestinationWrapper($http, 'https://feeds.example/export.csv');

        self::assertSame('', $this->getCurlOptions($http)[CURLOPT_PROXY]);
    }

    public function testPinsIpv6AddressInBrackets(): void
    {
        $http = new Varien_Http_Adapter_Curl();

        $this->subject->restrictDestinationWrapper($http, 'http://feeds6.example/products.csv');

        self::assertSame(
            ['feeds6.example:80:[2606:2800:220:1:248:1893:25c8:1946]'],
            $this->getCurlOptions($http)[CURLOPT_RESOLVE],
        );
    }

    public function testKeepsCredentialsAndDoesNotPinAnAddressLiteral(): void
    {
        $http = new Varien_Http_Adapter_Curl();

        $url = $this->subject->restrictDestinationWrapper($http, 'http://user:secret@93.184.216.34/export.csv');

        self::assertSame('http://user:secret@93.184.216.34/export.csv', $url);
        self::assertArrayNotHasKey(CURLOPT_RESOLVE, $this->getCurlOptions($http));
    }

    public function testAllowedUrlPrefixIsExemptFromTheAddressCheck(): void
    {
        $this->setConfig(Subject::XML_PATH_ALLOWED_URL_PREFIXES, 'http://127.0.0.1:8080/exports/');
        $http = new Varien_Http_Adapter_Curl();
        $http->addOption(CURLOPT_PROXY, 'http://proxy.example:3128');

        $url = $this->subject->restrictDestinationWrapper($http, 'http://127.0.0.1:8080/exports/products.csv');

        self::assertSame('http://127.0.0.1:8080/exports/products.csv', $url);
        $options = $this->getCurlOptions($http);
        self::assertArrayNotHasKey(CURLOPT_RESOLVE, $options);
        if (defined('CURLOPT_PREREQFUNCTION')) {
            self::assertArrayNotHasKey(constant('CURLOPT_PREREQFUNCTION'), $options);
        }

        // a store that reaches the internet through a proxy lists its feed URLs here, so the proxy is kept
        self::assertSame('http://proxy.example:3128', $options[CURLOPT_PROXY]);
        self::assertNull($this->subject->getCheckedAddress());
    }

    /**
     * Under an allowed prefix the response is kept whatever address curl connected to, for example a proxy's
     */
    public function testLoadKeepsTheResponseUnderAnAllowedUrlPrefix(): void
    {
        $this->setConfig(Subject::XML_PATH_ALLOWED_URL_PREFIXES, 'http://feeds.example/exports/');
        $this->subject->httpAdapter = $this->createRespondingAdapter('10.0.0.8', "HTTP/1.1 200 OK\r\n\r\nsku,name");
        $this->subject->setVar('uri', 'http://feeds.example/exports/products.csv');

        $this->subject->load();

        self::assertSame('sku,name', $this->subject->getData());
    }

    /**
     * The same response is discarded when the URL is not under an allowed prefix
     */
    public function testLoadDiscardsTheResponseOfAnUnexpectedAddressWithoutAPrefix(): void
    {
        $this->subject->httpAdapter = $this->createRespondingAdapter('10.0.0.8', "HTTP/1.1 200 OK\r\n\r\nsku,name");
        $this->subject->setVar('uri', 'http://feeds.example/exports/products.csv');

        try {
            $this->subject->load();
            self::fail('Expected the response to be discarded');
        } catch (Mage_Dataflow_Model_Convert_Exception $mageDataflowModelConvertException) {
            self::assertStringContainsString(
                "The 'uri' parameter host was reached at 10.0.0.8 instead of the checked address 93.184.216.34",
                $mageDataflowModelConvertException->getMessage(),
            );
        }

        self::assertNull($this->subject->getData());
    }

    #[DataProvider('provideHostsCurlRewrites')]
    public function testRefusesHostsCurlRewritesBeforeLookingUpThePin(string $uri): void
    {
        // the name as written resolves to a public address, the name curl derives from it does not
        $this->subject->dns["\u{FF58}.example.test"] = ['2606:2800:220:1:248:1893:25c8:1946'];
        $this->subject->dns["\u{FF4C}\u{FF4F}\u{FF43}\u{FF41}\u{FF4C}\u{FF48}\u{FF4F}\u{FF53}\u{FF54}"] = ['93.184.216.34'];
        $this->subject->dns["e\u{301}xample.com"] = ['93.184.216.34'];
        $this->subject->dns['0x7f.1'] = ['93.184.216.34'];

        $this->expectException(Mage_Dataflow_Model_Convert_Exception::class);
        $this->expectExceptionMessage("The 'uri' parameter host must be an IP address or an ASCII host name.");

        $this->subject->restrictDestinationWrapper(new Varien_Http_Adapter_Curl(), $uri);
    }

    public static function provideHostsCurlRewrites(): Iterator
    {
        yield 'fullwidth label' => ["http://\u{FF58}.example.test:8080/secret"];
        yield 'fullwidth localhost' => ["http://\u{FF4C}\u{FF4F}\u{FF43}\u{FF41}\u{FF4C}\u{FF48}\u{FF4F}\u{FF53}\u{FF54}:9200/"];
        yield 'combining mark' => ["https://e\u{301}xample.com/export.csv"];
        yield 'hexadecimal IPv4' => ['http://0x7f.1/'];
        yield 'decimal IPv4' => ['http://2130706433/'];
    }

    public function testRefusesHostsCurlRewritesEvenUnderAnAllowedUrlPrefix(): void
    {
        $this->setConfig(Subject::XML_PATH_ALLOWED_URL_PREFIXES, "https://b\u{FC}cher.example/");

        $this->expectException(Mage_Dataflow_Model_Convert_Exception::class);
        $this->expectExceptionMessage('punycode (xn--) form');

        $this->subject->restrictDestinationWrapper(new Varien_Http_Adapter_Curl(), "https://b\u{FC}cher.example/export.csv");
    }

    public function testRequiresThePunycodeFormOfAnInternationalizedName(): void
    {
        $this->subject->dns["b\u{FC}cher.example"] = ['93.184.216.34'];
        $this->subject->dns['xn--bcher-kva.example'] = ['93.184.216.34'];

        try {
            $this->subject->restrictDestinationWrapper(new Varien_Http_Adapter_Curl(), "https://b\u{FC}cher.example/export.csv");
            self::fail('Expected the internationalized form to be refused');
        } catch (Mage_Dataflow_Model_Convert_Exception $mageDataflowModelConvertException) {
            self::assertStringContainsString('punycode (xn--) form', $mageDataflowModelConvertException->getMessage());
        }

        $http = new Varien_Http_Adapter_Curl();
        $url = $this->subject->restrictDestinationWrapper($http, 'https://XN--BCHER-KVA.example/export.csv');

        self::assertSame('https://xn--bcher-kva.example/export.csv', $url);
        self::assertSame(['xn--bcher-kva.example:443:93.184.216.34'], $this->getCurlOptions($http)[CURLOPT_RESOLVE]);
    }

    public function testChecksTheConnectedAddressBeforeTheRequestIsSent(): void
    {
        if (!defined('CURLOPT_PREREQFUNCTION')) {
            self::markTestSkipped('CURLOPT_PREREQFUNCTION needs PHP 8.4 or later');
        }

        $http = new Varien_Http_Adapter_Curl();
        $this->subject->restrictDestinationWrapper($http, 'https://feeds6.example/export.csv');
        $callback = $this->getCurlOptions($http)[constant('CURLOPT_PREREQFUNCTION')];
        self::assertIsCallable($callback);

        $handle = curl_init();
        self::assertSame(
            constant('CURL_PREREQFUNC_OK'),
            $callback($handle, '2606:2800:220:1:248:1893:25c8:1946', '2001:db8::2', 443, 50000),
        );
        self::assertSame(constant('CURL_PREREQFUNC_ABORT'), $callback($handle, '127.0.0.1', '127.0.0.1', 443, 50000));
    }

    /**
     * A proxy forced onto the handle after the destination check connects on the store's behalf, so
     * curl reaches the local listener instead of the pinned address. The same check catches any
     * other way the pin could be left unused.
     */
    public function testLoadDiscardsTheResponseOfAnotherAddressThanTheCheckedOne(): void
    {
        [$server, $port] = $this->listen();
        $this->subject->dns['feeds.example'] = ['93.184.216.34'];
        $this->subject->forcedHttpOptions = [CURLOPT_PROXY => 'http://127.0.0.1:' . $port, CURLOPT_TIMEOUT_MS => 2000];
        $this->subject->setVar('uri', 'http://feeds.example/export.csv');

        try {
            $this->subject->load();
            self::fail('Expected the response to be discarded');
        } catch (Mage_Dataflow_Model_Convert_Exception $mageDataflowModelConvertException) {
            self::assertStringContainsString(
                "The 'uri' parameter host was reached at 127.0.0.1 instead of the checked address 93.184.216.34",
                $mageDataflowModelConvertException->getMessage(),
            );
        } finally {
            fclose($server);
        }

        self::assertNull($this->subject->getData());
    }

    /**
     * The listener accepts the connection but never answers, so the transfer fails after the
     * connected address has passed the check
     */
    public function testLoadAcceptsTheCheckedAddress(): void
    {
        [$server, $port] = $this->listen();
        $this->subject->allowAnyAddress = true;
        $this->subject->dns['feeds.example'] = ['127.0.0.1'];
        $this->subject->httpOptions = [CURLOPT_PROXY => '', CURLOPT_TIMEOUT_MS => 300];
        $this->subject->setVar('uri', 'http://feeds.example:' . $port . '/export.csv');

        try {
            $this->subject->load();
            self::fail('Expected the transfer to time out');
        } catch (Mage_Dataflow_Model_Convert_Exception $mageDataflowModelConvertException) {
            self::assertStringStartsWith(
                "The 'uri' parameter could not be fetched:",
                $mageDataflowModelConvertException->getMessage(),
            );
        } finally {
            fclose($server);
        }
    }

    /**
     * A curl adapter that never runs the transfer and reports $response as received from $connectedAddress
     */
    private function createRespondingAdapter(string $connectedAddress, string $response): Varien_Http_Adapter_Curl
    {
        return new class ($connectedAddress, $response) extends Varien_Http_Adapter_Curl {
            public function __construct(private readonly string $connectedAddress, private readonly string $response) {}

            /**
             * @return string
             */
            #[Override]
            public function read()
            {
                return $this->response;
            }

            #[Override]
            public function getInfo($opt = 0)
            {
                return $opt === CURLINFO_PRIMARY_IP ? $this->connectedAddress : null;
            }

            #[Override]
            public function getError()
            {
                return '';
            }
        };
    }

    /**
     * @return array{0: resource, 1: int}
     */
    private function listen(): array
    {
        $server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
        if ($server === false) {
            self::markTestSkipped('Cannot listen on 127.0.0.1: ' . $errstr);
        }

        $name = (string) stream_socket_get_name($server, false);

        return [$server, (int) substr($name, (int) strrpos($name, ':') + 1)];
    }

    private function setConfig(string $path, string $value): void
    {
        Mage::app()->getStore()->setConfig($path, $value);
    }

    /**
     * @return array<int, mixed>
     */
    private function getCurlOptions(Varien_Http_Adapter_Curl $http): array
    {
        return (fn(): array => $this->_options)->call($http);
    }
}
