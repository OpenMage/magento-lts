<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * Adminhtml report grid block
 *
 * @package    Mage_Adminhtml
 *
 * @method Mage_Reports_Model_Resource_Report_Collection getCollection()
 */
class Mage_Adminhtml_Block_Report_Grid extends Mage_Adminhtml_Block_Widget_Grid
{
    /**
     * Keys of the rows getReportExportRows() yields
     */
    public const EXPORT_ROW_ITEM = 'item';

    public const EXPORT_ROW_SUBTOTAL = 'subtotal';

    public const EXPORT_ROW_TOTAL = 'total';

    protected string $_eventPrefix = 'adminhtml_report_grid';

    protected $_storeSwitcherVisibility = true;

    protected $_dateFilterVisibility = true;

    protected $_exportVisibility = true;

    protected $_subtotalVisibility = false;

    protected $_filters = [];

    protected $_defaultFilters = [
        'report_from' => '',
        'report_to' => '',
        'report_period' => 'day',
    ];

    protected $_subReportSize = 5;

    protected $_grandTotals;

    protected $_errors = [];

    /**
     * stores current currency code
     */
    protected $_currentCurrencyCode = null;

    /**
     * @var Mage_Core_Model_Locale
     */
    protected $_locale;

    /** @todo OM: check */
    protected $_filterValues;

    /**
     * Mage_Adminhtml_Block_Report_Grid constructor.
     */
    public function __construct()
    {
        parent::__construct();
        $this->setFilterVisibility(false);
        $this->setPagerVisibility(false);
        $this->setTemplate('report/grid.phtml');
        $this->setUseAjax(false);
        $this->setCountTotals();
    }

    /**
     * @return $this
     */
    #[Override]
    protected function _prepareLayout()
    {
        $this->setChild(
            'store_switcher',
            $this->getLayout()->createBlock('adminhtml/store_switcher')
                ->setUseConfirm(false)
                ->setSwitchUrl($this->getUrl('*/*/*', ['store' => null]))
                ->setTemplate('report/store/switcher.phtml'),
        );

        $this->setChild(
            'refresh_button',
            $this->getLayout()->createBlock('adminhtml/widget_button')
                ->setData([
                    'label'     => Mage::helper('adminhtml')->__('Refresh'),
                    'onclick'   => $this->getRefreshButtonCallback(),
                    'class'   => 'task',
                ]),
        );
        parent::_prepareLayout();
        return $this;
    }

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _prepareColumns()
    {
        foreach ($this->_columns as $_column) {
            $_column->setSortable(false);
        }

        return parent::_prepareColumns();
    }

    /**
     * @return $this
     * @throws Exception
     */
    #[Override]
    protected function _prepareCollection()
    {
        $filter = $this->getParam($this->getVarNameFilter());

        $filter ??= $this->_defaultFilter;

        if (is_string($filter)) {
            $data = [];
            $filter = base64_decode($filter);
            parse_str(urldecode($filter), $data);

            if (!isset($data['report_from'])) {
                // getting all reports from 2001 year
                $mkDate = mktime(0, 0, 0, 1, 1, 2001);
                if ($mkDate !== false) {
                    $date = new Zend_Date($mkDate);
                    $data['report_from'] = $date->toString($this->getLocale()->getDateFormat('short'));
                }
            }

            if (!isset($data['report_to'])) {
                // getting all reports from 2001 year
                $date = new Zend_Date();
                $data['report_to'] = $date->toString($this->getLocale()->getDateFormat('short'));
            }

            $this->_setFilterValues($data);
        } elseif ($filter && is_array($filter)) {
            $this->_setFilterValues($filter);
        } elseif (count($this->_defaultFilter)) {
            $this->_setFilterValues($this->_defaultFilter);
        }

        /** @var Mage_Reports_Model_Resource_Report_Collection $collection */
        $collection = Mage::getResourceModel('reports/report_collection');

        $collection->setPeriod($this->getFilter('report_period'));

        if ($this->getFilter('report_from') && $this->getFilter('report_to')) {
            /**
             * Validate from and to date
             */
            try {
                $dateFrom = $this->getLocale()->date($this->getFilter('report_from'), Zend_Date::DATE_SHORT, null, false);
                $dateTo   = $this->getLocale()->date($this->getFilter('report_to'), Zend_Date::DATE_SHORT, null, false);
                $collection->setInterval($dateFrom, $dateTo);
            } catch (Exception) {
                $this->_errors[] = Mage::helper('reports')->__('Invalid date specified.');
            }
        }

        /**
         * Getting and saving store ids for website & group
         */
        $storeIds = [];
        if ($this->getRequest()->getParam('store')) {
            $storeIds = [$this->getParam('store')];
        } elseif ($this->getRequest()->getParam('website')) {
            $storeIds = Mage::app()->getWebsite($this->getRequest()->getParam('website'))->getStoreIds();
        } elseif ($this->getRequest()->getParam('group')) {
            $storeIds = Mage::app()->getGroup($this->getRequest()->getParam('group'))->getStoreIds();
        }

        // By default storeIds array contains only allowed stores
        $allowedStoreIds = array_keys(Mage::app()->getStores());
        // And then array_intersect with post data for prevent unauthorized stores reports
        $storeIds = array_intersect($allowedStoreIds, $storeIds);
        // If selected all websites or unauthorized stores use only allowed
        if ($storeIds === []) {
            $storeIds = $allowedStoreIds;
        }

        // reset array keys
        $storeIds = array_values($storeIds);

        $collection->setStoreIds($storeIds);

        if ($this->getSubReportSize() !== null) {
            $collection->setPageSize($this->getSubReportSize());
        }

        $this->setCollection($collection);

        Mage::dispatchEvent(
            'adminhtml_widget_grid_filter_collection',
            ['collection' => $this->getCollection(), 'filter_values' => $this->_filterValues],
        );

        return $this;
    }

