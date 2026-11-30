<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Paypal
 */

declare(strict_types=1);

use PaypalServerSdkLib\Http\ApiResponse;
use PaypalServerSdkLib\Models\{
    PaymentAuthorization,
    Refund,
    PaypalWalletResponse
};

/**
 * PayPal Transaction Management Handler
 * Handles transaction creation and payment updates
 */
class Mage_Paypal_Model_Transaction extends Mage_Core_Model_Abstract
{
    public const PAYPAL_PAYMENT_STATUS = 'paypal_payment_status';

    public const PAYPAL_PAYMENT_AUTHORIZATION_ID = 'paypal_payment_authorization_id';

    public const PAYPAL_PAYMENT_AUTHORIZATION_EXPIRATION_TIME = 'paypal_payment_authorization_expires_time';

    /**
     * Create refund transaction record
     */
    public function createRefundTransaction(Varien_Object $payment, ApiResponse $response): void
    {
        $result = $response->getResult();
        $transaction = $this->getTransaction();
        /**
         * @var Mage_Sales_Model_Order_Payment $payment
         */
        $transaction->setOrderPaymentObject($payment)
            ->setTxnId($result->getId())
            ->setParentTxnId($payment->getParentTransactionId())
            ->setTxnType(Mage_Sales_Model_Order_Payment_Transaction::TYPE_REFUND)
            ->setIsClosed(1)
            ->setAdditionalInformation(
                Mage_Sales_Model_Order_Payment_Transaction::RAW_DETAILS,
                $this->getHelper()->prepareRawDetails($response->getBody()),
            );

        $transaction->save();
    }

    /**
     * Create capture transaction record
     */
    public function createCaptureTransaction(Varien_Object $payment, ApiResponse $response, string $authorizationId): void
    {
        $result = $response->getResult();
        $transaction = $this->getTransaction();
        /**
         * @var Mage_Sales_Model_Order_Payment $payment
         */
        $transaction->setOrderPaymentObject($payment)
            ->setTxnId($result->getId())
            ->setParentTxnId($authorizationId)
            ->setTxnType(Mage_Sales_Model_Order_Payment_Transaction::TYPE_CAPTURE)
            ->setIsClosed(1)
            ->setAdditionalInformation(
                Mage_Sales_Model_Order_Payment_Transaction::RAW_DETAILS,
                $this->getHelper()->prepareRawDetails($response->getBody()),
            );

        $transaction->save();
    }

    /**
     * Create void transaction record.
     *
     * The void is recorded as a child of the authorization transaction (per
     * Magento convention), and the authorization transaction is then closed.
     */
    public function createVoidTransaction(Varien_Object $payment, ApiResponse $response, string $authorizationId): void
    {
        $transaction = $this->getTransaction();
        /**
         * @var Mage_Sales_Model_Order_Payment $payment
         */
        $transaction->setOrderPaymentObject($payment)
            ->setTxnId($authorizationId . '-void')
            ->setParentTxnId($authorizationId)
            ->setTxnType(Mage_Sales_Model_Order_Payment_Transaction::TYPE_VOID)
            ->setIsClosed(1)
            ->setAdditionalInformation(
                Mage_Sales_Model_Order_Payment_Transaction::RAW_DETAILS,
                $this->getHelper()->prepareRawDetails($response->getBody()),
            );
        $transaction->save();

        $authTxn = $this->getTransaction()->setOrderPaymentObject($payment)->loadByTxnId($authorizationId);
        if ($authTxn->getId()) {
            $authTxn->setIsClosed(1);
            $authTxn->save();
        }
    }

    /**
     * Update payment object after successful capture
     */
    public function updatePaymentAfterCapture(
        Mage_Sales_Model_Order_Payment|Mage_Sales_Model_Quote_Payment $payment,
        ApiResponse $response,
        string $captureId
    ): void {
        $result = $response->getResult();
        $payment->setMethod('paypal')
            ->setPaypalCorrelationId($captureId)
            ->setTransactionId($captureId)
            ->setIsTransactionClosed(true)
            ->setAdditionalInformation(
                Mage_Sales_Model_Order_Payment_Transaction::RAW_DETAILS,
                $this->getHelper()->prepareRawDetails($response->getBody()),
            );
        $paymentSource = $result->getPaymentSource();
        if (isset($paymentSource) && $paymentSource->getPaypal() instanceof PaypalWalletResponse) {
            $paypalWallet = $paymentSource->getPaypal();
            $payment->setPaypalPayerId($paypalWallet->getAccountId())
                ->setPaypalPayerStatus($paypalWallet->getAccountStatus());
        }

        // Record the amount PayPal captured as the authoritative refund ceiling.
        $capturedAmount = $this->getHelper()->extractCaptureAmount($result);
        if ($capturedAmount !== null) {
            $payment->setAdditionalInformation(Mage_Paypal_Model_Payment::PAYPAL_CAPTURED_AMOUNT, $capturedAmount);
        }

        $payment->save();
    }

