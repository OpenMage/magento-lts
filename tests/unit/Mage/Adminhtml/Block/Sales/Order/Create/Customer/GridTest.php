<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Sales\Order\Create\Customer;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Admin_Model_Session;
use Mage_Adminhtml_Block_Sales_Order_Create_Customer_Grid as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Sales\Order\Create\Customer\GridTrait;
use ReflectionMethod;

final class GridTest extends OpenMageTest
{
    use GridTrait;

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
     * The customer list is loaded and rendered only for admins with Create, wherever a
     * layout places the grid.
     */
    #[Group('Block')]
    #[DataProvider('provideCreateAllowedData')]
    public function testCustomerListNeedsCreate(bool $createAllowed): void
    {
        $session = $this->createPartialMock(Mage_Admin_Model_Session::class, ['isAllowed']);
        $session->method('isAllowed')->willReturnCallback(
            static fn(string $resource): bool => $createAllowed && $resource === 'sales/order/actions/create',
        );
        Mage::unregister(self::SESSION_KEY);
        Mage::register(self::SESSION_KEY, $session);

        $subject = $this->createPartialMock(Subject::class, ['_prepareColumns', '_prepareMassactionBlock', '_prepareCollection', 'renderView']);
        $subject->method('_prepareColumns')->willReturnSelf();
        $subject->method('_prepareMassactionBlock')->willReturnSelf();
        $subject->expects($createAllowed ? self::once() : self::never())->method('_prepareCollection')->willReturnSelf();
        $subject->method('renderView')->willReturn('<table id="sales_order_create_customer_grid_table"></table>');
        $subject->setTemplate('widget/grid.phtml');

        (new ReflectionMethod($subject, '_beforeToHtml'))->invoke($subject);
        $html = (new ReflectionMethod($subject, '_toHtml'))->invoke($subject);

        self::assertSame($createAllowed, $subject->canSelectCustomer());
        self::assertSame($createAllowed, str_contains($html, 'sales_order_create_customer_grid_table'));
    }

    /**
     * @return Generator<string, array{bool}>
     */
    public static function provideCreateAllowedData(): Generator
    {
        yield 'create allowed' => [true];
        yield 'create denied' => [false];
    }
}