    /**
     * @param  array $data
     * @return $this
     */
    #[Override]
    protected function _setFilterValues($data)
    {
        foreach (array_keys($data) as $name) {
            $this->setFilter($name, $data[$name]);
        }

        return $this;
    }

    /**
     * Set visibility of store switcher
     *
     * @param bool $visible
     */
    public function setStoreSwitcherVisibility($visible = true)
    {
        $this->_storeSwitcherVisibility = $visible;
    }

    /**
     * Return visibility of store switcher
     *
     * @return bool
     */
    public function getStoreSwitcherVisibility()
    {
        return $this->_storeSwitcherVisibility;
    }

    /**
     * Return store switcher html
     *
     * @return string
     */
    public function getStoreSwitcherHtml()
    {
        return $this->getChildHtml('store_switcher');
    }

    /**
     * Set visibility of date filter
     *
     * @param bool $visible
     */
    public function setDateFilterVisibility($visible = true)
    {
        $this->_dateFilterVisibility = $visible;
    }

    /**
     * Return visibility of date filter
     *
     * @return bool
     */
    public function getDateFilterVisibility()
    {
        return $this->_dateFilterVisibility;
    }

    /**
     * Set visibility of export action
     *
     * @param bool $visible
     */
    public function setExportVisibility($visible = true)
    {
        $this->_exportVisibility = $visible;
    }

    /**
     * Return visibility of export action
     *
     * @return bool
     */
    public function getExportVisibility()
    {
        return $this->_exportVisibility;
    }

    /**
     * Set visibility of subtotals
     *
     * @param bool $visible
     */
    public function setSubtotalVisibility($visible = true)
    {
        $this->_subtotalVisibility = $visible;
    }

    /**
     * Return visibility of subtotals
     *
     * @return bool
     */
    public function getSubtotalVisibility()
    {
        return $this->_subtotalVisibility;
    }

    public function getPeriods()
    {
        return $this->getCollection()->getPeriods();
    }

    /**
     * @throws Zend_Locale_Exception
     */
    public function getDateFormat()
    {
        return $this->getLocale()->getDateStrFormat(Mage_Core_Model_Locale::FORMAT_TYPE_SHORT);
    }

    /**
     * Return refresh button html
     */
    public function getRefreshButtonHtml()
    {
        return $this->getChildHtml('refresh_button');
    }

    public function setFilter($name, $value)
    {
        if ($name) {
            $this->_filters[$name] = $value;
        }
    }

    /**
     * @throws Exception
     */
    public function getFilter($name)
    {
        return $this->_filters[$name] ?? (($this->getRequest()->getParam($name))
                ? htmlspecialchars($this->getRequest()->getParam($name)) : '');
    }

    public function setSubReportSize($size)
    {
        $this->_subReportSize = $size;
    }

    public function getSubReportSize()
    {
        return $this->_subReportSize;
    }

    /**
     * Retrieve locale
     *
     * @return Mage_Core_Model_Locale
     */
    public function getLocale()
    {
        if (!$this->_locale) {
            $this->_locale = Mage::app()->getLocale();
        }

        return $this->_locale;
    }

