<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Adminhtml grid widget block
 *
 * @package    Mage_Adminhtml
 *
 * @method string getCheckboxCheckCallback()
 * @method string getGridHeader()
 * @method bool   getNoFilterMassactionColumn()
 * @method string getRowClickCallback()
 * @method string getRowInitCallback()
 * @method bool   getSortable()
 * @method bool   getUseAjax()
 * @method $this  setCheckboxCheckCallback(string $value)
 * @method $this  setNoFilterMassactionColumn(bool $value)
 * @method $this  setRowClickCallback(string $value)
 * @method $this  setRowInitCallback(string $value)
 * @method $this  setSortable(bool $value)
 * @method $this  setUseAjax(bool $value)
 */
class Mage_Adminhtml_Block_Widget_Grid extends Mage_Adminhtml_Block_Widget
{
    public const PATTERN_SEVERITY           = '<span class="%s"><span>%s</span></span>';

    public const CSS_SEVERITY_CRITICAL      = 'grid-severity-critical';

    public const CSS_SEVERITY_MAJOR         = 'grid-severity-major';

    public const CSS_SEVERITY_MINOR         = 'grid-severity-minor';

    public const CSS_SEVERITY_NOTICE        = 'grid-severity-notice';

    /**
     * Columns array
     *
     * array(
     *      'header'    => string,
     *      'width'     => int,
     *      'sortable'  => bool,
     *      'index'     => string,
     *      //'renderer'  => Mage_Adminhtml_Block_Widget_Grid_Column_Renderer_Interface,
     *      'format'    => string
     *      'total'     => string (sum, avg)
     * )
     * @var array
     */
    protected $_columns = [];

    protected $_lastColumnId;

    /**
     * Collection object
     *
     * @var null|Mage_Eav_Model_Resource_Entity_Attribute_Collection|Mage_Reports_Model_Grouped_Collection|Varien_Data_Collection|Varien_Data_Collection_Db
     */
    protected $_collection = null;

    /**
     * Page and sorting var names
     *
     * @var string
     */
    protected $_varNameLimit    = 'limit';

    protected $_varNamePage     = 'page';

    protected $_varNameSort     = 'sort';

    protected $_varNameDir      = 'dir';

    protected $_varNameFilter   = 'filter';

    protected $_defaultLimit    = 20;

    protected $_defaultPage     = 1;

    protected $_defaultSort     = false;

    protected $_defaultDir      = 'DESC';

    protected $_defaultFilter   = [];

    /**
     * Export flag
     *
     * @var bool
     */
    protected $_isExport = false;

    /**
     * Empty grid text
     *
     * @var null|string
     */
    protected $_emptyText;

    /**
     * Empty grid text CSS class
     *
     * @var null|string
     */
    protected $_emptyTextCss = 'a-center';

    /**
     * Pager visibility
     *
     * @var bool
     */
    protected $_pagerVisibility = true;

    /**
     * Column headers visibility
     *
     * @var bool
     */
    protected $_headersVisibility = true;

    /**
     * Filter visibility
     *
     * @var bool
     */
    protected $_filterVisibility = true;

    /**
     * Massage block visibility
     *
     * @var bool
     */
    protected $_messageBlockVisibility = false;

    protected $_saveParametersInSession = false;

    /**
     * Count totals
     *
     * @var bool
     */
    protected $_countTotals = false;

    /**
     * Count subtotals
     *
     * @var bool
     */
    protected $_countSubTotals = false;

    /**
     * Totals
     *
     * @var Varien_Object
     */
    protected $_varTotals;

    /**
     * SubTotals
     *
     * @var array
     */
    protected $_subtotals = [];

    /**
     * Grid export types
     *
     * @var array
     */
    protected $_exportTypes = [];

    /**
     * Rows per page for import
     *
     * @var int
     */
    protected $_exportPageSize = 1000;

    /**
     * Massaction row id field
     *
     * @var string
     */
    protected $_massactionIdField = null;

    /**
     * Massaction row id filter
     *
     * @var string
     */
    protected $_massactionIdFilter = null;

    /**
     * Massaction block name
     *
     * @var string
     */
    protected $_massactionBlockName = 'adminhtml/widget_grid_massaction';

    /**
     * RSS list
     *
     * @var array
     */
    protected $_rssLists = [];

    /**
     * Columns view order
     *
     * @var array
     */
    protected $_columnsOrder = [];

    /**
     * Columns to group by
     *
     * @var array
     */
    protected $_groupedColumn = [];

    /**
     * Label for empty cell
     *
     * @var string
     */
    protected $_emptyCellLabel = '';

    /**
     * @var null|array[][]
     */
    protected ?array $defaultColumnSettings = null;

    protected string $_eventPrefix = '';

    /**
     * This array caches the status of the isAllowed() method, for every acl path
     *
     * @var array<string, bool>
     */
    protected array $isAllowed = [];

