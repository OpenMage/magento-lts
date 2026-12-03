<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Paypal\Model\Express;

trait AddressImporterTrait
{
    /**
     * @return array<string, array{null|array<string, string>, array{string, string}}>
     */
    public static function provideShippingNames(): array
    {
        return [
            'PayPal shipping name differs from the payer' => [['full_name' => 'Sandbox Customer'], ['Sandbox', 'Customer']],
            'shipping name of three words'                => [['full_name' => 'Mary Ann Smith'], ['Mary', 'Ann Smith']],
            'no shipping name'                            => [null, ['John', 'Doe']],
            'blank shipping name'                         => [['full_name' => '  '], ['John', 'Doe']],
        ];
    }
}
