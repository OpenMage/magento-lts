<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Customer;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Admin_Model_Session;
use Mage_Adminhtml_Block_Customer_Grid as Subject;
use Mage_Adminhtml_Block_Widget_Grid_Massaction_Abstract as MassAction;
use Mage_Customer_Helper_Data;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Customer\GridTrait;
use ReflectionMethod;
use Varien_Data_Collection;

final class GridTest extends OpenMageTest
{
    use GridTrait;

    private const SESSION_KEY = '_singleton/admin/session';

    private const CUSTOMER_HELPER_KEY = '_helper/customer';

    private mixed $previousSession = null;

    private mixed $previousHelper = null;

    protected function setUp(): void
    {
        parent::setUp();
        $this->previousSession = Mage::registry(self::SESSION_KEY);
        $this->previousHelper = Mage::registry(self::CUSTOMER_HELPER_KEY);
    }

    protected function tearDown(): void
    {
        foreach ([self::SESSION_KEY => $this->previousSession, self::CUSTOMER_HELPER_KEY => $this->previousHelper] as $key => $previous) {
            Mage::unregister($key);
            if ($previous !== null) {
                Mage::register($key, $previous);
            }
        }

        parent::tearDown();
    }

    /**
     * The grid offers the newsletter mass actions only to the permission their controller actions check.
     *
     * @param string[] $allowed  resources the admin is allowed
     * @param string[] $expected mass action ids
     */
    #[Group('Block')]
    #[DataProvider('provideMassactionData')]
    public function testPrepareMassaction(array $allowed, array $expected): void
    {
        $session = $this->createPartialMock(Mage_Admin_Model_Session::class, ['isAllowed']);
        $session->method('isAllowed')->willReturnCallback(static fn(string $resource): bool => in_array($resource, $allowed, true));
        Mage::unregister(self::SESSION_KEY);
        Mage::register(self::SESSION_KEY, $session);

        $helper = $this->createPartialMock(Mage_Customer_Helper_Data::class, ['getGroups']);
        $helper->method('getGroups')->willReturn(new Varien_Data_Collection());
        Mage::unregister(self::CUSTOMER_HELPER_KEY);
        Mage::register(self::CUSTOMER_HELPER_KEY, $helper);

        $layout = Mage::app()->getLayout();
        $subject = $this->createPartialMock(Subject::class, ['getUrl']);
        $subject->method('getUrl')->willReturn('http://example.com/');
        $subject->setLayout($layout);
        $subject->setChild('massaction', $layout->createBlock('adminhtml/widget_grid_massaction'));

        (new ReflectionMethod($subject, '_prepareMassaction'))->invoke($subject);

        self::assertSame($expected, array_keys($subject->getMassactionBlock()->getItems()));
    }

    /**
     * @return Generator<string, array<mixed>>
     */
    public static function provideMassactionData(): Generator
    {
        yield 'customers' => [['customer', 'customer/manage'], [MassAction::DELETE, MassAction::ASSIGN_GROUP]];
        yield 'customers and newsletter subscribers' => [
            ['customer', 'customer/manage', 'newsletter/subscriber'],
            [MassAction::DELETE, MassAction::NEWSLETTER_SUBSCRIBE, MassAction::NEWSLETTER_UNSUBSCRIBE, MassAction::ASSIGN_GROUP],
        ];
    }
}
