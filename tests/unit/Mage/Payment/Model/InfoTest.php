<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Payment\Model;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Mage;
use Mage_Payment_Model_Info as Subject;
use Mage_Payment_Model_Method_Checkmo;
use Mage_Payment_Model_Method_Purchaseorder;
use Mage_Payment_Model_Method_Unavailable;
use Mage_Sales_Model_Order_Payment;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Quote_Payment;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Payment\Model\InfoTrait;
use Varien_Object;

final class InfoTest extends OpenMageTest
{
    use InfoTrait;

    /**
     * The method instance is cached for the payment's method.
     */
    #[Group('Model')]
    public function testMethodInstanceIsCachedForTheMethod(): void
    {
        $subject = new Subject();
        $subject->setMethod('checkmo');

        $instance = $subject->getMethodInstance();
        self::assertInstanceOf(Mage_Payment_Model_Method_Checkmo::class, $instance);
        self::assertSame($subject, $instance->getInfoInstance());
        self::assertSame($instance, $subject->getMethodInstance());
    }

    /**
     * After the method changed, however it was changed, the instance of the new method is returned, not the one
     * cached for the previous method.
     */
    #[Group('Model')]
    public function testMethodInstanceFollowsAChangeOfTheMethod(): void
    {
        $subject = new Subject();
        $subject->setMethod('checkmo');

        $previous = $subject->getMethodInstance();

        $subject->addData(['method' => 'purchaseorder']);
        $instance = $subject->getMethodInstance();

        self::assertNotSame($previous, $instance);
        self::assertInstanceOf(Mage_Payment_Model_Method_Purchaseorder::class, $instance);
        self::assertSame('purchaseorder', $instance->getCode());
        self::assertSame($instance, $subject->getMethodInstance());
    }

    /**
     * An instance set from outside is the caller's choice and is kept.
     */
    #[Group('Model')]
    public function testMethodInstanceSetFromOutsideIsKept(): void
    {
        $instance = new Mage_Payment_Model_Method_Purchaseorder();
        $subject = new Subject();
        $subject->setMethod('checkmo')->setMethodInstance($instance);

        self::assertSame($instance, $subject->getMethodInstance());
    }

    /**
     * A payment whose method was cleared keeps the instance it has.
     */
    #[Group('Model')]
    public function testMethodInstanceIsKeptWithoutAMethod(): void
    {
        $subject = new Subject();
        $subject->setMethod('checkmo');

        $instance = $subject->getMethodInstance();

        $subject->setMethod(null);

        self::assertSame($instance, $subject->getMethodInstance());
    }

    /**
     * An order payment of a method that is no longer installed keeps its display-only instance, which reports the
     * payment's method as its code.
     */
    #[Group('Model')]
    public function testUnavailableMethodOfAnOrderPaymentIsKept(): void
    {
        $payment = new Mage_Sales_Model_Order_Payment();
        $payment->setMethod('removed_gateway');

        $instance = $payment->getMethodInstance();
        $cached = $payment->getMethodInstance();

        $payment->setMethod('checkmo');

        $switched = $payment->getMethodInstance();

        self::assertInstanceOf(Mage_Payment_Model_Method_Unavailable::class, $instance);
        self::assertSame($instance, $cached);
        self::assertInstanceOf(Mage_Payment_Model_Method_Checkmo::class, $switched);
    }

    /**
     * An order payment drops an instance cached for another method as well.
     */
    #[Group('Model')]
    public function testOrderPaymentMethodInstanceFollowsAChangeOfTheMethod(): void
    {
        $payment = new Mage_Sales_Model_Order_Payment();
        $payment->setMethod('purchaseorder');

        $previous = $payment->getMethodInstance();

        $payment->setMethod('checkmo');

        $switched = $payment->getMethodInstance();

        // and still shows a method that is no longer installed
        $payment->setMethod('removed_gateway');

        $removed = $payment->getMethodInstance();

        self::assertInstanceOf(Mage_Payment_Model_Method_Purchaseorder::class, $previous);
        self::assertInstanceOf(Mage_Payment_Model_Method_Checkmo::class, $switched);
        self::assertInstanceOf(Mage_Payment_Model_Method_Unavailable::class, $removed);
    }

    /**
     * The configured model of a payment method need not extend the abstract method class: a model that implements
     * the method API on another base class is cached, and dropped after a change of the method, like any other.
     *
     * @param class-string<Subject> $paymentClass
     */
    #[Group('Model')]
    #[DataProvider('provideDuckTypedMethodModelData')]
    public function testMethodModelThatDoesNotExtendTheAbstractMethodIsCached(string $paymentClass): void
    {
        $code = 'duck_typed_test_method';
        $path = 'payment/' . $code . '/model';
        $store = Mage::app()->getStore();
        $config = Mage::app()->getConfig();
        $storePath = 'stores/' . $store->getCode();
        // setConfig() creates the store's payment node when the store has none (the admin store), and an empty
        // node left behind would make every later read of the store's payment configuration a string
        $hadPaymentNode = $config->getNode($storePath . '/payment') !== false;
        $store->setConfig($path, Varien_Object::class);

        try {
            $payment = new $paymentClass();
            if ($payment instanceof Mage_Sales_Model_Quote_Payment) {
                $payment->setQuote(new Mage_Sales_Model_Quote());
            }

            $payment->setMethod($code);

            $instance = $payment->getMethodInstance();

            self::assertSame(Varien_Object::class, $this->getClassName($instance));
            self::assertSame($payment, $instance->getInfoInstance());
            self::assertSame($instance, $payment->getMethodInstance());

            $payment->setMethod('checkmo');

            self::assertSame(Mage_Payment_Model_Method_Checkmo::class, $this->getClassName($payment->getMethodInstance()));
        } finally {
            $store->setConfig($path, null);
            if ($hadPaymentNode) {
                $methods = $config->getNode($storePath . '/payment');
                if ($methods !== false) {
                    unset($methods->{$code});
                }
            } else {
                $storeNode = $config->getNode($storePath);
                if ($storeNode !== false) {
                    unset($storeNode->payment);
                }
            }
        }
    }

    /**
     * Class of the object, which the declared return type of getMethodInstance() does not tell
     */
    private function getClassName(object $object): string
    {
        return $object::class;
    }
}
