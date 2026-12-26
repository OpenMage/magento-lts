<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Sales\Model\Service;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Core_Exception;
use Mage_Core_Model_App;
use Mage_Sales_Model_Quote;
use Mage_Sales_Model_Service_Quote as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Sales\Model\Service\QuoteMinimumOrderAmountTrait;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Every storefront order is refused when the cart does not reach the Minimum Order Amount: the cart can change after
 * the cart and checkout pages checked it, and PayPal Express places orders without the onepage checkout. Orders that
 * an admin creates, API orders and the multishipping checkout, which has its own rule, are not checked here.
 */
final class QuoteMinimumOrderAmountTest extends OpenMageTest
{
    use QuoteMinimumOrderAmountTrait;

    #[DataProvider('provideMinimumOrderAmount')]
    #[Group('Model')]
    public function testValidateMinimumOrderAmount(
        bool $minimumReached,
        bool $superMode,
        bool $multishipping,
        bool $adminStore,
        bool $refused,
    ): void {
        $quote = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote::class, ['validateMinimumAmount' => $minimumReached]);
        $quote->setIsSuperMode($superMode)->setIsMultiShipping($multishipping);

        if ($refused) {
            $this->expectException(Mage_Core_Exception::class);
            $this->expectExceptionMessage('Subtotal must exceed minimum order amount');
        }

        // the current store acts as the admin store, which API requests run in
        $store = Mage::app()->getStore();
        $storeId = $store->getId();
        if ($adminStore) {
            $store->setId(Mage_Core_Model_App::ADMIN_STORE_ID);
        }

        try {
            $subject = new Subject($quote);
            self::assertSame($subject, $subject->validateMinimumOrderAmount());
        } finally {
            $store->setId($storeId);
        }
    }

    /**
     * The order is refused before it is created, also where the onepage checkout is not involved (PayPal Express)
     */
    #[Group('Model')]
    public function testSubmitRefusesOrderBelowMinimumAmount(): void
    {
        $quote = $this->getMockWithCalledMethods(Mage_Sales_Model_Quote::class, [
            'validateMinimumAmount' => false,
            'isVirtual' => true,
            'hasRecurringItems' => false,
            'getAllVisibleItems' => [],
        ]);
        $quote->expects(self::never())->method('isVirtual');

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('Subtotal must exceed minimum order amount');

        (new Subject($quote))->submitNominalItems();
    }
}
