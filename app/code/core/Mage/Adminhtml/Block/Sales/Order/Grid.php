<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

use Mage_Adminhtml_Block_Widget_Grid_Massaction_Abstract as MassAction;

/**
 * Adminhtml sales orders grid
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Block_Sales_Order_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    protected string $_eventPrefix = 'adminhtml_sales_order_grid';

    public function __construct()
    {
        parent::__construct();
        $this->setId('sales_order_grid');
        $this->setUseAjax(true);
        $this->setDefaultSort('created_at');
        $this->setSaveParametersInSession(true);
    }

    /**
     * Retrieve collection class
     *
     * @return string
     */
    protected function _getCollectionClass()
    {
        return 'sales/order_grid_collection';
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    #[Override]
    protected function _prepareCollection()
    {
        $collection = Mage::getResourceModel($this->_getCollectionClass());
        $this->setCollection($collection);
        return parent::_prepareCollection();
    }

    /**
     * @inheritDoc
     * @throws Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    #[Override]
    protected function _prepareColumns()
    {
        $this->addColumn('real_order_id', [
            'header' => Mage::helper('sales')->__('Order #'),
            'width'  => '100px',
            'type'   => 'text',
            'index'  => 'increment_id',
            'escape' => true,
        ]);

        if (!Mage::app()->isSingleStoreMode()) {
            $this->addColumn('store_id', [
                'header'    => Mage::helper('sales')->__('Purchased From (Store)'),
                'type'      => 'store',
                'display_deleted' => true,
                'escape'  => true,
            ]);
        }

        $this->addColumn('created_at', [
            'header' => Mage::helper('sales')->__('Purchased On'),
            'index' => 'created_at',
            'type' => 'datetime',
        ]);

        $this->addColumn('billing_name', [
            'header' => Mage::helper('sales')->__('Bill to Name'),
            'index' => 'billing_name',
        ]);

        $this->addColumn('shipping_name', [
            'header' => Mage::helper('sales')->__('Ship to Name'),
            'index' => 'shipping_name',
        ]);

        $this->addColumn('base_grand_total', [
            'header' => Mage::helper('sales')->__('G.T. (Base)'),
            'index' => 'base_grand_total',
            'type'  => 'currency',
            'currency' => 'base_currency_code',
        ]);

        $this->addColumn('grand_total', [
            'header' => Mage::helper('sales')->__('G.T. (Purchased)'),
            'index' => 'grand_total',
            'type'  => 'currency',
            'currency' => 'order_currency_code',
        ]);

        $this->addColumn('status', [
            'header' => Mage::helper('sales')->__('Status'),
            'index' => 'status',
            'type'  => 'options',
            'width' => '150px',
            'options' => Mage::getSingleton('sales/order_config')->getStatuses(),
        ]);

        if (Mage::getSingleton('admin/session')->isAllowed('sales/order/actions/view')) {
            $this->addColumn(
                'action',
                [
                    'type'      => 'action',
                    'getter'     => 'getId',
                    'actions'   => [
                        [
                            'caption' => Mage::helper('sales')->__('View'),
                            'url'     => ['base' => '*/sales_order/view'],
                            'field'   => 'order_id',
                            'data-column' => 'action',
                        ],
                    ],
                    'index'     => 'stores',
                    'is_system' => true,
                ],
            );
        }

        $this->addRssFeedLink();

        $this->addExportType('*/*/exportCsv', Mage::helper('sales')->__('CSV'));
        $this->addExportType('*/*/exportExcel', Mage::helper('sales')->__('Excel XML'));

        return parent::_prepareColumns();
    }

    /**
     * Add link to RSS feed when enabled for filtered store-view
     *
     * @return $this
     * @throws Exception
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    public function addRssFeedLink()
    {
        if ($this->isModuleOutputEnabled('Mage_Rss', 'sales')) {
            $storeId = null;

            $filterString = $this->getParam($this->getVarNameFilter(), '');
            if ($filterString) {
                $filter = Mage::helper('adminhtml')->prepareFilterString($filterString);
                $storeId = $filter['store_id'] ?? null;
            }

            if (Mage::helper('rss')->isRssAdminOrderNewEnabled($storeId)) {
                $slug = $storeId ? '/store/' . $storeId : '';
                $this->addRssList('rss/order/new' . $slug, Mage::helper('sales')->__('New Order RSS'));
            }
        }

        return $this;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _prepareMassaction()
    {
        $this->setMassactionIdField('entity_id');
        $this->getMassactionBlock()->setFormFieldName('order_ids');
        $this->getMassactionBlock()->setUseSelectAll(false);

        if (Mage::getSingleton('admin/session')->isAllowed('sales/order/actions/cancel')) {
            $this->getMassactionBlock()->addItem(MassAction::CANCEL_ORDER, [
                'label' => Mage::helper('sales')->__('Cancel'),
                'url'  => $this->getUrl('*/sales_order/massCancel'),
            ]);
        }

        if (Mage::getSingleton('admin/session')->isAllowed('sales/order/actions/hold')) {
            $this->getMassactionBlock()->addItem(MassAction::HOLD_ORDER, [
                'label' => Mage::helper('sales')->__('Hold'),
                'url'  => $this->getUrl('*/sales_order/massHold'),
            ]);
        }

        if (Mage::getSingleton('admin/session')->isAllowed('sales/order/actions/unhold')) {
            $this->getMassactionBlock()->addItem(MassAction::UNHOLD_ORDER, [
                'label' => Mage::helper('sales')->__('Unhold'),
                'url'  => $this->getUrl('*/sales_order/massUnhold'),
            ]);
        }

        // The order documents print what the order view shows, so they need the View permission
        if (Mage::getSingleton('admin/session')->isAllowed('sales/order/actions/view')) {
            $this->getMassactionBlock()->addItem(MassAction::PDF_INVOICE_ORDER, [
                'label' => Mage::helper('sales')->__('Print Invoices'),
                'url'  => $this->getUrl('*/sales_order/pdfinvoices'),
            ]);

            $this->getMassactionBlock()->addItem(MassAction::PDF_SHIPMENTS_ORDER, [
                'label' => Mage::helper('sales')->__('Print Packingslips'),
                'url'  => $this->getUrl('*/sales_order/pdfshipments'),
            ]);

            if (Mage::getSingleton('admin/session')->isAllowed('sales/order/actions/creditmemo')
                || Mage::getSingleton('admin/session')->isAllowed('sales/creditmemo')
            ) {
                $this->getMassactionBlock()->addItem(MassAction::PDF_CREDITMEMOS_ORDER, [
                    'label' => Mage::helper('sales')->__('Print Credit Memos'),
                    'url'  => $this->getUrl('*/sales_order/pdfcreditmemos'),
                ]);
            }

            $this->getMassactionBlock()->addItem(MassAction::PDF_DOCS_ORDER, [
                'label' => Mage::helper('sales')->__('Print All'),
                'url'  => $this->getUrl('*/sales_order/pdfdocs'),
            ]);
        }

        // Shipping labels are printed by the shipment controller, which needs the Shipments permission
        if (Mage::getSingleton('admin/session')->isAllowed('sales/shipment')) {
            $this->getMassactionBlock()->addItem(MassAction::PRINT_SHIPMENT_LABEL, [
                'label' => Mage::helper('sales')->__('Print Shipping Labels'),
                'url'  => $this->getUrl('*/sales_order_shipment/massPrintShippingLabel'),
            ]);
        }

        return parent::_prepareMassaction();
    }

    /**
     * @inheritDoc
     * @param  Mage_Sales_Model_Order $row
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function getRowUrl($row)
    {
        if ($this->isAllowed('sales/order/actions/view')) {
            return $this->getUrl('*/sales_order/view', ['order_id' => $row->getId()]);
        }

        return '';
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAbsoluteGridUrl($params = [])
    {
        return $this->getUrl('*/*/grid', ['_current' => true]);
    }
}
