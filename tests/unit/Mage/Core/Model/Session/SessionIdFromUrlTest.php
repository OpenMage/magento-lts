<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\Session;

use Mage;
use Mage_Core_Model_App;
use Mage_Core_Model_Session_Abstract as Subject;
use Mage_Core_Model_Store;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\Session\SessionIdFromUrlTrait;
use OpenMage\Tests\Unit\Traits\SeparateProcessErrorHandlerTrait;
use ReflectionProperty;

/**
 * A session id in the URL (SID) only carries an existing session from one store domain to another
 */
final class SessionIdFromUrlTest extends OpenMageTest
{
    use SeparateProcessErrorHandlerTrait;
    use SessionIdFromUrlTrait;

    private const SESSION_NAME = 'om_frontend';

    private string $savePath = '';

    /**
     * 'files', 'user' for SessionIdFromUrlTestHandlerFixture, or 'redis' with the model rewritten to
     * SessionIdFromUrlTestRedisModelFixture
     */
    private string $saveMethod = 'files';

    /**
     * @dataProvider provideCanAdoptSessionIdFromUrl
     * @param array<string, bool> $sessionHosts
     */
    public function testCanAdoptSessionIdFromUrl(bool $expected, array $sessionHosts, string $refererHost, string $currentHost): void
    {
        self::assertSame($expected, $this->createSession()->canAdoptSessionIdFromUrl($sessionHosts, $refererHost, $currentHost));
    }

    /**
     * Runs real PHP sessions with the files save handler, so each case gets its own process
     *
     * @dataProvider provideStartWithSessionIdFromUrl
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     * @param 'cookie'|'new'|'url' $expected
     */
    public function testStartWithSessionIdFromUrl(
        string $expected,
        string $currentHost,
        ?string $referer,
        string $urlSessionId,
        ?string $cookieSessionId,
    ): void {
        $this->addStores(['a.example', 'b.example', 'c.example']);

        // Earlier requests: the session the URL names was opened on a.example, the browser's own on the current host
        $ids = [
            'url' => $this->runRequest('a.example', ['probe' => 'url']),
            'cookie' => $this->runRequest($currentHost, ['probe' => 'cookie']),
        ];
        $sid = $ids[$urlSessionId] ?? $urlSessionId;

        $this->runRequest($currentHost, null, $referer, $sid, $cookieSessionId === null ? null : $ids[$cookieSessionId]);

        $id = session_id();
        $probe = $_SESSION['probe'] ?? null;
        // Mage_Core_Model_Session_Abstract_Varien::SESSION_HOSTS_KEY, stored in sessions so it must not change
        $hosts = $_SESSION['_session_hosts'] ?? [];
        session_write_close();

        match ($expected) {
            'url' => self::assertSame([$ids['url'], 'url'], [$id, $probe]),
            'cookie' => self::assertSame([$ids['cookie'], 'cookie'], [$id, $probe]),
            'new' => self::assertSame([false, false, null], [$id === $ids['url'], $id === $sid, $probe]),
        };
        self::assertArrayHasKey($currentHost, $hosts);
    }

