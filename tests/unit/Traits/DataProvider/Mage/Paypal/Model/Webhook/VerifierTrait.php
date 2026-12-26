<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Paypal\Model\Webhook;

use Mage_Paypal_Model_Webhook_Verifier as Subject;

trait VerifierTrait
{
    /**
     * @return array<string, array{0: array<string, null|string>, 1: array<string, string>}>
     */
    public static function provideRequiredHeadersData(): array
    {
        return [
            'lowercase names and trimmed values' => [
                [
                    'paypal-auth-algo'         => ' SHA256withRSA ',
                    'paypal-cert-url'          => ' https://api-m.paypal.com/certs/test ',
                    'paypal-transmission-id'   => ' transmission-id ',
                    'paypal-transmission-sig'  => ' signature ',
                    'paypal-transmission-time' => ' 2026-05-19T12:00:00Z ',
                ],
                [
                    Subject::HEADER_AUTH_ALGO         => 'SHA256withRSA',
                    Subject::HEADER_CERT_URL          => 'https://api-m.paypal.com/certs/test',
                    Subject::HEADER_TRANSMISSION_ID   => 'transmission-id',
                    Subject::HEADER_TRANSMISSION_SIG  => 'signature',
                    Subject::HEADER_TRANSMISSION_TIME => '2026-05-19T12:00:00Z',
                ],
            ],
        ];
    }

    /**
     * @return array<string, array{0: bool, 1: array<string, mixed>}>
     */
    public static function provideVerificationResponses(): array
    {
        return [
            'success' => [true, ['verification_status' => Subject::VERIFICATION_SUCCESS]],
            'failure' => [false, ['verification_status' => 'FAILURE']],
            'missing status' => [false, []],
        ];
    }

    /**
     * @return array<string, array{0: array<string, string>, 1?: bool}>
     */
    public static function provideHeadersFailingThePrechecks(): array
    {
        return [
            'unknown algorithm'           => [['PAYPAL-AUTH-ALGO' => 'none']],
            'cert on another host'        => [['PAYPAL-CERT-URL' => 'https://evil.example/certs/CERT-1']],
            'cert on a lookalike host'    => [['PAYPAL-CERT-URL' => 'https://api.paypal.com.evil.example/certs/CERT-1']],
            'cert over plain http'        => [['PAYPAL-CERT-URL' => 'http://api-m.paypal.com/v1/notifications/certs/CERT-1']],
            'live cert on a sandbox store' => [[], true],
            'transmission time unreadable' => [['PAYPAL-TRANSMISSION-TIME' => 'yesterday-ish']],
            'transmission time too old'   => [['PAYPAL-TRANSMISSION-TIME' => '2026-05-01T12:00:00Z']],
            'transmission time in the future' => [['PAYPAL-TRANSMISSION-TIME' => '2026-05-19T13:00:00Z']],
        ];
    }
}
