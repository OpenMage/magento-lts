<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Customer\Controllers;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Core_Controller_Request_Http;
use Mage_Core_Controller_Response_Http;
use Mage_Core_Exception;
use Mage_Core_Model_Session;
use Mage_Customer_AccountController as Subject;
use Mage_Customer_Model_Session;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * Opening a valid password reset link gives the session a new id before the session may set the password
 */
final class AccountControllerResetPasswordTest extends OpenMageTest
{
    private const CUSTOMER_SESSION = '_singleton/customer/session';

    private const CORE_SESSION = '_singleton/core/session';

    /** @var array<string, mixed> */
    private array $calls = [];

    protected function tearDown(): void
    {
        Mage::unregister(self::CUSTOMER_SESSION);
        Mage::unregister(self::CORE_SESSION);
        parent::tearDown();
    }

    #[Group('Controller')]
    public function testValidLinkRenewsTheSessionBeforeStoringTheResetToken(): void
    {
        $customerSession = $this->dispatchResetPassword(true);

        // When the id was renewed, the old session did not hold the reset token yet
        self::assertSame(['renewSession' => null, 'renewFormKey' => null], $this->calls);
        self::assertSame(7, $customerSession->getData(Subject::CUSTOMER_ID_SESSION_NAME));
        self::assertSame('token', $customerSession->getData(Subject::TOKEN_SESSION_NAME));
    }

    #[Group('Controller')]
    public function testExpiredLinkLeavesTheSessionAlone(): void
    {
        $customerSession = $this->dispatchResetPassword(false);

        self::assertSame([], $this->calls);
        self::assertNull($customerSession->getData(Subject::TOKEN_SESSION_NAME));
    }

    private function dispatchResetPassword(bool $validToken): Mage_Customer_Model_Session
    {
        $calls = &$this->calls;

        $customerSession = $this->createPartialMock(Mage_Customer_Model_Session::class, ['renewSession', 'addError']);
        $customerSession->method('renewSession')->willReturnCallback(function () use (&$calls, $customerSession) {
            $calls['renewSession'] = $customerSession->getData(Subject::TOKEN_SESSION_NAME);
            return $customerSession;
        });
        $customerSession->method('addError')->willReturnSelf();

        $coreSession = $this->createPartialMock(Mage_Core_Model_Session::class, ['renewFormKey']);
        $coreSession->method('renewFormKey')->willReturnCallback(function () use (&$calls, $customerSession, $coreSession) {
            $calls['renewFormKey'] = $customerSession->getData(Subject::TOKEN_SESSION_NAME);
            return $coreSession;
        });

        Mage::unregister(self::CUSTOMER_SESSION);
        Mage::register(self::CUSTOMER_SESSION, $customerSession);
        Mage::unregister(self::CORE_SESSION);
        Mage::register(self::CORE_SESSION, $coreSession);

        $request = new Mage_Core_Controller_Request_Http('http://localhost/customer/account/resetpassword');
        $request->setActionName('resetpassword');
        $request->setQuery(['id' => '7', 'token' => 'token']);

        $controller = $this->getMockBuilder(Subject::class)
            ->setConstructorArgs([$request, new Mage_Core_Controller_Response_Http()])
            ->onlyMethods(['_validateResetPasswordLinkToken', '_redirect'])
            ->getMock();
        $validate = $controller->expects(self::once())->method('_validateResetPasswordLinkToken')->with(7, 'token');
        if (!$validToken) {
            $validate->willThrowException(new Mage_Core_Exception('expired'));
        }

        $controller->method('_redirect')->willReturnSelf();

        $controller->resetPasswordAction();

        return $customerSession;
    }
}
