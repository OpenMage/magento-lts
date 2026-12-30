<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Adminhtml sales order create block
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Block_Sales_Order_Create_Customer_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    protected string $_eventPrefix = 'adminhtml_sales_order_create_customer_grid';

    public function __construct()
    {
        parent::__construct();
        $this->setId('sales_order_create_customer_grid');
        $this->setRowClickCallback('order.selectCustomer.bind(order)');
        $this->setUseAjax(true);
        $this->setDefaultSort('entity_id');
    }

    /**
     * Whether the current admin may see the customer list
     *
     * Choosing the customer creates a new order, so the list of every customer needs Create
     * in every kind of session, wherever a layout places this grid.
     */
    public function canSelectCustomer(): bool
    {
        return Mage::getSingleton('admin/session')->isAllowed('sales/order/actions/create');
    }

    /**
     * Prepare the grid only for admins who may see the customer list
     *
     * @inheritDoc
     */
    #[Override]
    protected function _prepareGrid()
    {
        if (!$this->canSelectCustomer()) {
            return $this;
        }

        return parent::_prepareGrid();
    }

    /**
     * Render the grid only for admins who may see the customer list
     *
     * @inheritDoc
     */
    #[Override]
    protected function _toHtml()
    {
        if (!$this->canSelectCustomer()) {
            return '';
        }

        return parent::_toHtml();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _prepareCollection()
    {
        $collection = Mage::getResourceModel('customer/customer_collection')
            ->addNameToSelect()
            ->addAttributeToSelect('email')
            ->addAttributeToSelect('created_at')
            ->joinAttribute('billing_postcode', 'customer_address/postcode', 'default_billing', null, 'left')
            ->joinAttribute('billing_city', 'customer_address/city', 'default_billing', null, 'left')
            ->joinAttribute('billing_telephone', 'customer_address/telephone', 'default_billing', null, 'left')
            ->joinAttribute('billing_regione', 'customer_address/region', 'default_billing', null, 'left')
            ->joinAttribute('billing_country_id', 'customer_address/country_id', 'default_billing', null, 'left')
            ->joinField('store_name', 'core/store', 'name', 'store_id=store_id', null, 'left');

        $this->setCollection($collection);

        return parent::_prepareCollection();
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    #[Override]
    protected function _prepareColumns()
    {
        $this->addColumn('entity_id', [
            'header'    => Mage::helper('sales')->__('ID'),
            'index'     => 'entity_id',
        ]);
        $this->addColumn('name', [
            'header'    => Mage::helper('sales')->__('Name'),
            'index'     => 'name',
        ]);
        $this->addColumn('email', [
            'header'    => Mage::helper('sales')->__('Email'),
            'width'     => '150px',
            'index'     => 'email',
        ]);
        $this->addColumn('Telephone', [
            'header'    => Mage::helper('sales')->__('Telephone'),
            'width'     => '100px',
            'index'     => 'billing_telephone',
        ]);
        $this->addColumn('billing_postcode', [
            'header'    => Mage::helper('sales')->__('ZIP/Post Code'),
            'width'     => '120px',
            'index'     => 'billing_postcode',
        ]);
        $this->addColumn('billing_country_id', [
            'header'    => Mage::helper('sales')->__('Country'),
            'width'     => '100px',
            'type'      => 'country',
            'index'     => 'billing_country_id',
        ]);
        $this->addColumn('billing_regione', [
            'header'    => Mage::helper('sales')->__('State/Province'),
            'width'     => '100px',
            'index'     => 'billing_regione',
        ]);

        $this->addColumn('store_name', [
            'header'    => Mage::helper('sales')->__('Signed Up From'),
            'align'     => 'center',
            'index'     => 'store_name',
            'width'     => '130px',
        ]);

        return parent::_prepareColumns();
    }

    #[Override]
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_1_7_0)]
    public function getRowId($row)
    {
        return $row->getId();
    }

    /**
     * @inheritDoc
     * @param  Mage_Customer_Model_Customer $row
     * @throws Mage_Core_Exception
     */
    #[Override]
    public function getRowUrl($row)
    {
        return $row->getId();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getAbsoluteGridUrl($params = [])
    {
        return $this->getUrl('*/*/loadBlock', ['block' => 'customer_grid']);
    }
}
