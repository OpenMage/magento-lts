<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\System\Store\Edit;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Adminhtml_Block_System_Store_Edit_Form as Subject;
use Mage_Core_Model_App;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\System\Store\Edit\FormTrait;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use ReflectionProperty;

final class FormTest extends OpenMageTest
{
    use FormTrait;

    private const EVENT = 'adminhtml_store_edit_form_prepare_form';

    #[Override]
    protected function setUp(): void
    {
        Mage::register('store_type', 'store', true);
        Mage::register('store_data', Mage::getModel('core/store')->load(1), true);
        Mage::register('store_action', 'edit', true);
        FormTestObserver::$called = false;
    }

    #[Override]
    protected function tearDown(): void
    {
        Mage::unregister('store_type');
        Mage::unregister('store_data');
        Mage::unregister('store_action');

        foreach (['global', 'adminhtml'] as $area) {
            $events = Mage::app()->getConfig()->getNode($area . '/events');
            if ($events !== false) {
                unset($events->{self::EVENT});
            }
        }

        $cache = new ReflectionProperty(Mage_Core_Model_App::class, '_events');
        $cached = $cache->getValue(Mage::app());
        unset($cached['adminhtml'][self::EVENT], $cached['global'][self::EVENT]);
        $cache->setValue(Mage::app(), $cached);
    }

    #[DataProvider('providePrepareFormData')]
    #[Group('Block')]
    public function testPrepareFormWarnsOnlyWhenTheDeprecatedEventHasAnEnabledObserver(?string $observerType, bool $expectWarning): void
    {
        if ($observerType !== null) {
            $path = 'global/events/' . self::EVENT . '/observers/formtest/';
            Mage::app()->getConfig()->setNode($path . 'type', $observerType);
            Mage::app()->getConfig()->setNode($path . 'class', FormTestObserver::class);
            Mage::app()->getConfig()->setNode($path . 'method', 'prepareForm');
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
            $expectWarning ? ['Event "' . self::EVENT . '" is deprecated and will be removed in a future version.'] : [],
            $deprecations,
        );
        self::assertSame($expectWarning, FormTestObserver::$called);
    }
}
