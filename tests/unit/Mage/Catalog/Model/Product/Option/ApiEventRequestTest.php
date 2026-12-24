<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Catalog\Model\Product\Option;

use Mage;
use Mage_Bundle_Model_Observer;
use Mage_Catalog_Model_Product;
use Mage_Catalog_Model_Product_Option;
use Mage_Catalog_Model_Product_Option_Api as Subject;
use Mage_Catalog_Model_Product_Option_Api_Request as Request;
use Mage_Core_Model_App;
use Mage_Downloadable_Model_Observer;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionMethod;
use ReflectionProperty;

/**
 * The custom option API dispatched catalog_product_prepare_save with a Mage_Core_Controller_Request_Http, which
 * reads $_POST. PHP fills $_POST from the body of an API call sent as a form, and the downloadable and bundle
 * observers copy downloadable links and bundle options from it onto the product being saved. The event now
 * gets a request that has no client input.
 */
final class ApiEventRequestTest extends OpenMageTest
{
    private const EVENT = 'catalog_product_prepare_save';

    /** @var array<string, mixed> */
    private array $superglobals;

    /** @var array<mixed> */
    private array $events;

    protected function setUp(): void
    {
        parent::setUp();
        $this->superglobals = ['post' => $_POST, 'get' => $_GET, 'cookie' => $_COOKIE];
        $this->events = $this->getEventsProperty()->getValue(Mage::app());
    }

    protected function tearDown(): void
    {
        $_POST = $this->superglobals['post'];
        $_GET = $this->superglobals['get'];
        $_COOKIE = $this->superglobals['cookie'];
        $this->getEventsProperty()->setValue(Mage::app(), $this->events);
        parent::tearDown();
    }

    public function testPrepareSaveObserversDoNotSeePostData(): void
    {
        $_POST = [
            'downloadable' => ['link' => [['link_id' => '12', 'is_delete' => '1']]],
            'bundle_options' => [['option_id' => '21', 'delete' => '1']],
            'bundle_selections' => [[['selection_id' => '31', 'delete' => '1']]],
            'affect_bundle_product_selections' => '1',
        ];
        $this->observeWith([
            'downloadable' => Mage_Downloadable_Model_Observer::class,
            'bundle' => Mage_Bundle_Model_Observer::class,
        ]);

        $option = $this->createPartialMock(Mage_Catalog_Model_Product_Option::class, ['setOptions']);
        $option->method('setOptions')->willReturnSelf();
        $product = $this->createPartialMock(Mage_Catalog_Model_Product::class, ['getOptionInstance', 'save']);
        $product->method('getOptionInstance')->willReturn($option);
        $product->expects(self::once())->method('save')->willReturnSelf();

        $subject = new Subject();
        (new ReflectionMethod($subject, '_saveProductCustomOption'))
            ->invoke($subject, $product, ['title' => 'Engraving', 'type' => 'field']);

        self::assertNull($product->getDownloadableData());
        self::assertNull($product->getBundleOptionsData());
        self::assertNull($product->getBundleSelectionsData());
        self::assertFalse($product->getCanSaveBundleSelections());
    }

    public function testRequestReturnsOnlyValuesSetOnIt(): void
    {
        $_POST = ['downloadable' => ['link' => []], 'title' => 'posted'];
        $_GET = ['title' => 'query'];
        $_COOKIE = ['title' => 'cookie'];

        $request = new Request();
        self::assertNull($request->getPost('downloadable'));
        self::assertSame([], $request->getPost());
        self::assertNull($request->getQuery('title'));
        self::assertSame([], $request->getQuery());
        self::assertNull($request->getCookie('title'));
        self::assertSame([], $request->getCookie());
        self::assertNull($request->getParam('title'));
        self::assertSame([], $request->getParams());
        self::assertNull($request->get('title'));
        self::assertFalse($request->has('title'));
        self::assertFalse($request->getRawBody());
        self::assertFalse($request->getHeader('Content-Type'));

        $request->setParam('giftmessage', ['1' => 'x']);
        $request->setPost('title', 'set');
        self::assertSame(['1' => 'x'], $request->getParam('giftmessage'));
        self::assertSame(['giftmessage' => ['1' => 'x']], $request->getParams());
        self::assertSame('set', $request->getPost('title'));
        self::assertSame('posted', $_POST['title']);
    }

    /**
     * @param array<string, class-string> $observers
     */
    private function observeWith(array $observers): void
    {
        $config = [];
        foreach ($observers as $name => $class) {
            $config[$name] = ['type' => 'model', 'model' => $class, 'method' => 'prepareProductSave', 'args' => []];
        }

        $events = $this->events;
        foreach (array_keys($events) as $area) {
            $events[$area][self::EVENT] = false;
        }

        $events['global'][self::EVENT] = ['observers' => $config];
        $this->getEventsProperty()->setValue(Mage::app(), $events);
    }

    private function getEventsProperty(): ReflectionProperty
    {
        return new ReflectionProperty(Mage_Core_Model_App::class, '_events');
    }
}
