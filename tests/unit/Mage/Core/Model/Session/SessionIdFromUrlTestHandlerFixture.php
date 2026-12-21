<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\Session;

use Override;
use SessionHandlerInterface;

/**
 * In-memory session save handler that locks a session the way Cm_RedisSession does
 *
 * Reading a session creates it if it does not exist and locks it. Only writing it releases the lock: closing it
 * (which is all session_abort() does) leaves it locked. Like Cm_RedisSession, an instance takes the lifetime of
 * every session it writes from the first session it writes.
 */
final class SessionIdFromUrlTestHandlerFixture implements SessionHandlerInterface
{
    /**
     * @var array<string, array{data: string, locked: bool}>
     */
    public static array $sessions = [];

    /**
     * Each write: the handler instance, the session written, and the session its lifetime was taken from
     *
     * @var list<array{instance: int, id: string, lifetime_from: string}>
     */
    public static array $writes = [];

    private static int $instanceCount = 0;

    private readonly int $instance;

    /** Session the instance took the lifetime from, when it wrote its first session */
    private ?string $lifetimeFrom = null;

    public function __construct()
    {
        $this->instance = ++self::$instanceCount;
    }

    public static function register(): void
    {
        session_set_save_handler(new self(), false);
    }

    #[Override]
    public function open(string $path, string $name): bool
    {
        return true;
    }

    #[Override]
    public function close(): bool
    {
        return true;
    }

    #[Override]
    public function read(string $id): string
    {
        self::$sessions[$id] ??= ['data' => '', 'locked' => false];
        self::$sessions[$id]['locked'] = true;

        return self::$sessions[$id]['data'];
    }

    #[Override]
    public function write(string $id, string $data): bool
    {
        $this->lifetimeFrom ??= $id;
        self::$writes[] = ['instance' => $this->instance, 'id' => $id, 'lifetime_from' => $this->lifetimeFrom];
        self::$sessions[$id] = ['data' => $data, 'locked' => false];

        return true;
    }

    #[Override]
    public function destroy(string $id): bool
    {
        unset(self::$sessions[$id]);

        return true;
    }

    #[Override]
    public function gc(int $max_lifetime): int
    {
        return 0;
    }
}
