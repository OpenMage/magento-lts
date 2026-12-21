<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Oauth\Controllers;

use Mage_Core_Exception;
use Mage_Oauth_Model_Server;
use Override;

/**
 * Records which user a token would be authorized for, without a database
 */
final class AuthorizeControllerTestServerFixture extends Mage_Oauth_Model_Server
{
    /**
     * @var list<array{mixed, mixed}>
     */
    public static array $authorized = [];

    #[Override]
    public function authorizeToken($userId, $userType)
    {
        self::$authorized[] = [$userId, $userType];
        throw new Mage_Core_Exception('Token not issued in a test.');
    }
}