    /**
     * Add new export type to grid
     *
     * @param  string    $url
     * @param  string    $label
     * @return $this
     * @throws Exception
     */
    #[Override]
    public function addExportType($url, $label)
    {
        $this->_exportTypes[] = new Varien_Object(
            [
                'url'   => $this->getUrl(
                    $url,
                    [
                        '_current' => true,
                        'filter' => $this->getParam($this->getVarNameFilter()),
                    ],
                ),
                'label' => $label,
            ],
        );
        return $this;
    }

    /**
     * @throws Exception
     */
    public function getReport($dateFrom, $dateTo)
    {
        if ($dateFrom == '') {
            $dateFrom = $this->getFilter('report_from');
        }

        if ($dateTo == '') {
            $dateTo = $this->getFilter('report_to');
        }

        $totalObj = Mage::getModel('reports/totals');
        $this->setTotals($totalObj->countTotals($this, $dateFrom, $dateTo));
        $this->addGrandTotals($this->getTotals());
        return $this->getCollection()->getReport($dateFrom, $dateTo);
    }

    public function addGrandTotals($total)
    {
        $totalData = $total->getData();
        foreach ($totalData as $key => $value) {
            $_column = $this->getColumn($key);
            if ($_column->getTotal() != '') {
                $this->getGrandTotals()->setData($key, $this->getGrandTotals()->getData($key) + $value);
            }
        }

        /*
         * recalculate totals if we have average
         */
        foreach ($this->getColumns() as $key => $_column) {
            if ($_column->hasTotal() && str_contains($_column->getTotal(), '/')) {
                [$total1, $total2] = explode('/', $_column->getTotal());
                if ($this->getGrandTotals()->getData($total2) != 0) {
                    $this->getGrandTotals()->setData(
                        $key,
                        (float) $this->getGrandTotals()->getData($total1) / $this->getGrandTotals()->getData($total2),
                    );
                }
            }
        }
    }

    public function getGrandTotals()
    {
        if (!$this->_grandTotals) {
            $this->_grandTotals = new Varien_Object();
        }

        return $this->_grandTotals;
    }

    public function getPeriodText()
    {
        return $this->__('Period');
    }

    /**
     * Retrieve grid as CSV
     *
     * Returns the content, or with a file name and a $limit other than 0 the arguments for
     * _prepareDownloadResponse(), as Mage_Adminhtml_Block_Widget_Grid::getCsvFile() describes. The row count and
     * the limit cover the report rows, not the subtotal and total rows.
     *
     *  the original way (still working): $this->_prepareDownloadResponse($fileName, $grid->getCsv());
     *                       the new way: $this->_prepareDownloadResponse(...$grid->getCsv($fileName, -1));
     *
     * @return array{0: string, 1: string, 2: string}|string
     * @throws Exception
     * @throws Zend_Date_Exception
     */
    #[Override]
    public function getCsv(string $fileName = '', int $limit = 0): array|string
    {
        $this->_prepareGrid();
        $export = $this->getExportModel();
        $headers = array_merge([$this->__('Period')], $export->getHeaders($this->_columns));
        $csv = $export->getCsvRow($headers, escapeBackslashes: false);
        $separator = $export->getCsvSeparator();
        $count = 0;
        foreach ($this->getReportExportRows($export->getCsvField(...)) as $type => $row) {
            if ($type === self::EXPORT_ROW_ITEM) {
                $this->checkExportLimit(++$count, $limit);
            }

            $csv .= implode($separator, $row) . "\n";
        }

        return $this->getExportDownloadArguments($fileName, $limit, $count, $csv, 'csv', 'text/csv');
    }

    /**
     * Retrieve grid as Excel Xml
     *
     * $fileName is the workbook sheet name and also names the downloaded file. Returns the content, or with a file
     * name and a $limit other than 0 the arguments for _prepareDownloadResponse(), as getCsv() describes.
     *
     *  the original way (still working): $this->_prepareDownloadResponse($fileName, $grid->getExcel($fileName));
     *                       the new way: $this->_prepareDownloadResponse(...$grid->getExcel($fileName, -1));
     *
     * @return array{0: string, 1: string, 2: string}|string
     * @throws Exception
     * @throws Zend_Date_Exception
     */
    #[Override]
    public function getExcel(string $fileName = '', int $limit = 0): array|string
    {
        $this->_prepareGrid();
        $export = $this->getExportModel();
        $data = [array_merge([$this->__('Period')], $export->getHeaders($this->_columns))];
        $count = 0;
        foreach ($this->getReportExportRows(static fn($value) => $value) as $type => $row) {
            if ($type === self::EXPORT_ROW_ITEM) {
                $this->checkExportLimit(++$count, $limit);
            }

            $data[] = $row;
        }

        return $this->getExportDownloadArguments($fileName, $limit, $count, $export->getExcel($data, $fileName), 'xml', 'application/vnd.ms-excel');
    }