    public function __construct($attributes = [])
    {
        parent::__construct($attributes);
        $this->setTemplate('widget/grid.phtml');
        $this->setNoFilterMassactionColumn(false);
        $this->setRowClickCallback('openGridRow');
        $this->_emptyText = Mage::helper('adminhtml')->__('No records found.');
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _prepareLayout()
    {
        $this->setChild(
            'export_button',
            $this->getLayout()->createBlock('adminhtml/widget_button')
                ->setData([
                    'label'     => Mage::helper('adminhtml')->__('Export'),
                    'onclick'   => $this->getJsObjectName() . '.doExport()',
                    'class'   => 'task',
                ]),
        );
        $this->setChild(
            'reset_filter_button',
            $this->getLayout()->createBlock('adminhtml/widget_button')
                ->setData([
                    'label'     => Mage::helper('adminhtml')->__('Reset Filter'),
                    'onclick'   => $this->getJsObjectName() . '.resetFilter()',
                ]),
        );
        $this->setChild(
            'search_button',
            $this->getLayout()->createBlock('adminhtml/widget_button')
                ->setData([
                    'label'     => Mage::helper('adminhtml')->__('Search'),
                    'onclick'   => $this->getJsObjectName() . '.doFilter()',
                    'class'   => 'task',
                ]),
        );
        return parent::_prepareLayout();
    }

    /**
     * @return string
     */
    public function getExportButtonHtml()
    {
        return $this->getChildHtml('export_button');
    }

    /**
     * @return string
     */
    public function getResetFilterButtonHtml()
    {
        return $this->getChildHtml('reset_filter_button');
    }

    /**
     * @return string
     */
    public function getSearchButtonHtml()
    {
        return $this->getChildHtml('search_button');
    }

    /**
     * @return string
     */
    public function getMainButtonsHtml()
    {
        $html = '';
        if ($this->getFilterVisibility()) {
            $html .= $this->getResetFilterButtonHtml();
            $html .= $this->getSearchButtonHtml();
        }

        return $html;
    }

    /**
     * set collection object
     *
     * @param Mage_Core_Model_Resource_Db_Collection_Abstract|Varien_Data_Collection|Varien_Data_Collection_Db $collection
     */
    public function setCollection($collection)
    {
        $this->_collection = $collection;
    }

    /**
     * get collection object
     *
     * @return Mage_Core_Model_Resource_Db_Collection_Abstract|Varien_Data_Collection|Varien_Data_Collection_Db
     */
    public function getCollection()
    {
        return $this->_collection;
    }

    /**
     * Add column to grid
     *
     * @param  string    $columnId
     * @param  array     $column
     * @return $this
     * @throws Exception
     */
    public function addColumn($columnId, $column)
    {
        if (is_array($column)) {
            $column = $this->addColumnDefaultData($column);
            $this->_columns[$columnId] = $this->getLayout()->createBlock('adminhtml/widget_grid_column')
                ->setData($column)
                ->setGrid($this);
        } else {
            throw new Exception(Mage::helper('adminhtml')->__('Wrong column format.'));
        }

        $this->_columns[$columnId]->setId($columnId);
        $this->_lastColumnId = $columnId;
        return $this;
    }

    public function addColumnDefaultData(array $column): array
    {
        $config = $this->getConfigDefaultColumnSettings();
        $columnHasIndex = array_key_exists('index', $column);
        if ($columnHasIndex
            && !is_array($column['index'])
            && array_key_exists($column['index'], $config['index'])
        ) {
            $column += $config['index'][$column['index']];
        }

        $columnHasType = array_key_exists('type', $column);
        if ($columnHasType && array_key_exists($column['type'], $config['type'])) {
            $column += $config['type'][$column['type']];
        }

        if ($columnHasType
            && !array_key_exists('header', $column)
            && in_array($column['type'], ['action', 'currency', 'price', 'store'])
        ) {
            switch ($column['type']) {
                case 'action':
                    $column['header'] = Mage::helper('adminhtml')->__('Action');
                    break;
                case 'currency':
                case 'price':
                    $column['header'] = Mage::helper('adminhtml')->__('Price');
                    break;
                case 'store':
                    $column['header'] = Mage::helper('adminhtml')->__('Store View');
                    break;
            }
        }

        return $column;
    }

    public function getConfigDefaultColumnSettings(): array
    {
        if (is_null($this->defaultColumnSettings)) {
            $configNode = Mage::getConfig()->getNode('grid/column/default');
            # should be called only once
            if ($configNode === false) {
                Mage::app()->getCacheInstance()->cleanType('config');
                $configNode = Mage::getConfig()->getNode('grid/column/default');
            }

            $config = $configNode->asArray();
            array_walk_recursive($config, function (&$value, $key) {
                $boolean = ['display_deleted', 'filter', 'sortable', 'store_view'];
                if (in_array($key, $boolean)) {
                    $value = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                }
            });
            $this->defaultColumnSettings = $config;
        }

        return $this->defaultColumnSettings;
    }

    /**
     * Remove existing column
     *
     * @param  string $columnId
     * @return $this
     */
    public function removeColumn($columnId)
    {
        if (isset($this->_columns[$columnId])) {
            unset($this->_columns[$columnId]);
            if ($this->_lastColumnId == $columnId) {
                $this->_lastColumnId = key($this->_columns);
            }
        }

        return $this;
    }

    /**
     * Add column to grid after specified column.
     *
     * @param  string              $columnId
     * @param  array|Varien_Object $column
     * @param  string              $after
     * @return $this
     * @throws Exception
     */
    public function addColumnAfter($columnId, $column, $after)
    {
        $this->addColumn($columnId, $column);
        $this->addColumnsOrder($columnId, $after);
        return $this;
    }

    /**
     * Add column view order
     *
     * @param  string $columnId
     * @param  string $after
     * @return $this
     */
    public function addColumnsOrder($columnId, $after)
    {
        $this->_columnsOrder[$columnId] = $after;
        return $this;
    }

    /**
     * Retrieve columns order
     *
     * @return array
     */
    public function getColumnsOrder()
    {
        return $this->_columnsOrder;
    }

    /**
     * Sort columns by predefined order
     *
     * @return $this
     */
    public function sortColumnsByOrder()
    {
        $keys = array_keys($this->_columns);
        $values = array_values($this->_columns);

        foreach ($this->getColumnsOrder() as $columnId => $after) {
            if (in_array($after, $keys)) {
                // Moving grid column
                $positionCurrent = array_search($columnId, $keys);

                $key = array_splice($keys, $positionCurrent, 1);
                $value = array_splice($values, $positionCurrent, 1);

                $positionTarget = array_search($after, $keys) + 1;

                array_splice($keys, $positionTarget, 0, $key);
                array_splice($values, $positionTarget, 0, $value);

                $this->_columns = array_combine($keys, $values);
            }
        }

        $this->_lastColumnId = array_key_last($this->_columns);
        return $this;
    }

    public function getLastColumnId()
    {
        return $this->_lastColumnId;
    }

    /**
     * @return int
     */
    public function getColumnCount()
    {
        return count($this->getColumns());
    }

    /**
     * Retrieve grid column by column id
     *
     * @param  string                                        $columnId
     * @return false|Mage_Adminhtml_Block_Widget_Grid_Column
     */
    public function getColumn($columnId)
    {
        if (!empty($this->_columns[$columnId])) {
            return $this->_columns[$columnId];
        }

        return false;
    }

    /**
     * Retrieve all grid columns
     *
     * @return Mage_Adminhtml_Block_Widget_Grid_Column[]
     */
    public function getColumns()
    {
        return $this->_columns;
    }

    /**
     * @param array $data
     *
     * @return $this
     */
    protected function _setFilterValues($data)
    {
        foreach (array_keys($data) as $columnId) {
            $column = $this->getColumn($columnId);
            if ($column instanceof Mage_Adminhtml_Block_Widget_Grid_Column
                && (!empty($data[$columnId]) || (string) $data[$columnId] !== '')
                && $column->getFilter()
            ) {
                $column->getFilter()->setValue($data[$columnId]);
                $this->_addColumnFilterToCollection($column);
            }
        }

        return $this;
    }

    /**
     * Add column filter to collection
     *
     * @param  Mage_Adminhtml_Block_Widget_Grid_Column $column
     * @return $this
     */
    protected function _addColumnFilterToCollection($column)
    {
        if ($collection = $this->getCollection()) {
            $field = $column->getFilterIndex() ?: $column->getIndex();
            $filterCallback = $column->getFilterConditionCallback();
            if ($filterCallback && $this->validateColumnFilterCallback($filterCallback)) {
                call_user_func($filterCallback, $collection, $column);
            } else {
                $cond = $column->getFilter()->getCondition();
                if ($field
                    && $cond !== null
                    && $collection instanceof Varien_Data_Collection_Db
                ) {
                    $filtered = array_map(static function ($value) {
                        return is_object($value) ? $value->__toString() : $value;
                    }, is_array($cond) ? array_values($cond) : [$cond]);
                    if (in_array("'%NULL%'", $filtered, true) || in_array('NULL', $filtered, true)) {
                        $collection->addFieldToFilter($field, ['null' => true]);
                    } else {
                        $collection->addFieldToFilter($field, $cond);
                    }
                }
            }
        }

        return $this;
    }

    protected function validateColumnFilterCallback(array|Closure $callback): bool
    {
        if (is_array($callback)) {
            return $callback[0] instanceof self && method_exists($callback[0], $callback[1]);
        }

        $reflection = new ReflectionFunction($callback);
        return $reflection->getClosureThis() instanceof self;
    }

    /**
     * Add link model filter from grid column to collection
     *
     * @param  Mage_Catalog_Model_Resource_Product_Link_Product_Collection $collection
     * @param  Mage_Adminhtml_Block_Widget_Grid_Column                     $column
     * @return $this
     */
    protected function _addLinkModelFilterCallback($collection, $column)
    {
        $field = $column->getFilterIndex() ?: $column->getIndex();
        $condition = $column->getFilter()->getCondition();
        $collection->addLinkModelFieldToFilter($field, $condition);

        return $this;
    }

    /**
     * Sets sorting order by some column
     *
     * @param  Mage_Adminhtml_Block_Widget_Grid_Column $column
     * @return $this
     */
    protected function _setCollectionOrder($column)
    {
        $collection = $this->getCollection();
        if ($collection) {
            $columnIndex = $column->getFilterIndex() ?: $column->getIndex();
            $collection->setOrder($columnIndex, strtoupper($column->getDir()));
        }

        return $this;
    }

    /**
     * Prepare grid collection object
     *
     * @return $this
     * @throws Exception
     */
    protected function _prepareCollection()
    {
        if ($this->getCollection()) {
            Mage::dispatchEvent('adminhtml_widget_grid_prepare_collection', [
                'collection' => $this->getCollection(),
            ]);

            if ($this->_eventPrefix !== '') {
                Mage::dispatchEvent($this->_eventPrefix . '_prepare_collection', [
                    'collection' => $this->getCollection(),
                ]);
            }

            $this->_preparePage();

            $columnId = $this->getParam($this->getVarNameSort(), $this->_defaultSort);
            $dir      = $this->getParam($this->getVarNameDir(), $this->_defaultDir);
            $filter   = $this->getParam($this->getVarNameFilter());

            $filter ??= $this->_defaultFilter;

            if (is_string($filter)) {
                /** @var Mage_Adminhtml_Helper_Data $helper */
                $helper = $this->helper('adminhtml');
                $data = $helper->prepareFilterString($filter);
                $this->_setFilterValues($data);
            } elseif ($filter && is_array($filter)) {
                $this->_setFilterValues($filter);
            } elseif (count($this->_defaultFilter)) {
                $this->_setFilterValues($this->_defaultFilter);
            }

            if (isset($this->_columns[$columnId]) && $this->_columns[$columnId]->getIndex()) {
                $dir = (strtolower($dir) === 'desc') ? 'desc' : 'asc';
                $this->_columns[$columnId]->setDir($dir);
                $this->_setCollectionOrder($this->_columns[$columnId]);
            }

            if (!$this->_isExport) {
                $this->_beforeLoadCollection();
                $this->getCollection()->load();
                $this->_afterLoadCollection();
            }
        }

        return $this;
    }

    /**
     * Decode URL encoded filter value recursive callback method
     *
     * @param string $value
     */
    protected function _decodeFilter(&$value)
    {
        /** @var Mage_Adminhtml_Helper_Data $helper */
        $helper = $this->helper('adminhtml');
        $helper->decodeFilter($value);
    }

    /**
     * @return $this
     * @throws Exception
     */
    protected function _preparePage()
    {
        $this->getCollection()->setPageSize((int) $this->getParam($this->getVarNameLimit(), $this->_defaultLimit));
        $this->getCollection()->setCurPage((int) $this->getParam($this->getVarNamePage(), $this->_defaultPage));
        return $this;
    }

    /**
     * Prepare columns for grid
     *
     * @return $this
     */
    protected function _prepareColumns()
    {
        Mage::dispatchEvent('adminhtml_widget_grid_prepare_columns', [
            'grid' => $this,
        ]);

        if ($this->_eventPrefix !== '') {
            Mage::dispatchEvent($this->_eventPrefix . '_prepare_columns', [
                'grid' => $this,
            ]);
        }

        $this->sortColumnsByOrder();
        return $this;
    }

    /**
     * Prepare grid massaction block
     *
     * @return $this
     */
    protected function _prepareMassactionBlock()
    {
        $this->setChild('massaction', $this->getLayout()->createBlock($this->getMassactionBlockName()));
        $this->_prepareMassaction();
        if ($this->getMassactionBlock()->isAvailable()) {
            $this->_prepareMassactionColumn();
        }

        return $this;
    }

    /**
     * Prepare grid massaction actions
     *
     * @return $this
     */
    protected function _prepareMassaction()
    {
        return $this;
    }

    /**
     * Prepare grid massaction column
     *
     * @return $this
     */
    protected function _prepareMassactionColumn()
    {
        $columnId = 'massaction';
        $massactionColumn = $this->getLayout()->createBlock('adminhtml/widget_grid_column')
                ->setData([
                    'index'        => $this->getMassactionIdField(),
                    'filter_index' => $this->getMassactionIdFilter(),
                    'type'         => 'massaction',
                    'name'         => $this->getMassactionBlock()->getFormFieldName(),
                    'align'        => 'center',
                    'is_system'    => true,
                ]);

        if ($this->getNoFilterMassactionColumn()) {
            $massactionColumn->setData('filter', false);
        }

        $massactionColumn->setSelected($this->getMassactionBlock()->getSelected())
            ->setGrid($this)
            ->setId($columnId);

        $oldColumns = $this->_columns;
        $this->_columns = [];
        $this->_columns[$columnId] = $massactionColumn;
        $this->_columns = array_merge($this->_columns, $oldColumns);
        return $this;
    }

    /**
     * @return $this
     * @throws Exception
     */
    protected function _prepareGrid()
    {
        Mage::dispatchEvent('adminhtml_widget_grid_prepare_grid', [
            'grid' => $this,
        ]);

        if ($this->_eventPrefix !== '') {
            Mage::dispatchEvent($this->_eventPrefix . '_prepare_grid', [
                'grid' => $this,
            ]);
        }

        $this->_prepareColumns();
        $this->_prepareMassactionBlock();
        $this->_prepareCollection();
        return $this;
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    #[Override]
    protected function _beforeToHtml()
    {
        try {
            $this->_prepareGrid();
        } catch (Exception $exception) {
            $this->resetSavedParametersInSession();
            throw $exception;
        }

        return parent::_beforeToHtml();
    }

    /**
     * @return $this
     */
    protected function _afterLoadCollection()
    {
        return $this;
    }

    /**
     * @return $this
     */
    protected function _beforeLoadCollection()
    {
        return $this;
    }

    /**
     * @return string
     */
    public function getVarNameLimit()
    {
        return $this->_varNameLimit;
    }

    /**
     * @return string
     */
    public function getVarNamePage()
    {
        return $this->_varNamePage;
    }

    /**
     * @return string
     */
    public function getVarNameSort()
    {
        return $this->_varNameSort;
    }

    /**
     * @return string
     */
    public function getVarNameDir()
    {
        return $this->_varNameDir;
    }

    /**
     * @return string
     */
    public function getVarNameFilter()
    {
        return $this->_varNameFilter;
    }

    /**
     * @param  string $name
     * @return string
     */
    public function setVarNameLimit($name)
    {
        return $this->_varNameLimit = $name;
    }

    /**
     * @param  string $name
     * @return string
     */
    public function setVarNamePage($name)
    {
        return $this->_varNamePage = $name;
    }

    /**
     * @param  string $name
     * @return string
     */
    public function setVarNameSort($name)
    {
        return $this->_varNameSort = $name;
    }

    /**
     * @param  string $name
     * @return string
     */
    public function setVarNameDir($name)
    {
        return $this->_varNameDir = $name;
    }

    /**
     * @param  string $name
     * @return string
     */
    public function setVarNameFilter($name)
    {
        return $this->_varNameFilter = $name;
    }

    /**
     * Set visibility of column headers
     *
     * @param bool $visible
     */
    public function setHeadersVisibility($visible = true)
    {
        $this->_headersVisibility = $visible;
    }

    /**
     * Return visibility of column headers
     *
     * @return bool
     */
    public function getHeadersVisibility()
    {
        return $this->_headersVisibility;
    }

    /**
     * Set visibility of pager
     *
     * @param bool $visible
     */
    public function setPagerVisibility($visible = true)
    {
        $this->_pagerVisibility = $visible;
    }

    /**
     * Return visibility of pager
     *
     * @return bool
     */
    public function getPagerVisibility()
    {
        return $this->_pagerVisibility;
    }

    /**
     * Set visibility of filter
     *
     * @param bool $visible
     */
    public function setFilterVisibility($visible = true)
    {
        $this->_filterVisibility = $visible;
    }

    /**
     * Return visibility of filter
     *
     * @return bool
     */
    public function getFilterVisibility()
    {
        return $this->_filterVisibility;
    }

    /**
     * Set visibility of filter
     *
     * @param bool $visible
     */
    public function setMessageBlockVisibility($visible = true)
    {
        $this->_messageBlockVisibility = $visible;
    }

    /**
     * Return visibility of filter
     *
     * @return bool
     */
    public function getMessageBlockVisibility()
    {
        return $this->_messageBlockVisibility;
    }

    /**
     * @param  null|int $limit
     * @return $this
     */
    public function setDefaultLimit($limit)
    {
        $this->_defaultLimit = $limit;
        return $this;
    }

    /**
     * @param  int   $page
     * @return $this
     */
    public function setDefaultPage($page)
    {
        $this->_defaultPage = $page;
        return $this;
    }

    /**
     * @param  string $sort
     * @return $this
     */
    public function setDefaultSort($sort)
    {
        $this->_defaultSort = $sort;
        return $this;
    }

    /**
     * @param  'ASC'|'DESC' $dir
     * @return $this
     */
    public function setDefaultDir($dir)
    {
        $this->_defaultDir = $dir;
        return $this;
    }

    /**
     * @param  array $filter
     * @return $this
     */
    public function setDefaultFilter($filter)
    {
        $this->_defaultFilter = $filter;
        return $this;
    }

    /**
     * Retrieve grid export types
     *
     * @return array|false
     */
    public function getExportTypes()
    {
        return $this->_exportTypes === [] ? false : $this->_exportTypes;
    }

    /**
     * Add new export type to grid
     *
     * @param  string $url
     * @param  string $label
     * @return $this
     */
    public function addExportType($url, $label)
    {
        $this->_exportTypes[] = new Varien_Object(
            [
                'url'   => $this->getUrl($url, ['_current' => true]),
                'label' => $label,
            ],
        );
        return $this;
    }

    /**
     * Retrieve rss lists types
     *
     * @return array|false
     */
    public function getRssLists()
    {
        return $this->_rssLists === [] ? false : $this->_rssLists;
    }

    /**
     * Returns url for RSS
     * Can be overloaded in descendant classes to perform custom changes to url passed to addRssList()
     *
     * @param  string                          $url
     * @return string
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    protected function _getRssUrl($url)
    {
        $urlModel = Mage::getModel('core/url');
        if (Mage::app()->getStore()->getStoreInUrl()) {
            // Url in 'admin' store view won't be accessible, so form it in default store view frontend
            $urlModel->setStore(Mage::app()->getDefaultStoreView());
        }

        return $urlModel->getUrl($url);
    }

    /**
     * Add new rss list to grid
     *
     * @param  string                          $url
     * @param  string                          $label
     * @return $this
     * @throws Mage_Core_Exception
     * @throws Mage_Core_Model_Store_Exception
     */
    public function addRssList($url, $label)
    {
        $this->_rssLists[] = new Varien_Object(
            [
                'url'   => $this->_getRssUrl($url),
                'label' => $label,
            ],
        );
        return $this;
    }

    /**
     * Retrieve grid HTML
     *
     * @return string
     */
    public function getHtml()
    {
        return $this->toHtml();
    }

    /**
     * Retrieve file content from file container array
     *
     * @return string
     * @throws Exception
     */
    protected function _getFileContainerContent(array $fileData)
    {
        $ioFile = new Varien_Io_File();
        $path = $ioFile->dirname($fileData['value']);
        $ioFile->open(['path' => $path]);
        return $ioFile->read($fileData['value']);
    }

    /**
     * Retrieve Headers row array for Export
     *
     * @return array
     */
    protected function _getExportHeaders()
    {
        $row = [];
        foreach ($this->_columns as $column) {
            if (!$column->getIsSystem()) {
                $row[] = $column->getExportHeader();
            }
        }

        return $row;
    }

    /**
     * Retrieve Totals row array for Export
     *
     * @return array
     */
    protected function _getExportTotals()
    {
        $totals = $this->getTotals();
        $row    = [];
        foreach ($this->_columns as $column) {
            if (!$column->getIsSystem()) {
                $row[] = ($column->hasTotalsLabel()) ? $column->getTotalsLabel() : $column->getRowFieldExport($totals);
            }
        }

        return $row;
    }

    /**
     * Iterate collection and call callback method per item
     * For callback method first argument always is item object
     *
     * @param  string                                             $callback
     * @param  Varien_Convert_Parser_Xml_Excel[]|Varien_Io_File[] $args     additional arguments for callback method
     * @throws Zend_Cache_Exception
     * @throws Zend_Db_Select_Exception
     */
    public function _exportIterateCollection($callback, array $args)
    {
        $originalCollection = $this->getCollection();
        $count = null;
        $page  = 1;
        $lPage = null;
        $break = false;

        while (!$break) {
            $collection = clone $originalCollection;
            $collection->setPageSize($this->_exportPageSize);
            $collection->setCurPage($page);
            // phpcs:ignore Ecg.Performance.Loop.ModelLSD
            $collection->load();
            if (is_null($count)) {
                $count = $collection->getSize();
                $lPage = $collection->getLastPageNumber();
            }

            if ($lPage == $page) {
                $break = true;
            }

            $page++;

            foreach ($collection as $item) {
                call_user_func_array([$this, $callback], array_merge([$item], $args));
            }

            $collection->clear();
            unset($collection);
        }
    }

    /**
     * Write item data to csv export file
     */
    protected function _exportCsvItem(Varien_Object $item, Varien_Io_File $adapter)
    {
        $row = [];
        foreach ($this->_columns as $column) {
            if (!$column->getIsSystem()) {
                $row[] = $column->getRowFieldExport($item);
            }
        }

        $adapter->streamWriteCsv(
            Mage::helper('core')->getEscapedCSVData($row),
        );
    }

    /**
     * Retrieve a file container array by grid data as CSV
     *
     * Return array with keys type and value [the original way]
     * Return array with keys file name, type and value, file mime type [the new way]
     *
     *  the original way (still working): $this->_prepareDownloadResponse($fileName, $grid->getCsvFile($fileName));
     *      or (with right content type): $this->_prepareDownloadResponse($fileName, $grid->getCsvFile($fileName), 'text/csv');
     *                       the new way: $this->_prepareDownloadResponse(...$grid->getCsvFile($fileName, -1));
     *
     * @throws Exception
     */
    public function getCsvFile(string $fileName = '', int $limit = 0): array
    {
        $this->_isExport = true;
        $this->_prepareGrid();

        $collection = $this->getCollection();
        $collection->load();
        // Needed for reports, where $collection->getSize() would fail
        $count = $collection->getSize();
        if (($limit > 0) && ($count > $limit)) {
            @http_response_code(500);
            echo "Too many results\n";
            exit(-1);
        }

        $ioFile = new Varien_Io_File();

        $path = Mage::getBaseDir('var') . DS . 'export' . DS;
        $name = md5(microtime());
        $file = $path . DS . $name . '.csv';

        $ioFile->setAllowCreateFolders(true);
        $ioFile->open(['path' => $path]);
        $ioFile->streamOpen($file, 'w+');
        $ioFile->streamLock(true);
        $ioFile->streamWriteCsv($this->_getExportHeaders());

        $this->_exportIterateCollection('_exportCsvItem', [$ioFile]);

        if ($this->getCountTotals()) {
            $ioFile->streamWriteCsv(
                Mage::helper('core')->getEscapedCSVData($this->_getExportTotals()),
            );
        }

        $ioFile->streamUnlock();
        $ioFile->streamClose();

        $data = [
            'type'  => 'filename',
            'value' => $file,
            'rm'    => true, // can delete file after use
        ];

        return (!empty($fileName) && ($limit !== 0)) ? [str_replace('.csv', '-' . $count . '-' . Mage::getModel('core/date')->date('Ymd-His') . '.csv', $fileName), $data, 'text/csv'] : $data;
    }

    /**
     * Retrieve Grid data as CSV
     *
     *  the original way (still working): $this->_prepareDownloadResponse($fileName, $grid->getCsv());
     *      or (with right content type): $this->_prepareDownloadResponse($fileName, $grid->getCsv(), 'text/csv');
     *                       the new way: $this->_prepareDownloadResponse(...$grid->getCsv($fileName, -1));
     *
     * @return array{0: string, 1: string, 2: string}|string the download arguments when $fileName and $limit are set, otherwise the content
     * @throws Exception
     */
    public function getCsv(string $fileName = '', int $limit = 0): array|string
    {
        $csv = '';
        $this->_isExport = true;
        $this->_prepareGrid();

        $collection = $this->getCollection();
        if ($collection instanceof Varien_Data_Collection_Db) {
            $collection->getSelect()->limit();
        }

        $collection->setPageSize(0);
        $this->_beforeLoadCollection();
        $collection->load();
        $this->_afterLoadCollection();

        $count = $this->getCollection()->getSize();
        if (($limit > 0) && ($count > $limit)) {
            @http_response_code(500);
            echo "Too many results\n";
            exit(-1);
        }

        $data = [];
        foreach ($this->_columns as $column) {
            if (!$column->getIsSystem()) {
                $data[] = '"' . $column->getExportHeader() . '"';
            }
        }

        $csv .= implode(',', $data) . "\n";

        foreach ($collection as $item) {
            $data = [];
            foreach ($this->_columns as $column) {
                if (!$column->getIsSystem()) {
                    $data[] = '"' . str_replace(
                        ['"', '\\'],
                        ['""', '\\\\'],
                        $column->getRowFieldExport($item),
                    ) . '"';
                }
            }

            $csv .= implode(',', $data) . "\n";
        }

        if ($this->getCountTotals()) {
            $data = [];
            foreach ($this->_columns as $column) {
                if (!$column->getIsSystem()) {
                    $data[] = '"' . str_replace(
                        ['"', '\\'],
                        ['""', '\\\\'],
                        $column->getRowFieldExport($this->getTotals()),
                    ) . '"';
                }
            }

            $csv .= implode(',', $data) . "\n";
        }

        return (!empty($fileName) && ($limit !== 0)) ? [str_replace('.csv', '-' . $count . '-' . Mage::getModel('core/date')->date('Ymd-His') . '.csv', $fileName), $csv, 'text/csv'] : $csv;
    }

    /**
     * @return string
     * @throws Exception
     */
    public function getXml()
    {
        $this->_isExport = true;
        $this->_prepareGrid();

        $collection = $this->getCollection();
        if ($collection instanceof Varien_Data_Collection_Db) {
            $collection->getSelect()->limit();
        }

        $collection->setPageSize(0);
        $this->_beforeLoadCollection();
        $collection->load();
        $this->_afterLoadCollection();
        $indexes = [];
        foreach ($this->_columns as $column) {
            if (!$column->getIsSystem()) {
                $indexes[] = $column->getIndex();
            }
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<items>';
        foreach ($collection as $item) {
            $xml .= $item->toXml($indexes);
        }

        if ($this->getCountTotals()) {
            $xml .= $this->getTotals()->toXml($indexes);
        }

        return $xml . '</items>';
    }

    /**
     * Write item data to Excel 2003 XML export file
     *
     * @param Varien_Convert_Parser_Xml_Excel $parser
     */
    protected function _exportExcelItem(Varien_Object $item, Varien_Io_File $adapter, $parser = null)
    {
        $parser ??= new Varien_Convert_Parser_Xml_Excel();

        $row = [];
        foreach ($this->_columns as $column) {
            if (!$column->getIsSystem()) {
                $row[] = $column->getRowFieldExport($item);
            }
        }

        $data = $parser->getRowXml($row);
        $adapter->streamWrite($data);
    }

    /**
     * Retrieve a file container array by grid data as MS Excel 2003 XML Document
     *
     * Return array with keys type and value [the original way]
     * Return array with keys file name, type and value, file mime type [the new way]
     *
     *  the original way (still working): $this->_prepareDownloadResponse($fileName, $grid->getExcelFile($fileName));
     *      or (with right content type): $this->_prepareDownloadResponse($fileName, $grid->getExcelFile($fileName), 'text/csv');
     *                       the new way: $this->_prepareDownloadResponse(...$grid->getExcelFile($fileName, -1));
     *
     * @throws Exception
     */
    public function getExcelFile(string $sheetName = '', int $limit = 0): array
    {
        $this->_isExport = true;
        $this->_prepareGrid();

        $count = $this->getCollection()->getSize();
        if (($limit > 0) && ($count > $limit)) {
            @http_response_code(500);
            echo "Too many results\n";
            exit(-1);
        }

        $parser = new Varien_Convert_Parser_Xml_Excel();
        $ioFile = new Varien_Io_File();

        $path = Mage::getBaseDir('var') . DS . 'export' . DS;
        $name = md5(microtime());
        $file = $path . DS . $name . '.xml';

        $ioFile->setAllowCreateFolders(true);
        $ioFile->open(['path' => $path]);
        $ioFile->streamOpen($file, 'w+');
        $ioFile->streamLock(true);
        $ioFile->streamWrite($parser->getHeaderXml($sheetName));
        $ioFile->streamWrite($parser->getRowXml($this->_getExportHeaders()));

        $this->_exportIterateCollection('_exportExcelItem', [$ioFile, $parser]);

        if ($this->getCountTotals()) {
            $ioFile->streamWrite($parser->getRowXml($this->_getExportTotals()));
        }

        $ioFile->streamWrite($parser->getFooterXml());
        $ioFile->streamUnlock();
        $ioFile->streamClose();

        $data = [
            'type'  => 'filename',
            'value' => $file,
            'rm'    => true, // can delete file after use
        ];

        return (!empty($sheetName) && ($limit !== 0)) ? [str_replace('.xml', '-' . $count . '-' . Mage::getModel('core/date')->date('Ymd-His') . '.xml', $sheetName), $data, 'application/vnd.ms-excel'] : $data;
    }

    /**
     * Retrieve grid data as MS Excel 2003 XML Document
     *
     *  the original way (still working): $this->_prepareDownloadResponse($fileName, $grid->getExcel($fileName));
     *      or (with right content type): $this->_prepareDownloadResponse($fileName, $grid->getExcel($fileName), 'application/vnd.ms-excel');
     *                       the new way: $this->_prepareDownloadResponse(...$grid->getExcel($fileName, -1));
     *
     * @return array{0: string, 1: string, 2: string}|string the download arguments when $fileName and $limit are set, otherwise the content
     * @throws Exception
     */
    public function getExcel(string $fileName = '', int $limit = 0): array|string
    {
        $this->_isExport = true;
        $this->_prepareGrid();

        $collection = $this->getCollection();
        if ($collection instanceof Varien_Data_Collection_Db) {
            $collection->getSelect()->limit();
        }

        $collection->setPageSize(0);
        $this->_beforeLoadCollection();
        $collection->load();
        $this->_afterLoadCollection();

        $count = $this->getCollection()->getSize();
        if (($limit > 0) && ($count > $limit)) {
            @http_response_code(500);
            echo "Too many results\n";
            exit(-1);
        }

        $headers = [];
        $data = [];
        foreach ($this->_columns as $column) {
            if (!$column->getIsSystem()) {
                $headers[] = $column->getHeader();
            }
        }

        $data[] = $headers;

        foreach ($collection as $item) {
            $row = [];
            foreach ($this->_columns as $column) {
                if (!$column->getIsSystem()) {
                    $row[] = $column->getRowField($item);
                }
            }

            $data[] = $row;
        }

        if ($this->getCountTotals()) {
            $row = [];
            foreach ($this->_columns as $column) {
                if (!$column->getIsSystem()) {
                    $row[] = $column->getRowField($this->getTotals());
                }
            }

            $data[] = $row;
        }

        $xmlObj = new Varien_Convert_Parser_Xml_Excel();
        $xmlObj->setVar('single_sheet', $fileName);
        $xmlObj->setData($data);
        $xmlObj->unparse();

        return (!empty($fileName) && ($limit !== 0)) ? [str_replace('.xml', '-' . $count . '-' . Mage::getModel('core/date')->date('Ymd-His') . '.xml', $fileName), $xmlObj->getData(), 'application/vnd.ms-excel'] : $xmlObj->getData();
    }

    /**
     * @return bool
     * @throws Exception
     */
    public function canDisplayContainer()
    {
        return !$this->getRequest()->getQuery('ajax');
    }

    /**
     * Grid url getter, the URL the grid's ajax requests go to
     *
     * Grids override it to point at their own action; for the current URL with parameters use getAbsoluteGridUrl()
     *
     * @return string current grid url
     */
    public function getGridUrl()
    {
        return $this->getCurrentUrl();
    }

    /**
     * Grid url getter
     * Version of getGridUrl() but with parameters
     *
     * @param  array  $params url parameters
     * @return string current grid url
     */
    public function getAbsoluteGridUrl($params = [])
    {
        return $this->getCurrentUrl($params);
    }

    /**
     * Retrieve grid
     *
     * @param  string    $paramName
     * @param  mixed     $default
     * @return mixed
     * @throws Exception
     */
    public function getParam($paramName, $default = null)
    {
        $session = Mage::getSingleton('adminhtml/session');
        $sessionParamName = $this->getId() . $paramName;
        if ($this->getRequest()->has($paramName)) {
            $param = $this->getRequest()->getParam($paramName);
            if ($this->_saveParametersInSession) {
                $session->setData($sessionParamName, $param);
            }

            return $param;
        }

        if ($this->_saveParametersInSession && ($param = $session->getData($sessionParamName))) {
            return $param;
        }

        return $default;
    }

    /**
     * @param  bool  $flag
     * @return $this
     */
    public function setSaveParametersInSession($flag)
    {
        $this->_saveParametersInSession = $flag;
        return $this;
    }

    public function resetSavedParametersInSession()
    {
        $session = Mage::getSingleton('adminhtml/session');

        $params = [
            $this->_varNameLimit,
            $this->_varNamePage,
            $this->_varNameSort,
            $this->_varNameDir,
            $this->_varNameFilter,
        ];

        foreach ($params as $param) {
            $session->unsetData($this->getId() . $param);
        }
    }

    /**
     * @return string
     */
    public function getJsObjectName()
    {
        return $this->getId() . 'JsObject';
    }

    /**
     * @param  Varien_Object $row
     * @return string
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_1_7_0)]
    public function getRowId($row)
    {
        return $this->getRowUrl($row);
    }

    /**
     * Retrieve massaction row identifier field
     *
     * @return string
     */
    public function getMassactionIdField()
    {
        return $this->_massactionIdField;
    }

    /**
     * Set massaction row identifier field
     *
     * @param  string $idField
     * @return $this
     */
    public function setMassactionIdField($idField)
    {
        $this->_massactionIdField = $idField;
        return $this;
    }

    /**
     * Retrieve massaction row identifier filter
     *
     * @return string
     */
    public function getMassactionIdFilter()
    {
        return $this->_massactionIdFilter;
    }

    /**
     * Set massaction row identifier filter
     *
     * @param  string $idFilter
     * @return $this
     */
    public function setMassactionIdFilter($idFilter)
    {
        $this->_massactionIdFilter = $idFilter;
        return $this;
    }

    /**
     * Retrieve massaction block name
     *
     * @return string
     */
    public function getMassactionBlockName()
    {
        return $this->_massactionBlockName;
    }

    /**
     * Set massaction block name
     *
     * @param  string $blockName
     * @return $this
     */
    public function setMassactionBlockName($blockName)
    {
        $this->_massactionBlockName = $blockName;
        return $this;
    }

    /**
     * Retrieve massaction block
     *
     * @return Mage_Adminhtml_Block_Widget_Grid_Massaction_Abstract
     */
    public function getMassactionBlock()
    {
        /** @var Mage_Adminhtml_Block_Widget_Grid_Massaction_Abstract $child */
        $child = $this->getChild('massaction');
        return $child;
    }

    /**
     * @return string
     */
    public function getMassactionBlockHtml()
    {
        return $this->getChildHtml('massaction');
    }

    /**
     * Set empty text for grid
     *
     * @param  string $text
     * @return $this
     */
    public function setEmptyText($text)
    {
        $this->_emptyText = $text;
        return $this;
    }

    /**
     * Return empty text for grid
     *
     * @return string
     */
    public function getEmptyText()
    {
        return $this->_emptyText;
    }

    /**
     * Set empty text CSS class
     *
     * @param  string $cssClass
     * @return $this
     */
    public function setEmptyTextClass($cssClass)
    {
        $this->_emptyTextCss = $cssClass;
        return $this;
    }

    /**
     * Return empty text CSS class
     *
     * @return string
     */
    public function getEmptyTextClass()
    {
        return $this->_emptyTextCss;
    }

    /**
     * Set count totals
     *
     * @param bool $count
     */
    public function setCountTotals($count = true)
    {
        $this->_countTotals = $count;
    }

    /**
     * Return count totals
     *
     * @return bool
     */
    public function getCountTotals()
    {
        return $this->_countTotals;
    }

    /**
     * Set totals
     */
    public function setTotals(Varien_Object $totals)
    {
        $this->_varTotals = $totals;
    }

    /**
     * Retrieve totals
     *
     * @return Varien_Object
     */
    public function getTotals()
    {
        return $this->_varTotals;
    }

    /**
     * Set subtotals
     *
     * @param  bool  $flag
     * @return $this
     */
    public function setCountSubTotals($flag = true)
    {
        $this->_countSubTotals = $flag;
        return $this;
    }

    /**
     * Return count subtotals
     *
     * @return bool
     */
    public function getCountSubTotals()
    {
        return $this->_countSubTotals;
    }

    /**
     * Set subtotal items
     *
     * @return $this
     */
    public function setSubTotals(array $items)
    {
        $this->_subtotals = $items;
        return $this;
    }

    /**
     * Retrieve subtotal item
     *
     * @param  Varien_Object        $item
     * @return string|Varien_Object
     */
    public function getSubTotalItem($item)
    {
        foreach ($this->_subtotals as $subtotalItem) {
            foreach ($this->_groupedColumn as $groupedColumn) {
                if ($subtotalItem->getData($groupedColumn) == $item->getData($groupedColumn)) {
                    return $subtotalItem;
                }
            }
        }

        return '';
    }

    /**
     * Retrieve subtotal items
     *
     * @return array
     */
    public function getSubTotals()
    {
        return $this->_subtotals;
    }

    /**
     * Check whether subtotal should be rendered
     *
     * @param  Varien_Object $item
     * @return bool
     */
    public function shouldRenderSubTotal($item)
    {
        return ($this->_countSubTotals && count($this->_subtotals) > 0 && count($this->getMultipleRows($item)) > 0);
    }

    /**
     * Retrieve columns to render
     *
     * @return Mage_Adminhtml_Block_Widget_Grid_Column[]
     */
    public function getSubTotalColumns()
    {
        return $this->getColumns();
    }

    /**
     * Retrieve rowspan number
     *
     * @param  Varien_Object                           $item
     * @param  Mage_Adminhtml_Block_Widget_Grid_Column $column
     * @return bool|int
     */
    public function getRowspan($item, $column)
    {
        if ($this->isColumnGrouped($column)) {
            return count($this->getMultipleRows($item)) + count($this->_groupedColumn);
        }

        return false;
    }

    /**
     * @param  object|string $column
     * @param  bool|string   $value
     * @return $this|bool
     */
    public function isColumnGrouped($column, $value = null)
    {
        if ($value === null) {
            if (is_object($column)) {
                return in_array($column->getIndex(), $this->_groupedColumn);
            }

            return in_array($column, $this->_groupedColumn);
        }

        $this->_groupedColumn[] = $column;
        return $this;
    }

    /**
     * Get children of specified item
     *
     * @param  Varien_Object $item
     * @return array
     */
    public function getMultipleRows($item)
    {
        return $item->getChildren();
    }

    /**
     * Retrieve columns for multiple rows
     *
     * @return array
     */
    public function getMultipleRowColumns()
    {
        $columns = $this->getColumns();
        foreach ($this->_groupedColumn as $column) {
            unset($columns[$column]);
        }

        return $columns;
    }

    /**
     * Check whether should render cell
     *
     * @param  Varien_Object                           $item
     * @param  Mage_Adminhtml_Block_Widget_Grid_Column $column
     * @return bool
     */
    public function shouldRenderCell($item, $column)
    {
        if ($this->isColumnGrouped($column) && $item->getIsEmpty()) {
            return true;
        }

        return !$item->getIsEmpty();
    }

    /**
     * Check whether you should render empty cell
     *
     * @param  Varien_Object                           $item
     * @param  Mage_Adminhtml_Block_Widget_Grid_Column $column
     * @return bool
     */
    public function shouldRenderEmptyCell($item, $column)
    {
        return ($item->getIsEmpty() && in_array($column['index'], $this->_groupedColumn));
    }

    /**
     * Retrieve colspan for empty cell
     *
     * @return int
     */
    public function getEmptyCellColspan()
    {
        return $this->getColumnCount() - count($this->_groupedColumn);
    }

    /**
     * Retrieve label for empty cell
     *
     * @return string
     */
    public function getEmptyCellLabel()
    {
        return $this->_emptyCellLabel;
    }

    /**
     * Set label for empty cell
     *
     * @param  string $label
     * @return $this
     */
    public function setEmptyCellLabel($label)
    {
        $this->_emptyCellLabel = $label;
        return $this;
    }

    /**
     * Return row url for js event handlers
     *
     * @param  Varien_Object $row
     * @return string
     */
    public function getRowUrl($row)
    {
        $res = $this->getData('row_url');
        return $res ?: '#';
    }

    /**
     * @return int[]
     */
    public function getLimitOptions(): array
    {
        return [20, 30, 50, 100, 200, 500, 1000];
    }

    /**
     * Cache whether ACL path is allowed
     */
    protected function isAllowed(string $aclPath): bool
    {
        if (!isset($this->isAllowed[$aclPath])) {
            /** @var Mage_Admin_Model_Session $session */
            $session = Mage::getSingleton('admin/session');
            $this->isAllowed[$aclPath] = $session->isAllowed($aclPath);
        }

        return $this->isAllowed[$aclPath];
    }
}