    /**
     * Update payment object after successful authorization
     */
    public function updatePaymentAfterAuthorization(Mage_Sales_Model_Quote_Payment $payment, ApiResponse $response): void
    {
        $result = $response->getResult();
        $authorization = $result->getPurchaseUnits()[0]->getPayments()->getAuthorizations()[0];
        $paymentSource = $result->getPaymentSource();

        if ($paymentSource->getPaypal() instanceof PaypalWalletResponse) {
            $paypalWallet = $paymentSource->getPaypal();
            $payment->setPaypalPayerId($paypalWallet->getAccountId())
                ->setPaypalPayerStatus($paypalWallet->getAccountStatus());
        }

        // Key by key: the array form replaces all additional_information, including the checkout markers.
        $payment->setAdditionalInformation(self::PAYPAL_PAYMENT_STATUS, $authorization->getStatus())
            ->setAdditionalInformation(self::PAYPAL_PAYMENT_AUTHORIZATION_ID, $authorization->getId())
            ->setAdditionalInformation(self::PAYPAL_PAYMENT_AUTHORIZATION_EXPIRATION_TIME, $authorization->getExpirationTime())
            ->setAdditionalInformation(
                Mage_Sales_Model_Order_Payment_Transaction::RAW_DETAILS,
                $this->getHelper()->prepareRawDetails($response->getBody()),
            );
        $payment->save();
    }

    /**
     * @throws Mage_Paypal_Model_Exception
     */
    public function recordReauthorization(
        Mage_Sales_Model_Order_Payment $payment,
        ApiResponse $response,
        string $previousAuthorizationId
    ): string {
        $result = $response->getResult();
        $authorizationId = $result instanceof PaymentAuthorization ? (string) $result->getId() : '';
        if ($authorizationId === '') {
            throw new Mage_Paypal_Model_Exception(
                Mage::helper('paypal')->__('PayPal did not return the new authorization ID.'),
            );
        }

        // Without an expiry from PayPal, keep the previous one: the cron would otherwise count 29 days from now
        $expirationTime = (string) $result->getExpirationTime();
        if ($expirationTime === '') {
            $expirationTime = (string) $payment->getAdditionalInformation(self::PAYPAL_PAYMENT_AUTHORIZATION_EXPIRATION_TIME);
        }

        $payment->setAdditionalInformation(self::PAYPAL_PAYMENT_STATUS, $result->getStatus())
            ->setAdditionalInformation(self::PAYPAL_PAYMENT_AUTHORIZATION_ID, $authorizationId)
            ->setAdditionalInformation(self::PAYPAL_PAYMENT_AUTHORIZATION_EXPIRATION_TIME, $expirationTime)
            ->setLastTransId($authorizationId);

        $transaction = $this->getTransaction()
            ->setOrderPaymentObject($payment)
            ->setTxnId($authorizationId)
            ->setParentTxnId($previousAuthorizationId)
            ->setTxnType(Mage_Sales_Model_Order_Payment_Transaction::TYPE_AUTH)
            ->setIsClosed(0)
            ->setAdditionalInformation(self::PAYPAL_PAYMENT_AUTHORIZATION_ID, $authorizationId)
            ->setAdditionalInformation(self::PAYPAL_PAYMENT_AUTHORIZATION_EXPIRATION_TIME, $expirationTime)
            ->setAdditionalInformation(
                Mage_Sales_Model_Order_Payment_Transaction::RAW_DETAILS,
                $this->getHelper()->prepareRawDetails($response->getBody()),
            );
        $transaction->save();

        $previous = $this->getTransaction()->setOrderPaymentObject($payment)->loadByTxnId($previousAuthorizationId);
        if ((int) $previous->getId() > 0) {
            $previous->setIsClosed(1)->save();
        }

        return $authorizationId;
    }