    /**
     * Traverse each report interval once for either string format.
     * The field formatter's flag preserves the legacy CSV backslash escaping,
     * which only ordinary values have, not labels or totals.
     * Each key says what its row is: EXPORT_ROW_ITEM, EXPORT_ROW_SUBTOTAL or EXPORT_ROW_TOTAL.
     *
     * @template TValue
     * @param  callable(mixed, bool): TValue   $formatField
     * @return Generator<string, list<TValue>>
     */
    protected function getReportExportRows(callable $formatField): Generator
    {
        foreach ($this->getCollection()->getIntervals() as $index => $interval) {
            $report = $this->getReport($interval['start'], $interval['end']);
            foreach ($report as $item) {
                yield self::EXPORT_ROW_ITEM => $this->getReportExportRow(
                    $index,
                    $formatField,
                    static fn($column) => $formatField($column->getRowField($item), true),
                );
            }

            if ($this->getCountTotals() && $this->getSubtotalVisibility()) {
                yield self::EXPORT_ROW_SUBTOTAL => $this->getReportExportRow(
                    $index,
                    $formatField,
                    fn($column, $position) => $position === 1
                        ? $formatField($this->__('Subtotal'), false)
                        : $formatField($column->getRowField($this->getTotals()), false),
                );
            }
        }

        if ($this->getCountTotals()) {
            yield self::EXPORT_ROW_TOTAL => $this->getReportExportRow(
                $this->__('Total'),
                $formatField,
                fn($column) => $formatField($column->getRowField($this->getGrandTotals()), false),
            );
        }
    }

    /**
     * Keep report labels and the original column positions when projecting a row.
     * In particular, a leading system column still occupies the subtotal-label position.
     *
     * @template TValue
     * @param  callable(mixed, bool): TValue                                  $formatField
     * @param  callable(Mage_Adminhtml_Block_Widget_Grid_Column, int): TValue $formatColumn
     * @return list<TValue>
     */
    protected function getReportExportRow(mixed $label, callable $formatField, callable $formatColumn): array
    {
        $row = [$formatField($label, false)];
        $position = 0;
        foreach ($this->_columns as $column) {
            $position++;
            if (!$column->getIsSystem()) {
                $row[] = $formatColumn($column, $position);
            }
        }

        return $row;
    }

    /**
     * @return string
     */
    public function getSubtotalText()
    {
        return $this->__('Subtotal');
    }

    /**
     * @return string
     */
    public function getTotalText()
    {
        return $this->__('Total');
    }

    /**
     * @return string
     */
    #[Override]
    public function getEmptyText()
    {
        return $this->__('No records found for this period.');
    }

    /**
     * @return bool
     */
    #[Override]
    public function getCountTotals()
    {
        $totals = $this->getGrandTotals()->getData();
        return parent::getCountTotals() && count($totals);
    }

    /**
     * onlick event for refresh button to show alert if fields are empty
     *
     * @return string
     */
    public function getRefreshButtonCallback()
    {
        return "{$this->getJsObjectName()}.doFilter();";
    }

    /**
     * Retrieve errors
     *
     * @return array
     */
    public function getErrors()
    {
        return $this->_errors;
    }

    /**
     * Retrieve correct currency code for select website, store, group
     *
     * @return string
     * @throws Exception
     */
    public function getCurrentCurrencyCode()
    {
        if (is_null($this->_currentCurrencyCode)) {
            if ($this->getRequest()->getParam('store')) {
                $store = $this->getRequest()->getParam('store');
                $this->_currentCurrencyCode = Mage::app()->getStore($store)->getBaseCurrencyCode();
            } elseif ($this->getRequest()->getParam('website')) {
                $website = $this->getRequest()->getParam('website');
                $this->_currentCurrencyCode = Mage::app()->getWebsite($website)->getBaseCurrencyCode();
            } elseif ($this->getRequest()->getParam('group')) {
                $group = $this->getRequest()->getParam('group');
                $this->_currentCurrencyCode =  Mage::app()->getGroup($group)->getWebsite()->getBaseCurrencyCode();
            } else {
                $this->_currentCurrencyCode = Mage::app()->getStore()->getBaseCurrencyCode();
            }
        }

        return $this->_currentCurrencyCode;
    }

    /**
     * Get currency rate (base to given currency)
     *
     * @param  Mage_Directory_Model_Currency|string $toCurrency
     * @return float
     * @throws Mage_Core_Exception
     */
    public function getRate($toCurrency)
    {
        return Mage::app()->getStore()->getBaseCurrency()->getRate($toCurrency);
    }
}
