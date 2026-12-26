<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Oauth2
 */

declare(strict_types=1);

/**
 * @package    Mage_Oauth2
 */
class Mage_Oauth2_Block_Adminhtml_Client_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    protected string $_eventPrefix = 'oauth2_adminhtml_client_grid';

    public function __construct()
    {
        parent::__construct();
        $this->setId('oauth2ClientGrid');
        $this->setUseAjax(true);
        $this->setSaveParametersInSession(true);
        $this->setDefaultSort('entity_id')
            ->setDefaultDir(Varien_Db_Select::SQL_DESC);
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _prepareCollection()
    {
        /** @var Mage_Oauth2_Model_Resource_Client_Collection $collection */
        $collection = Mage::getResourceModel('oauth2/client_collection');
        $collection->joinAdminUsername();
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
            'header' => $this->__('ID'),
            'index'  => 'entity_id',
            'type'   => 'number',
            'filter_index' => 'main_table.entity_id',
        ]);

        $this->addColumn('name', [
            'header' => $this->__('Name'),
            'index'  => 'name',
            'escape' => true,
        ]);

        $this->addColumn('client_id', [
            'header' => $this->__('Client ID'),
            'index'  => 'client_id',
            'escape' => true,
        ]);

        $this->addColumn('admin_username', [
            'header' => $this->__('Admin User'),
            'index'  => 'admin_username',
            'filter_index' => 'admin_user.username',
            'escape' => true,
        ]);

        $this->addColumn('is_active', [
            'header'  => $this->__('Status'),
            'index'   => 'is_active',
            'filter_index' => 'main_table.is_active',
            'type'    => 'options',
            'options' => [1 => $this->__('Active'), 0 => $this->__('Inactive')],
        ]);

        $this->addColumn('created_at', [
            'header' => $this->__('Created At'),
            'index'  => 'created_at',
            'filter_index' => 'main_table.created_at',
            'type'   => 'datetime',
        ]);

        return parent::_prepareColumns();
    }

    /**
     * @inheritDoc
     */
    #[Override]
    public function getGridUrl()
    {
        return $this->getUrl('*/*/grid', ['_current' => true]);
    }

    /**
     * @inheritDoc
     * @param Varien_Object $row
     */
    #[Override]
    public function getRowUrl($row)
    {
        return $this->getUrl('*/*/edit', ['id' => $row->getId()]);
    }
}
