<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Sales\Order\Create;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Admin_Model_Session;
use Mage_Adminhtml_Block_Sales_Order_Create_Form as Subject;
use Mage_Adminhtml_Model_Session_Quote;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Sales\Order\Create\FormTrait;

final class FormTest extends OpenMageTest
{
    use FormTrait;

    private const SESSION_KEY = '_singleton/admin/session';

    private mixed $previousSession = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousSession = Mage::registry(self::SESSION_KEY);
    }

    protected function tearDown(): void
    {
        Mage::unregister(self::SESSION_KEY);
        if ($this->previousSession !== null) {
            Mage::register(self::SESSION_KEY, $this->previousSession);
        }

        parent::tearDown();
    }

    /**
     * The page offers the customer selection only to a new order without a customer, and only
     * to admins with Create. A reorder or edit of a guest order has no customer id either.
     *
     * @param array<string, mixed> $sessionData order create session data
     */
    #[Group('Block')]
    #[DataProvider('provideCanSelectCustomerData')]
    public function testCanSelectCustomer(array $sessionData, bool $createAllowed, bool $expected): void
    {
        $adminSession = $this->createPartialMock(Mage_Admin_Model_Session::class, ['isAllowed']);
        $adminSession->method('isAllowed')->willReturnCallback(
            static fn(string $resource): bool => $createAllowed && $resource === 'sales/order/actions/create',
        );
        Mage::unregister(self::SESSION_KEY);
        Mage::register(self::SESSION_KEY, $adminSession);

        $quoteSession = $this->createPartialMock(Mage_Adminhtml_Model_Session_Quote::class, []);
        $quoteSession->setData($sessionData);

        $subject = $this->createPartialMock(Subject::class, ['_getSession']);
        $subject->method('_getSession')->willReturn($quoteSession);

        self::assertSame($expected, $subject->canSelectCustomer());
    }

    /**
     * @return Generator<string, array<mixed>>
     */
    public static function provideCanSelectCustomerData(): Generator
    {
        yield 'new order, create' => [[], true, true];
        yield 'new order, no create' => [[], false, false];
        yield 'new order with customer' => [['customer_id' => 4], true, false];
        yield 'guest reorder, create' => [['customer_id' => false, 'reordered' => 7], true, false];
        yield 'guest reorder, no create' => [['customer_id' => false, 'reordered' => 7], false, false];
        yield 'guest order edit, create' => [['customer_id' => false, 'order_id' => 7], true, false];
        yield 'guest order edit, no create' => [['customer_id' => false, 'order_id' => 7], false, false];
    }
}
