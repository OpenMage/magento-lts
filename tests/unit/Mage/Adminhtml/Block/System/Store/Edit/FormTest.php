<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\System\Store\Edit;

use Mage;
use Mage_Adminhtml_Block_System_Store_Edit_Form as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\System\Store\Edit\FormTrait;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;

final class FormTest extends OpenMageTest
{
    use FormTrait;

    private const OBSERVER_PATH = 'adminhtml/events/adminhtml_store_edit_form_prepare_form/observers/formtest/type';

    #[Override]
    protected function setUp(): void
    {
        Mage::register('store_type', 'store', true);
        Mage::register('store_data', Mage::getModel('core/store')->load(1), true);
        Mage::register('store_action', 'edit', true);
    }

    #[Override]
    protected function tearDown(): void
    {
        Mage::unregister('store_type');
        Mage::unregister('store_data');
        Mage::unregister('store_action');
        $events = Mage::app()->getConfig()->getNode('adminhtml/events');
        if ($events !== false) {
            unset($events->adminhtml_store_edit_form_prepare_form);
        }
    }

    /**
     * @group Block
     */
    #[DataProvider('providePrepareFormData')]
    public function testPrepareFormWarnsOnlyWhenTheDeprecatedEventIsObserved(bool $observed): void
    {
        if ($observed) {
            Mage::app()->getConfig()->setNode(self::OBSERVER_PATH, 'disabled');
        }

        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            (new ReflectionMethod(Subject::class, '_prepareForm'))->invoke(new Subject());
        } finally {
            restore_error_handler();
        }

        self::assertSame(
            $observed ? ['Event "adminhtml_store_edit_form_prepare_form" is deprecated and will be removed in a future version.'] : [],
            $deprecations,
        );
    }
}
