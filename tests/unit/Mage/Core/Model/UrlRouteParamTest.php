<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model;

use Generator;
use Mage;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Model_Url as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * GHSA-3p6w-8ppw-569c: route parameters are percent-encoded in the URL path, so that a value the router has
 * URL-decoded cannot bring HTML-significant characters back into a URL, and still decodes to itself
 *
 * Each test runs in its own process: PHPUnit 9 prints progress before the tests start a session or send
 * headers, which they refuse after output.
 *
 * @runTestsInSeparateProcesses
 * @preserveGlobalState disabled
 */
final class UrlRouteParamTest extends OpenMageTest
{
    /**
     * @dataProvider provideRouteParamValues
     * @group Model
     */
    public function testRouteParamValueIsEncodedAndRoundTrips(string $expectedSegment, string $value): void
    {
        $path = $this->createSubject(['id' => $value])->getRoutePath();
        $prefix = 'wishlist/shared/index/id/';

        self::assertStringStartsWith($prefix, $path);
        $segment = substr($path, strlen($prefix), -1);
        self::assertSame($expectedSegment, $segment);
        self::assertDoesNotMatchRegularExpression('/[\x00-\x20"&\'<>?\\\\`]/', $segment);

        // Mage_Core_Controller_Varien_Router_Standard::match() decodes each value with urldecode(): a raw
        // value decodes to itself, an already encoded one to what it decoded to before
        self::assertSame(urldecode($value), urldecode($segment));
    }

    public static function provideRouteParamValues(): Generator
    {
        yield 'plain' => ['abc123', 'abc123'];
        yield 'numeric character reference' => ['%26#39;-alert(1)-%26#39;', '&#39;-alert(1)-&#39;'];
        yield 'named character reference' => ['%26apos;', '&apos;'];
        yield 'quotes and angle brackets' => ['%22%27%3Cb%3E', '"\'<b>'];
        yield 'query' => ['a%3Fc=d', 'a?c=d'];
        yield 'backslash' => ['a%5Cb', 'a\\b'];
        yield 'whitespace and control' => ['a%20b%09c%0Ad%00', "a b\tc\nd\0"];
        yield 'backtick' => ['a%60b', 'a`b'];
        // placeholders that JavaScript fills in (Prototype templates, "{{var}}" templates)
        yield 'prototype template placeholder' => ['#{id}', '#{id}'];
        yield 'template placeholder' => ['{{tab_id}}', '{{tab_id}}'];
        // already encoded values must not be encoded again
        yield 'urlencode() output' => ['a%26b+c%23', 'a%26b+c%23'];
        yield 'base64 for URLs' => ['aHR0cDovL2V4YW1wbGUuY29t', 'aHR0cDovL2V4YW1wbGUuY29t'];
        yield 'core urlEncode() output' => ['a-b_c,', 'a-b_c,'];
        yield 'utf-8' => ['caf' . "\u{e9}", 'caf' . "\u{e9}"];
    }

    /**
     * @group Model
     */
    public function testRouteParamKeyIsEncoded(): void
    {
        $path = $this->createSubject(['&apos;-x-&apos;' => '1'])->getRoutePath();

        self::assertSame('wishlist/shared/index/%26apos;-x-%26apos;/1/', $path);
    }

    /**
     * "_current" copies the request's path parameters, which the router has already URL-decoded
     *
     * @group Model
     */
    public function testCurrentRequestParamsAreEncoded(): void
    {
        $request = $this->createRequest();
        $request->setParam('code', '&#39;);alert(1);x');
        $request->setParam('&apos;-x-&apos;', 'y');

        $subject = Mage::getModel('core/url');
        $subject->setRequest($request);

        $url = $subject->getUrl('*/*/allcart', ['_current' => true]);

        self::assertStringContainsString('/wishlist/shared/allcart/', (string) $url);
        self::assertStringContainsString('/code/%26#39;);alert(1);x/', (string) $url);
        self::assertStringContainsString('/%26apos;-x-%26apos;/y/', (string) $url);
        self::assertStringNotContainsString('&', (string) $url);
    }

    /**
     * @param non-empty-array<string, string> $routeParams
     */
    private function createSubject(array $routeParams): Subject
    {
        $subject = Mage::getModel('core/url');
        $subject->setRequest($this->createRequest());
        $subject->setRouteName('wishlist');
        $subject->setControllerName('shared');
        $subject->setActionName('index');
        $subject->setRouteParams($routeParams);

        return $subject;
    }

    private function createRequest(): Mage_Core_Controller_Request_Http
    {
        $request = new Mage_Core_Controller_Request_Http();
        $request->setRouteName('wishlist');
        $request->setControllerName('shared');
        $request->setActionName('index');

        return $request;
    }
}
