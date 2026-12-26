<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Usa\Controllers;

use PHPUnit\Framework\Attributes\Group;
use Mage_Core_Controller_Request_Http;
use Mage_Usa_AddressController as Subject;
use Mage_Usa_Model_Shipping_Carrier_Usps_Address_Service;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionProperty;

/**
 * Accepting a USPS address suggestion does not write the posted address to the cart. The checkout step saves it,
 * which also requests new shipping rates.
 */
final class AddressControllerTest extends OpenMageTest
{
    #[Group('Controller')]
    public function testApplyDoesNothingWhenVerificationIsDisabled(): void
    {
        $result = $this->dispatchApply(false);

        self::assertFalse($result['success']);
        self::assertSame('Address verification is disabled.', $result['message']);
        self::assertArrayNotHasKey('address', $result);
    }

    #[Group('Controller')]
    public function testApplyDoesNotWriteTheQuote(): void
    {
        $result = $this->dispatchApply(true);

        self::assertTrue($result['success']);
        self::assertSame(
            ['street1' => '1 Main St', 'street2' => '', 'city' => 'Juneau', 'region' => 'AK', 'postcode' => '99801'],
            $result['address'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function dispatchApply(bool $enabled): array
    {
        $service = $this->createPartialMock(
            Mage_Usa_Model_Shipping_Carrier_Usps_Address_Service::class,
            ['isEnabled', 'applyCorrectionToQuote', 'applyCorrection'],
        );
        $service->method('isEnabled')->willReturn($enabled);
        $service->expects(self::never())->method('applyCorrectionToQuote');
        $service->expects(self::never())->method('applyCorrection');

        $request = new Mage_Core_Controller_Request_Http();
        $request->setPost(['street1' => ' 1 Main St ', 'city' => 'Juneau', 'region' => 'AK', 'postcode' => '99801']);

        $result = null;
        $subject = $this->createPartialMock(Subject::class, ['_validateFormKey', '_getAddressService', '_sendJsonResponse']);
        $subject->method('_validateFormKey')->willReturn(true);
        $subject->method('_getAddressService')->willReturn($service);
        $subject->expects(self::once())->method('_sendJsonResponse')
            ->willReturnCallback(static function (array $data) use (&$result): void {
                $result = $data;
            });
        (new ReflectionProperty($subject, '_request'))->setValue($subject, $request);

        $subject->applyAction();

        self::assertIsArray($result);
        return $result;
    }
}