    /**
     * Update payment after refund
     */
    public function updatePaymentAfterRefund(Varien_Object $payment, Refund $result): void
    {
        $payment->setTransactionId($result->getId())
            ->setIsTransactionClosed(1)
            ->setShouldCloseParentTransaction(1)
            ->setSkipTransactionCreation(true);
    }

    /**
     * Update payment after authorized capture
     */
    public function updatePaymentAfterAuthorizedCapture(Varien_Object $payment, ApiResponse $response, string $authorizationId): void
    {
        /**
         * @var Mage_Sales_Model_Order_Payment $payment
         */
        $result = $response->getResult();
        $captureId = $result->getId();
        $additionalInfo = $payment->getAdditionalInformation();
        unset($additionalInfo[self::PAYPAL_PAYMENT_STATUS]);
        unset($additionalInfo[self::PAYPAL_PAYMENT_AUTHORIZATION_ID]);
        unset($additionalInfo[self::PAYPAL_PAYMENT_AUTHORIZATION_EXPIRATION_TIME]);
        $payment->setAdditionalInformation($additionalInfo);
        $payment->setTransactionId($captureId)
            ->setParentTransactionId($authorizationId)
            ->setIsTransactionClosed(true)
            ->setShouldCloseParentTransaction(true)
            ->setAdditionalInformation(
                Mage_Sales_Model_Order_Payment_Transaction::RAW_DETAILS,
                $this->getHelper()->prepareRawDetails($response->getBody()),
            );

        // Record the amount PayPal captured as the authoritative refund ceiling.
        $capturedAmount = $result->getAmount();
        if ($capturedAmount !== null) {
            $payment->setAdditionalInformation(
                Mage_Paypal_Model_Payment::PAYPAL_CAPTURED_AMOUNT,
                (float) $capturedAmount->getValue(),
            );
        }
    }

    /**
     * Update payment after void
     */
    public function updatePaymentAfterVoid(Varien_Object $payment): void
    {
        $additionalInfo = $payment->getAdditionalInformation();
        unset($additionalInfo[self::PAYPAL_PAYMENT_STATUS]);
        unset($additionalInfo[self::PAYPAL_PAYMENT_AUTHORIZATION_ID]);
        unset($additionalInfo[self::PAYPAL_PAYMENT_AUTHORIZATION_EXPIRATION_TIME]);
        $payment->setAdditionalInformation($additionalInfo);
        $payment->setIsTransactionClosed(1)
            ->setShouldCloseParentTransaction(1)
            ->setSkipTransactionCreation(true);
    }

    /**
     * Update expired transaction record
     */
    public function updateExpiredTransaction(Varien_Object $payment): void
    {
        $transaction = $this->getTransaction();

        // Capture the original authorization txn id before it is overwritten.
        $authorizationTxnId = (string) $payment->getLastTransId();
        $expiredTxnId       = $authorizationTxnId . '-expired';

        /**
         * @var Mage_Sales_Model_Order_Payment $payment
         */
        $transaction->setOrderPaymentObject($payment)
            ->setTxnId($expiredTxnId)
            ->setParentTxnId($authorizationTxnId)
            ->setTxnType(Mage_Sales_Model_Order_Payment_Transaction::TYPE_VOID)
            ->setIsClosed(1);
        $transaction->save();

        $payment->setLastTransId($expiredTxnId)
            ->setAdditionalInformation(self::PAYPAL_PAYMENT_STATUS, 'EXPIRED')
            ->save();

        // Close the original authorization transaction, not the expired marker.
        $authTxn = $this->getTransaction()->setOrderPaymentObject($payment)->loadByTxnId($authorizationTxnId);
        if ($authTxn->getId()) {
            $authTxn->setIsClosed(1);
            $authTxn->save();
        }
    }

    /**
     * Get order payment transaction model
     *
     * @throws Mage_Paypal_Model_Exception
     */
    public function getTransaction(): Mage_Sales_Model_Order_Payment_Transaction
    {
        return Mage::getModel('sales/order_payment_transaction');
    }

    /**
     * Get PayPal Helper instance
     */
    private function getHelper(): Mage_Paypal_Model_Helper
    {
        return Mage::getSingleton('paypal/helper');
    }
}
