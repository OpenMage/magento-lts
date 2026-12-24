<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Directory
 */

declare(strict_types=1);

/**
 * Currency rate import model (European Central Bank reference rates from a
 * Frankfurter-compatible endpoint at allratestoday.com, no API key needed)
 *
 * @package    Mage_Directory
 */
class Mage_Directory_Model_Currency_Import_Allratestoday extends Mage_Directory_Model_Currency_Import_Abstract
{
    /**
     * XML path to timeout setting
     */
    public const XML_PATH_ALLRATESTODAY_TIMEOUT = 'currency/allratestoday/timeout';

    /**
     * URL template for currency rates import
     *
     * @var string
     */
    protected $_url = 'https://allratestoday.com/api/compat/frankfurter/latest?from={{CURRENCY_FROM}}&to={{CURRENCY_TO}}';

    /**
     * Information messages stack
     *
     * @var list<string>
     */
    protected $_messages = [];

    /**
     * HTTP client
     *
     * @var Varien_Http_Client
     */
    protected $_httpClient;

    /**
     * Create and set HTTP Client
     */
    public function __construct()
    {
        $this->_httpClient = new Varien_Http_Client();
    }

    /**
     * Not used: rates are fetched per base currency in fetchRates()
     *
     * @param  string $currencyFrom
     * @param  string $currencyTo
     * @return float
     */
    protected function _convert($currencyFrom, $currencyTo)
    {
        return 1.0;
    }

    /**
     * Fetching of the currency rates data, one request per base currency
     *
     * @return array<array<string, null|float>>
     */
    #[Override]
    public function fetchRates()
    {
        $data = [];
        $currencies = $this->_getCurrencyCodes();
        $defaultCurrencies = $this->_getDefaultCurrencyCodes();

        foreach ($defaultCurrencies as $currencyFrom) {
            $data[$currencyFrom] = $this->fetchRatesForBase($currencyFrom, $currencies);
            ksort($data[$currencyFrom]);
        }

        return $data;
    }

    /**
     * Rates from one base currency to the given currencies, null where the
     * reference table has no rate
     *
     * @param  array<string>             $currenciesTo
     * @return array<string, null|float>
     */
    protected function fetchRatesForBase(string $currencyFrom, array $currenciesTo): array
    {
        $url = str_replace(
            ['{{CURRENCY_FROM}}', '{{CURRENCY_TO}}'],
            [$currencyFrom, implode(',', $currenciesTo)],
            $this->_url,
        );

        $response = $this->getServiceResponse($url);
        $rates = [];
        $data = [];
        if (isset($response['rates']) && is_array($response['rates'])) {
            $rates = $response['rates'];
        } else {
            $this->_messages[] = Mage::helper('directory')->__('Cannot retrieve rate from %s.', $url);
        }

        foreach ($currenciesTo as $currencyTo) {
            if ($currencyFrom === $currencyTo) {
                $data[$currencyTo] = $this->_numberFormat(1.0);
            } elseif (!isset($rates[$currencyTo]) || !is_numeric($rates[$currencyTo])) {
                if ($rates !== []) {
                    $this->_messages[] = Mage::helper('directory')
                        ->__("We can't retrieve a rate from %s for %s.", $url, $currencyTo);
                }
                $data[$currencyTo] = null;
            } else {
                $data[$currencyTo] = $this->_numberFormat((float) $rates[$currencyTo]);
            }
        }

        return $data;
    }

    /**
     * Decoded JSON response from the service, retried once on a connection error
     *
     * @return array<mixed>
     */
    protected function getServiceResponse(string $url, int $retry = 0): array
    {
        try {
            $jsonResponse = $this->_httpClient
                ->setUri($url)
                ->setConfig(['timeout' => Mage::getStoreConfigAsInt(self::XML_PATH_ALLRATESTODAY_TIMEOUT)])
                ->request('GET')
                ->getBody();

            $response = json_decode($jsonResponse, true);

            return is_array($response) ? $response : [];
        } catch (Exception) {
            if ($retry === 0) {
                return $this->getServiceResponse($url, 1);
            }
        }

        return [];
    }
}
