<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Customer\Block\Account\Dashboard;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Core_Model_Session;
use Mage_Customer_Block_Account_Dashboard_Sidebar as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Customer\Block\Account\Dashboard\SidebarTrait;

final class SidebarTest extends OpenMageTest
{
    use SidebarTrait;

    private const FORM_KEY = 'TestFormKey123';

    protected function setUp(): void
    {
        parent::setUp();

        $coreSession = $this->createPartialMock(Mage_Core_Model_Session::class, ['getFormKey']);
        $coreSession->method('getFormKey')->willReturn(self::FORM_KEY);
        Mage::unregister('_singleton/core/session');
        Mage::register('_singleton/core/session', $coreSession);
    }

    protected function tearDown(): void
    {
        Mage::unregister('_singleton/core/session');

        parent::tearDown();
    }

    /**
     * The compare remove URL template carries the session form key, which the compare controller requires
     */
    #[Group('Block')]
    public function testGetCompareRemoveUrlTemplateCarriesFormKey(): void
    {
        $subject = new Subject();
        $url = $subject->getCompareRemoveUrlTemplate();

        self::assertStringContainsString('catalog/product_compare/remove', $url);
        self::assertStringContainsString('/form_key/' . self::FORM_KEY . '/', $url);
    }
}