    /**
     * Login, logout and opening a password reset link renew the session id: the new id is carried over again
     *
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testRenewedSessionIsCarriedOverAgain(): void
    {
        $this->addStores(['a.example', 'b.example']);

        $first = $this->runRequest('a.example', ['probe' => 'url']);
        $this->runRequest('b.example', [], 'https://a.example/', $first);

        $this->runRequest('a.example', null, null, null, $first);
        $this->createSession()->regenerateSessionId();
        $renewed = (string) session_id();
        $hostsAfterRenewal = $_SESSION['_session_hosts'] ?? null;
        session_write_close();

        $this->runRequest('b.example', null, 'https://a.example/', $renewed, $first);
        $id = session_id();
        $probe = $_SESSION['probe'] ?? null;
        session_write_close();

        self::assertNotSame($first, $renewed);
        self::assertSame(['a.example' => true], $hostsAfterRenewal);
        self::assertSame([$renewed, 'url'], [$id, $probe]);
    }

    /**
     * The cookie on the other host expires sooner than the session when the browser stays on the first host
     *
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testSessionIsCarriedOverAgainWhenItsCookieOnTheCurrentHostLapsed(): void
    {
        $this->addStores(['a.example', 'b.example']);

        $first = $this->runRequest('a.example', ['probe' => 'url']);
        $this->runRequest('b.example', [], 'https://a.example/', $first);

        $this->runRequest('b.example', null, 'https://a.example/', $first);
        $id = session_id();
        $probe = $_SESSION['probe'] ?? null;
        session_write_close();

        self::assertSame([$first, 'url'], [$id, $probe]);
    }

    /**
     * A refused id the server never issued must not leave a session behind, and a link on the same host is not
     * even opened
     *
     * @dataProvider provideRefusedSessionIdIsNotStored
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testRefusedSessionIdIsNotStored(string $currentHost, string $referer): void
    {
        $this->addStores(['a.example', 'b.example']);
        $sid = 'neverissued0123456789abcdef';

        $this->runRequest($currentHost, [], $referer, $sid);

        self::assertNotSame($sid, session_id());
        self::assertFileDoesNotExist($this->savePath . '/sess_' . $sid);
    }

    /**
     * Save handlers that lock a session (Redis) release the lock only when it is written: a refused session
     * must be written back unchanged, and a refused id that did not exist must be removed again
     *
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testRefusedSessionIsReleasedByLockingSaveHandler(): void
    {
        $this->saveMethod = 'user';
        $this->addStores(['a.example', 'b.example', 'c.example']);

        $issued = $this->runRequest('a.example', ['probe' => 'url']);
        $stored = SessionIdFromUrlTestHandlerFixture::$sessions[$issued]['data'];

        // Referer from a store domain the session is not open on
        $this->runRequest('b.example', [], 'https://c.example/', $issued);
        self::assertNotSame($issued, session_id());
        self::assertSame(
            ['data' => $stored, 'locked' => false],
            SessionIdFromUrlTestHandlerFixture::$sessions[$issued],
        );

        // Id the server never issued
        $this->runRequest('b.example', [], 'https://a.example/', 'neverissued0123456789abcdef');
        self::assertArrayNotHasKey('neverissued0123456789abcdef', SessionIdFromUrlTestHandlerFixture::$sessions);
    }

    /**
     * The session a request uses after it refused a session from the URL gets its own save handler instance, so
     * that a handler that keeps state of the session it wrote (Cm_RedisSession keeps its lifetime) does not apply
     * the refused session's state to it
     *
     * @dataProvider provideStatefulSaveMethod
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     * @param 'redis'|'user' $saveMethod
     */
    public function testSessionAfterARefusedSessionGetsItsOwnSaveHandler(string $saveMethod): void
    {
        $this->saveMethod = $saveMethod;
        if ($saveMethod === 'redis') {
            Mage::app()->getConfig()->setNode('global/models/cm_redissession/rewrite/session', SessionIdFromUrlTestRedisModelFixture::class);
        }

        $this->addStores(['a.example', 'b.example', 'c.example']);

        $refused = $this->runRequest('a.example', ['probe' => 'url']);
        $cookie = $this->runRequest('b.example', ['probe' => 'cookie']);
        SessionIdFromUrlTestHandlerFixture::$writes = [];

        // Referer from a store domain the URL session is not open on: the browser keeps its own session
        $id = $this->runRequest('b.example', ['probe' => 'next'], 'https://c.example/', $refused, $cookie);
        self::assertSame($cookie, $id);

        $writes = SessionIdFromUrlTestHandlerFixture::$writes;
        self::assertCount(2, $writes);
        [$refusedWrite, $cookieWrite] = $writes;
        self::assertSame([$refused, $refused], [$refusedWrite['id'], $refusedWrite['lifetime_from']]);
        self::assertSame([$cookie, $cookie], [$cookieWrite['id'], $cookieWrite['lifetime_from']]);
        self::assertNotSame($refusedWrite['instance'], $cookieWrite['instance']);
    }

