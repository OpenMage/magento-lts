<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\Session;

/**
 * Stands in for Cm_RedisSession_Model_Session, the model of the "redis" save method, without a Redis server
 *
 * Like it, an instance registers the save handler it created, so every session the instance serves shares that
 * handler's state.
 */
final class SessionIdFromUrlTestRedisModelFixture
{
    private readonly SessionIdFromUrlTestHandlerFixture $handler;

    public function __construct()
    {
        $this->handler = new SessionIdFromUrlTestHandlerFixture();
    }

    public function setSaveHandler(): static
    {
        session_set_save_handler($this->handler, false);

        return $this;
    }
}
