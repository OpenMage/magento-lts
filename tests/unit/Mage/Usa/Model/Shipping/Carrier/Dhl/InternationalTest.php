<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Usa\Model\Shipping\Carrier\Dhl;

use Mage;
use Mage_Shipping_Model_Rate_Request;
use Mage_Usa_Model_Shipping_Carrier_Dhl_International as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Usa\Model\Shipping\Carrier\Dhl\InternationalTrait;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionProperty;
use Varien_Object;

final class InternationalTest extends OpenMageTest
{
    use InternationalTrait;

    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('usa/shipping_carrier_dhl_international');
    }

    /**
     * A rate request built from a cart estimate has no street, which must not raise a deprecation
     */
    #[DataProvider('provideSetRequestDestStreetData')]
    public function testSetRequestDestStreet(string $expected, ?string $street): void
    {
        $deprecations = [];
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_DEPRECATED);
        try {
            self::$subject->setRequest(new Mage_Shipping_Model_Rate_Request([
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
        $rawRequest = (new ReflectionProperty(self::$subject, '_rawRequest'))->getValue(self::$subject);
        self::assertInstanceOf(Varien_Object::class, $rawRequest);
        self::assertSame($expected, $rawRequest->getDestStreet());
    }
}
