<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_CatalogSearch
 */

/**
 * Autocomplete queries list
 *
 * @package    Mage_CatalogSearch
 */
class Mage_CatalogSearch_Block_Autocomplete extends Mage_Core_Block_Abstract
{
    /**
     * @var array<int, array{'title': string, 'row_class': string, 'num_of_results': int}>
     */
    protected $_suggestData = [];

    protected bool $_suggestInit = false;

    /**
     * @return string
     * @throws Mage_Core_Model_Store_Exception
     */
    #[Override]
    protected function _toHtml()
    {
        $html = '';

        if (!$this->_beforeToHtml()) {
            return $html;
        }

        $suggestData = $this->getSuggestData();
        $count = count($suggestData);
        if ($count === 0) {
            return $html;
        }

        $isAjaxSuggestionCountResultsEnabled = (bool) Mage::app()->getStore()
            ->getConfig(Mage_CatalogSearch_Model_Query::XML_PATH_AJAX_SUGGESTION_COUNT);

        $count--;

        $html = '<ul><li style="display:none"></li>';
        foreach ($suggestData as $index => $item) {
            if ($index === 0) {
                $item['row_class'] .= ' first';
            }

            if ($index === $count) {
                $item['row_class'] .= ' last';
            }

            /** @var string $title */
            $title = $item['title'];

            $html .=  '<li title="' . $this->escapeHtml($title) . '" class="' . $item['row_class'] . '">';
            if ($isAjaxSuggestionCountResultsEnabled) {
                $html .= '<span class="amount">' . $item['num_of_results'] . '</span>';
            }

            $html .= $this->escapeHtml($title) . '</li>';
        }

        return $html . '</ul>';
    }

    /**
     * @return array<int, array{'title': string, 'row_class': string, 'num_of_results': int}>
     */
    public function getSuggestData()
    {
        if (!$this->_suggestInit) {
            $this->_suggestInit = true;
            /** @var Mage_CatalogSearch_Helper_Data $helper */
            $helper = $this->helper('catalogsearch');
            $collection = $helper->getSuggestCollection();
            $query = $helper->getQueryText();
            $counter = 0;
            $data = [];
            foreach ($collection as $item) {
                $_data = [
                    'title' => $item->getQueryText(),
                    'row_class' => (++$counter) % 2 === 1 ? 'odd' : 'even',
                    'num_of_results' => $item->getNumResults(),
                ];

                if ($item->getQueryText() === $query) {
                    array_unshift($data, $_data);
                } else {
                    $data[] = $_data;
                }
            }

            $this->_suggestData = $data;
        }

        return $this->_suggestData;
    }
}
