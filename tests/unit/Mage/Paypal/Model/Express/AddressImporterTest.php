<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Paypal\Model\Express;

use Mage;
use Mage_Paypal_Model_Express_AddressImporter as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Paypal\Model\Express\AddressImporterTrait;

final class AddressImporterTest extends OpenMageTest
{
    use AddressImporterTrait;

    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = Mage::getModel('paypal/express_addressImporter');
    }

    /**
     * @dataProvider provideShippingNames
     * @param null|array<string, string> $shippingName
     * @param array{string, string}      $expectedShippingName
     * @group Model
     */
    public function testShippingAddressTakesPaypalShippingName(?array $shippingName, array $expectedShippingName): void
    {
        $shipping = [
            'address' => [
                'address_line_1' => '1 Main St',
                'admin_area_2' => 'San Jose',
                'admin_area_1' => 'CA',
                'postal_code' => '95131',
                'country_code' => 'US',
            ],
        ];
        if ($shippingName !== null) {
            $shipping['name'] = $shippingName;
        }

        $details = [
            'id' => 'ORDER-1',
            'payment_source' => ['paypal' => [
                'email_address' => 'buyer@example.com',
                'name' => ['given_name' => 'John', 'surname' => 'Doe'],
            ]],
            'purchase_units' => [['shipping' => $shipping]],
        ];
        $quote = Mage::getModel('sales/quote');

        self::assertTrue($this->subject->importFromOrderDetails($quote, (string) json_encode($details)));

        $shippingAddress = $quote->getShippingAddress();
        self::assertSame($expectedShippingName, [$shippingAddress->getFirstname(), $shippingAddress->getLastname()]);
        $billingAddress = $quote->getBillingAddress();
        self::assertSame(['John', 'Doe'], [$billingAddress->getFirstname(), $billingAddress->getLastname()]);
    }
}
