<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

use Carbon\Carbon;

/**
 * Adminhtml transaction detail
 *
 * @package    Mage_Adminhtml
 *
 * @method $this  setCreatedAtHtml(string $value)
 * @method $this  setIsClosedHtml(string $value)
 * @method $this  setOrderIdUrlHtml(string $value)
 * @method $this  setOrderIncrementIdHtml(string $value)
 * @method $this  setParentTxnIdHtml(string $value)
 * @method $this  setParentTxnIdUrlHtml(string $value)
 * @method $this  setTxnIdHtml(string $value)
 * @method $this  setTxnTypeHtml(string $value)
 */
class Mage_Adminhtml_Block_Sales_Transactions_Detail extends Mage_Adminhtml_Block_Widget_Container
{
    /**
     * Transaction model
     *
     * @var Mage_Sales_Model_Order_Payment_Transaction
     */
    protected $_txn;

    /**
     * Add control buttons
     */
    public function __construct()
    {
        parent::__construct();

        $this->_txn = Mage::registry('current_transaction');

        $backUrl = ($this->_txn->getOrderUrl()) ? $this->_txn->getOrderUrl() : $this->getUrl('*/*/');
        $this->_addButton(self::BUTTON_TYPE_BACK, [
            'label'   => Mage::helper('sales')->__('Back'),
            'onclick' => Mage::helper('core/js')->getSetLocationJs($backUrl),
            'class'   => 'back',
        ]);

        if (Mage::getSingleton('admin/session')->isAllowed('sales/transactions/fetch')
            && $this->_txn->getOrderPaymentObject()->getMethodInstance()->canFetchTransactionInfo()
        ) {
            $this->_addButton('fetch', [
                'label'   => Mage::helper('sales')->__('Fetch'),
                'onclick' => Mage::helper('core/js')->getSetLocationJs($this->getUrl('*/*/fetch', ['_current' => true])),
                'class'   => 'button',
            ]);
        }
    }

    /**
     * Retrieve header text
     *
     * @return string
     */
    #[Override]
    public function getHeaderText()
    {
        return Mage::helper('sales')->__(
            'Transaction # %s | %s',
            $this->_txn->getTxnId(),
            $this->formatDate(
                $this->_txn->getCreatedAt(),
                Mage_Core_Model_Locale::FORMAT_TYPE_MEDIUM,
                true,
            ),
        );
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _toHtml()
    {
        $this->setTxnIdHtml(Mage::helper('adminhtml/sales')->escapeHtmlWithLinks(
            $this->_txn->getHtmlTxnId(),
            ['a'],
        ));

        $this->setParentTxnIdUrlHtml(
            $this->escapeHtml($this->getUrl('*/sales_transactions/view', ['txn_id' => $this->_txn->getParentId()])),
        );

        $this->setParentTxnIdHtml(
            $this->escapeHtml($this->_txn->getParentTxnId()),
        );

        $this->setOrderIncrementIdHtml($this->escapeHtml($this->_txn->getOrder()->getIncrementId()));

        $this->setTxnTypeHtml($this->escapeHtml($this->_txn->getTxnType()));

        $this->setOrderIdUrlHtml(
            $this->escapeHtml($this->getUrl('*/sales_order/view', ['order_id' => $this->_txn->getOrderId()])),
        );

        $this->setIsClosedHtml(
            ($this->_txn->getIsClosed()) ? Mage::helper('sales')->__('Yes') : Mage::helper('sales')->__('No'),
        );

        $createdAt = (Carbon::parse($this->_txn->getCreatedAt())->getTimestamp())
            ? $this->formatDate($this->_txn->getCreatedAt(), Mage_Core_Model_Locale::FORMAT_TYPE_MEDIUM, true)
            : $this->__('N/A');
        $this->setCreatedAtHtml($this->escapeHtml($createdAt));

        return parent::_toHtml();
    }
    /**
     * @return string|null
     */
    public function getCreatedAtHtml()
    {
        return $this->getDataByKey('created_at_html');
    }
    /**
     * @return string|null
     */
    public function getIsClosedHtml()
    {
        return $this->getDataByKey('is_closed_html');
    }
    /**
     * @return string|null
     */
    public function getOrderIdUrlHtml()
    {
        return $this->getDataByKey('order_id_url_html');
    }
    /**
     * @return string|null
     */
    public function getOrderIncrementIdHtml()
    {
        return $this->getDataByKey('order_increment_id_html');
    }
    /**
     * @return string|null
     */
    public function getParentTxnIdHtml()
    {
        return $this->getDataByKey('parent_txn_id_html');
    }
    /**
     * @return string|null
     */
    public function getParentTxnIdUrlHtml()
    {
        return $this->getDataByKey('parent_txn_id_url_html');
    }
    /**
     * @return string|null
     */
    public function getTxnIdHtml()
    {
        return $this->getDataByKey('txn_id_html');
    }
    /**
     * @return string|null
     */
    public function getTxnTypeHtml()
    {
        return $this->getDataByKey('txn_type_html');
    }
}
