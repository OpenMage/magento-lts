<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Usa\Model\Shipping\Carrier;

use Mage;
use Mage_Shipping_Model_Rate_Request;
use Mage_Usa_Model_Shipping_Carrier_Abstract;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Usa\Model\Shipping\Carrier\DhlTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;
use Varien_Object;

final class DhlTest extends OpenMageTest
{
    use DhlTrait;

    /**
     * A rate request built from a cart estimate has no street, which must not raise a deprecation in either DHL carrier
     */
    #[DataProvider('provideSetRequestDestStreetData')]
    public function testSetRequestDestStreet(string $carrierModel, string $expected, ?string $street): void
    {
        $carrier = Mage::getModel($carrierModel);
        self::assertInstanceOf(Mage_Usa_Model_Shipping_Carrier_Abstract::class, $carrier);

        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_DEPRECATED);
        try {
            $carrier->setRequest(new Mage_Shipping_Model_Rate_Request([
                'dest_country_id' => 'US',
                'dest_postcode' => '90210',
                'dest_street' => $street,
                'package_value' => 10,
                'package_weight' => 1,
            ]));
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
        $rawRequest = (new ReflectionProperty($carrier, '_rawRequest'))->getValue($carrier);
        self::assertInstanceOf(Varien_Object::class, $rawRequest);
        self::assertSame($expected, $rawRequest->getDestStreet());
    }
}
