<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Helper;

use Iterator;
use Mage;
use Mage_Core_Helper_Network as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class NetworkTest extends OpenMageTest
{
    /**
     * @dataProvider provideAddresses
     * @group Helper
     */
    public function testGetAddressClass(string $address, string $expected): void
    {
        self::assertSame($expected, $this->getSubject()->getAddressClass($address));
    }

    public static function provideAddresses(): Iterator
    {
        yield 'public IPv4' => ['93.184.216.34', Subject::ADDRESS_PUBLIC];
        yield 'public IPv6' => ['2606:2800:220:1:248:1893:25c8:1946', Subject::ADDRESS_PUBLIC];
        yield 'RFC 1918' => ['172.16.4.1', Subject::ADDRESS_PRIVATE];
        yield 'carrier-grade NAT' => ['100.64.0.1', Subject::ADDRESS_PRIVATE];
        yield 'unique local IPv6' => ['fd12::1', Subject::ADDRESS_PRIVATE];
        yield 'loopback' => ['127.0.0.2', Subject::ADDRESS_RESTRICTED];
        yield 'link-local metadata' => ['169.254.169.254', Subject::ADDRESS_RESTRICTED];
        yield 'Alibaba metadata inside CGNAT' => ['100.100.100.200', Subject::ADDRESS_RESTRICTED];
        yield 'AWS IPv6 metadata inside ULA' => ['fd00:ec2::254', Subject::ADDRESS_RESTRICTED];
        yield 'bracketed IPv6 loopback' => ['[::1]', Subject::ADDRESS_RESTRICTED];
        yield 'IPv4-mapped loopback' => ['::ffff:127.0.0.1', Subject::ADDRESS_RESTRICTED];
        yield '6to4 wrapping RFC 1918' => ['2002:c0a8:0101::1', Subject::ADDRESS_PRIVATE];
        yield 'not an address' => ['localhost', Subject::ADDRESS_RESTRICTED];
    }

    /**
     * @group Helper
     */
    public function testIsAddressClassAllowed(): void
    {
        $subject = $this->getSubject();

        self::assertTrue($subject->isAddressClassAllowed(Subject::ADDRESS_PUBLIC, false));
        self::assertTrue($subject->isAddressClassAllowed(Subject::ADDRESS_PRIVATE, true));
        self::assertFalse($subject->isAddressClassAllowed(Subject::ADDRESS_PRIVATE, false));
        self::assertFalse($subject->isAddressClassAllowed(Subject::ADDRESS_RESTRICTED, true));
    }

    /**
     * @group Helper
     */
    public function testResolveHostReturnsAddressLiteralsUnchanged(): void
    {
        self::assertSame(['10.0.0.1'], $this->getSubject()->resolveHost('10.0.0.1'));
        self::assertSame(['::1'], $this->getSubject()->resolveHost('[::1]'));
    }

    /**
     * @dataProvider provideAcceptedHostNames
     * @group Helper
     */
    public function testNormalizeHostNameAcceptsAsciiNamesAndAddressLiterals(string $host, string $expected): void
    {
        self::assertSame($expected, $this->getSubject()->normalizeHostName($host));
    }

    public static function provideAcceptedHostNames(): Iterator
    {
        yield 'host name' => ['feeds.example.com', 'feeds.example.com'];
        yield 'upper case' => ['Feeds.Example.COM', 'feeds.example.com'];
        yield 'single label' => ['intranet', 'intranet'];
        yield 'trailing dot kept' => ['feeds.example.com.', 'feeds.example.com.'];
        yield 'punycode' => ['xn--bcher-kva.example', 'xn--bcher-kva.example'];
        yield 'underscore and hyphen' => ['my_host-1.example', 'my_host-1.example'];
        yield 'digits in the top label' => ['host.example1', 'host.example1'];
        yield 'IPv4' => ['93.184.216.34', '93.184.216.34'];
        yield 'bracketed IPv6' => ['[2606:2800:220:1::1]', '[2606:2800:220:1::1]'];
        yield 'bare IPv6' => ['FD12::1', '[fd12::1]'];
        yield 'IPv4-mapped IPv6' => ['[::ffff:127.0.0.1]', '[::ffff:127.0.0.1]'];
    }

    /**
     * Hosts that libcurl rewrites before it looks up a CURLOPT_RESOLVE pin are refused
     *
     * @dataProvider provideRefusedHostNames
     * @group Helper
     */
    public function testNormalizeHostNameRefusesHostsTheClientWouldRewrite(string $host): void
    {
        self::assertNull($this->getSubject()->normalizeHostName($host));
    }

    public static function provideRefusedHostNames(): Iterator
    {
        yield 'fullwidth letters' => ["\u{FF4C}\u{FF4F}\u{FF43}\u{FF41}\u{FF4C}\u{FF48}\u{FF4F}\u{FF53}\u{FF54}"];
        yield 'fullwidth label' => ["\u{FF58}.example.test"];
        yield 'internationalized name' => ["b\u{FC}cher.example"];
        yield 'combining mark' => ["e\u{301}xample.com"];
        yield 'percent-encoded' => ['%6cocalhost'];
        yield 'percent-encoded dot' => ['x%2eexample.test'];
        yield 'hexadecimal IPv4' => ['0x7f.1'];
        yield 'hexadecimal top label' => ['feeds.0x7f'];
        yield 'decimal IPv4' => ['2130706433'];
        yield 'octal IPv4' => ['0177.0.0.1'];
        yield 'short IPv4' => ['127.1'];
        yield 'numeric top label' => ['feeds.example.123'];
        yield 'empty' => [''];
        yield 'dot only' => ['.'];
        yield 'empty label' => ['feeds..example'];
        yield 'label too long' => [str_repeat('a', 64) . '.example'];
        yield 'name too long' => [str_repeat('a.', 127) . 'ab'];
        yield 'space' => ['feeds example.com'];
        yield 'NUL byte' => ["feeds.example\0.attacker.test"];
        yield 'credentials' => ['user@feeds.example'];
        yield 'port' => ['feeds.example:8080'];
        yield 'IPv6 zone' => ['[fe80::1%25eth0]'];
        yield 'unbracketed IPv6 with port' => ['::1]:80'];
    }

    /**
     * @group Helper
     */
    public function testResolveHostRefusesHostsNormalizeHostNameRefuses(): void
    {
        self::assertSame([], $this->getSubject()->resolveHost('0x7f.1'));
        self::assertSame([], $this->getSubject()->resolveHost('2130706433'));
    }

    /**
     * @group Helper
     */
    public function testIsSameAddress(): void
    {
        $subject = $this->getSubject();

        self::assertTrue($subject->isSameAddress('127.0.0.1', '127.0.0.1'));
        self::assertTrue($subject->isSameAddress('[2606:2800:220:1::1]', '2606:2800:220:1:0:0:0:1'));
        self::assertFalse($subject->isSameAddress('127.0.0.1', '93.184.216.34'));
        self::assertFalse($subject->isSameAddress('::ffff:127.0.0.1', '127.0.0.1'));
        self::assertFalse($subject->isSameAddress('', ''));
        self::assertFalse($subject->isSameAddress('localhost', 'localhost'));
    }

    /**
     * @group Helper
     */
    public function testGetComparableAddress(): void
    {
        $subject = $this->getSubject();

        self::assertSame(inet_pton('203.0.113.50'), $subject->getComparableAddress(' 203.0.113.50 '));
        self::assertSame(inet_pton('203.0.113.50'), $subject->getComparableAddress('::ffff:203.0.113.50'));
        self::assertSame(inet_pton('203.0.113.50'), $subject->getComparableAddress('[::ffff:cb00:7132]'));
        self::assertSame(inet_pton('2001:db8::1'), $subject->getComparableAddress('2001:0DB8:0:0:0:0:0:1'));
        self::assertSame(inet_pton('2001:db8::1'), $subject->getComparableAddress('[2001:db8::1]'));
        // Only the IPv4-mapped form names the same host; other IPv6 forms that embed an IPv4 address do not
        self::assertSame(inet_pton('64:ff9b::cb00:7132'), $subject->getComparableAddress('64:ff9b::203.0.113.50'));
        self::assertNull($subject->getComparableAddress(''));
        self::assertNull($subject->getComparableAddress('localhost'));
        self::assertNull($subject->getComparableAddress('2130706433'));
    }

    private function getSubject(): Subject
    {
        /** @var Subject $helper */
        $helper = Mage::helper('core/network');

        return $helper;
    }
}
