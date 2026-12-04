<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Paypal
 */

declare(strict_types=1);

use Carbon\Carbon;

class Mage_Paypal_Model_Webhook_Verifier
{
    public const HEADER_AUTH_ALGO = 'PAYPAL-AUTH-ALGO';

    public const HEADER_CERT_URL = 'PAYPAL-CERT-URL';

    public const HEADER_TRANSMISSION_ID = 'PAYPAL-TRANSMISSION-ID';

    public const HEADER_TRANSMISSION_SIG = 'PAYPAL-TRANSMISSION-SIG';

    public const HEADER_TRANSMISSION_TIME = 'PAYPAL-TRANSMISSION-TIME';

    public const VERIFY_ENDPOINT = '/v1/notifications/verify-webhook-signature';

    public const VERIFICATION_SUCCESS = 'SUCCESS';

    private const ALLOWED_AUTH_ALGOS = ['SHA256withRSA'];

    private const CERT_HOSTS_LIVE = ['api.paypal.com', 'api-m.paypal.com'];

    private const CERT_HOSTS_SANDBOX = ['api.sandbox.paypal.com', 'api-m.sandbox.paypal.com'];

    // PayPal keeps retrying a delivery for about three days, and may resend the original transmission time.
    private const MAX_TRANSMISSION_AGE_SECONDS = 4 * 86400;

    private const MAX_TRANSMISSION_CLOCK_SKEW_SECONDS = 600;

    /**
     * @var string[]
     */
    public const REQUIRED_HEADERS = [
        self::HEADER_AUTH_ALGO,
        self::HEADER_CERT_URL,
        self::HEADER_TRANSMISSION_ID,
        self::HEADER_TRANSMISSION_SIG,
        self::HEADER_TRANSMISSION_TIME,
    ];

    private readonly Mage_Paypal_Model_Api $api;

    private readonly Mage_Paypal_Model_Config $config;

    /**
     * Mage::getModel() always passes its (empty) arguments array as the first constructor argument.
     *
     * @param null|array<mixed>|Mage_Paypal_Model_Api $api
     */
    public function __construct(null|array|Mage_Paypal_Model_Api $api = null, ?Mage_Paypal_Model_Config $config = null)
    {
        $this->api = $api instanceof Mage_Paypal_Model_Api ? $api : Mage::getSingleton('paypal/api');
        $this->config = $config ?? Mage::getSingleton('paypal/config');
    }

    /**
     * Verify a PayPal webhook signature through PayPal's REST verification endpoint. $rawBody is the request body
     * exactly as PayPal sent it.
     *
     * @param array<string, null|string> $headers
     */
    public function verify(array $headers, string $rawBody): bool
    {
        $normalizedHeaders = $this->extractRequiredHeaders($headers);
        $this->assertPlausibleHeaders($normalizedHeaders);
        $webhookId = $this->config->getWebhookId();
        if ($webhookId === '') {
            throw new InvalidArgumentException('PayPal webhook ID is not configured.');
        }

        $response = $this->api->postPaypalRest(
            self::VERIFY_ENDPOINT,
            $this->buildVerificationRequest($normalizedHeaders, $webhookId, $rawBody),
        );

        return ($response['verification_status'] ?? null) === self::VERIFICATION_SUCCESS;
    }

    /**
     * Cheap local checks, so a forged request does not cost a call to PayPal.
     *
     * @param array<string, string> $normalizedHeaders
     */
    private function assertPlausibleHeaders(array $normalizedHeaders): void
    {
        if (!in_array($normalizedHeaders[self::HEADER_AUTH_ALGO], self::ALLOWED_AUTH_ALGOS, true)) {
            throw new InvalidArgumentException('Unsupported PayPal webhook signature algorithm.');
        }

        $certUrl = parse_url($normalizedHeaders[self::HEADER_CERT_URL]);
        $certHosts = $this->config->isSandbox() ? self::CERT_HOSTS_SANDBOX : self::CERT_HOSTS_LIVE;
        if (!is_array($certUrl)
            || ($certUrl['scheme'] ?? '') !== 'https'
            || !in_array(strtolower($certUrl['host'] ?? ''), $certHosts, true)
            || isset($certUrl['port']) || isset($certUrl['user'])
        ) {
            throw new InvalidArgumentException('PayPal webhook certificate URL is not on a PayPal host.');
        }

        try {
            $transmittedAt = Carbon::parse($normalizedHeaders[self::HEADER_TRANSMISSION_TIME])->getTimestamp();
        } catch (Exception) {
            throw new InvalidArgumentException('PayPal webhook transmission time is not a valid time.');
        }

        $age = Carbon::now()->getTimestamp() - $transmittedAt;
        if ($age > self::MAX_TRANSMISSION_AGE_SECONDS || $age < -self::MAX_TRANSMISSION_CLOCK_SKEW_SECONDS) {
            throw new InvalidArgumentException('PayPal webhook transmission time is outside the accepted window.');
        }
    }

    /**
     * Build the verification request with the webhook event embedded verbatim.
     *
     * PayPal verifies the signature against the event as it was sent. A json_decode()/json_encode() round trip
     * turns empty objects into empty arrays, which makes an authentic event fail verification.
     *
     * @param array<string, string> $normalizedHeaders
     */
    public function buildVerificationRequest(array $normalizedHeaders, string $webhookId, string $rawBody): string
    {
        $rawBody = trim($rawBody);
        if (!str_starts_with($rawBody, '{') || !is_array(json_decode($rawBody, true))) {
            throw new InvalidArgumentException('PayPal webhook body is not a JSON object.');
        }

        $request = json_encode([
            'auth_algo'         => $normalizedHeaders[self::HEADER_AUTH_ALGO],
            'cert_url'          => $normalizedHeaders[self::HEADER_CERT_URL],
            'transmission_id'   => $normalizedHeaders[self::HEADER_TRANSMISSION_ID],
            'transmission_sig'  => $normalizedHeaders[self::HEADER_TRANSMISSION_SIG],
            'transmission_time' => $normalizedHeaders[self::HEADER_TRANSMISSION_TIME],
            'webhook_id'        => $webhookId,
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($request)) {
            throw new InvalidArgumentException('Failed to encode the PayPal webhook verification request.');
        }

        return substr($request, 0, -1) . ',"webhook_event":' . $rawBody . '}';
    }

    /**
     * @param  array<string, null|string> $headers
     * @return array<string, string>
     */
    public function extractRequiredHeaders(array $headers): array
    {
        $normalized = [];
        foreach ($headers as $name => $value) {
            $normalized[strtoupper((string) $name)] = is_string($value) ? trim($value) : '';
        }

        $required = [];
        foreach (self::REQUIRED_HEADERS as $header) {
            $value = $normalized[$header] ?? '';
            if ($value === '') {
                throw new InvalidArgumentException(sprintf('Missing required PayPal webhook header: %s', $header));
            }

            $required[$header] = $value;
        }

        return $required;
    }
}