    /**
     * A session id is put only into links to another host, where start() can carry the session over
     *
     * @dataProvider provideGetSessionIdForHost
     */
    public function testGetSessionIdForHost(string $expected, string $url): void
    {
        $cache = new ReflectionProperty(Subject::class, '_urlHostCache');
        $previousCache = $cache->getValue();
        $previousHost = $_SERVER['HTTP_HOST'] ?? null;
        $cache->setValue(null, []);
        $_SERVER['HTTP_HOST'] = 'a.example';

        $session = $this->createPartialMock(Subject::class, ['getCookiePath', 'getEncryptedSessionId', 'getSessionHosts']);
        $session->method('getCookiePath')->willReturn('/store1/');
        $session->method('getEncryptedSessionId')->willReturn('encrypted');
        $session->method('getSessionHosts')->willReturn(['a.example' => true]);

        try {
            $result = $session->getSessionIdForHost($url);
        } finally {
            $cache->setValue(null, $previousCache);
            if ($previousHost === null) {
                unset($_SERVER['HTTP_HOST']);
            } else {
                $_SERVER['HTTP_HOST'] = $previousHost;
            }
        }

        self::assertSame($expected, $result);
    }

    /**
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function testSessionIdInUrlMustBeAString(): void
    {
        $this->addStores(['a.example', 'b.example']);
        $this->runRequest('b.example', null, 'https://a.example/', null, null, ['not', 'a', 'string']);

        self::assertNotSame('', session_id());
        session_write_close();
    }

    protected function tearDown(): void
    {
        if ($this->savePath !== '' && is_dir($this->savePath)) {
            $files = glob($this->savePath . '/sess_*');
            array_map(unlink(...), $files === false ? [] : $files);
            rmdir($this->savePath);
        }

        parent::tearDown();
    }

    /**
     * Start the session as a storefront request would, then optionally store data and close it
     *
     * @param  null|array<string, string> $data
     * @param  null|list<string>          $urlSessionId SID that is not a string
     * @return string                     session id
     */
    private function runRequest(
        string $host,
        ?array $data,
        ?string $referer = null,
        ?string $sessionId = null,
        ?string $cookieSessionId = null,
        ?array $urlSessionId = null,
    ): string {
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        unset($GLOBALS['_SESSION']);
        // each request has its own instances of the save handler models
        Mage::unregister('_singleton/cm_redissession/session');
        // PHP reads the session cookie from the request, not from a $_COOKIE assigned later, so pass it as the id
        session_id($cookieSessionId ?? '');
        $_SERVER['HTTP_HOST'] = $host;
        // PHPUnit 9 turns the warning about a missing port into an error when the store builds its URLs
        $_SERVER['SERVER_PORT'] = '80';
        unset($_SERVER['HTTP_REFERER'], $_SERVER['HTTPS']);
        if ($referer !== null) {
            $_SERVER['HTTP_REFERER'] = $referer;
        }

        $_GET = [];
        if ($sessionId !== null || $urlSessionId !== null) {
            $_GET['SID'] = $urlSessionId ?? $sessionId;
        }

        $_COOKIE = $cookieSessionId === null ? [] : [self::SESSION_NAME => $cookieSessionId];

        $this->createSession()->start(self::SESSION_NAME);
        $id = (string) session_id();

        if ($data !== null) {
            foreach ($data as $key => $value) {
                $_SESSION[$key] = $value;
            }

            session_write_close();
        }

        return $id;
    }

    private function createSession(): Subject
    {
        if ($this->savePath === '') {
            $this->savePath = sys_get_temp_dir() . '/om-session-test-' . bin2hex(random_bytes(6));
            mkdir($this->savePath);
        }

        $savePath = $this->saveMethod === 'user'
            ? SessionIdFromUrlTestHandlerFixture::class . '::register'
            : $this->savePath;

        return new class ($this->saveMethod, $savePath) extends Subject {
            public function __construct(private readonly string $testSaveMethod, private readonly string $testSavePath)
            {
                parent::__construct();
            }

            public function getSessionSaveMethod(): string
            {
                return $this->testSaveMethod;
            }

            public function getSessionSavePath(): string
            {
                return $this->testSavePath;
            }
        };
    }

    /**
     * @param list<string> $hosts store domains
     */
    private function addStores(array $hosts): void
    {
        $property = new ReflectionProperty(Mage_Core_Model_App::class, '_stores');
        /** @var array<int|string, Mage_Core_Model_Store> $stores */
        $stores = $property->getValue(Mage::app());
        foreach ($hosts as $index => $host) {
            $store = $this->createPartialMock(Mage_Core_Model_Store::class, ['getId', 'getBaseUrl']);
            $store->method('getId')->willReturn(9000 + $index);
            $store->method('getBaseUrl')->willReturn('https://' . $host . '/');
            $stores[9000 + $index] = $store;
        }

        $property->setValue(Mage::app(), $stores);
    }
}
