<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */

/**
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Block_Widget_Tabs extends Mage_Adminhtml_Block_Widget
{
    /**
     * @var array
     */
    protected $_tabs = [];

    /**
     * For sorting tabs.
     *
     * @var array
     */
    protected $_afterTabIds = [];

    /**
     * For sorting tabs.
     *
     * @var array
     */
    protected $_tabPositions = [];

    /**
     * For sorting tabs.
     *
     * @var int
     */
    protected $_tabPosition = 100;

    /**
     * Active tab key
     *
     * @var string
     */
    protected $_activeTab = null;

    /**
     * Destination HTML element id
     *
     * @var string
     */
    protected $_destElementId = 'content';

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _construct()
    {
        $this->setTemplate('widget/tabs.phtml');
    }

    /**
     * retrieve destination html element id
     *
     * @return string
     */
    public function getDestElementId()
    {
        return $this->_destElementId;
    }

    /**
     * @param  string $elementId
     * @return $this
     */
    public function setDestElementId($elementId)
    {
        $this->_destElementId = $elementId;
        return $this;
    }


    public function getTab(string $tabId): null|Mage_Adminhtml_Block_Widget_Tab_Interface|Varien_Object
    {
        return $this->_tabs[$tabId] ?? null;
    }

    /**
     * Add new tab after another
     *
     * @param  string                     $tabId      new tab Id
     * @param  array|string|Varien_Object $tab
     * @param  string                     $afterTabId
     * @throws Exception
     */
    public function addTabAfter($tabId, $tab, $afterTabId, array $attributes = [])
    {
        $this->addTab($tabId, $tab, $attributes);
        $this->_afterTabIds[$tabId] = $afterTabId;
    }

    /**
     * Add new tab
     *
     * @param  string                     $tabId
     * @param  array|string|Varien_Object $tab
     * @return $this
     * @throws Exception
     */
    public function addTab($tabId, $tab, array $attributes = [])
    {
        if (is_array($tab)) {
            $this->_tabs[$tabId] = new Varien_Object($tab);
        } elseif ($tab instanceof Varien_Object) {
            $this->_tabs[$tabId] = $tab;
        } elseif (is_string($tab)) {
            if (strpos($tab, '/')) {
                $name = '';
                if (isset($attributes['name'])) {
                    $name = $attributes['name'];
                    unset($attributes['name']);
                }

                $this->_tabs[$tabId] = $this->getLayout()->createBlock($tab, $name, $attributes);
            } elseif ($this->getChild($tab)) {
                $this->_tabs[$tabId] = $this->getChild($tab);
            } else {
                $this->_tabs[$tabId] = null;
            }

            if (!($this->_tabs[$tabId] instanceof Mage_Adminhtml_Block_Widget_Tab_Interface)) {
                throw new Exception(Mage::helper('adminhtml')->__('Wrong tab configuration for %s %s.', $tabId, $tab));
            }
        } else {
            throw new Exception(Mage::helper('adminhtml')->__('Wrong tab configuration.'));
        }

        if (is_null($this->_tabs[$tabId]->getUrl())) {
            $this->_tabs[$tabId]->setUrl('#');
        }

        if (!$this->_tabs[$tabId]->getTitle()) {
            $this->_tabs[$tabId]->setTitle($this->_tabs[$tabId]->getLabel());
        }

        $this->_tabs[$tabId]->setId($tabId);
        $this->_tabs[$tabId]->setTabId($tabId);

        if ($this->_tabs[$tabId]->getActive() === true) {
            $this->setActiveTab($tabId);
        }

        // For sorting tabs.
        $this->_tabPositions[$tabId] = $this->_tabPosition;
        $this->_tabPosition += 100;
        if ($this->_tabs[$tabId]->getAfter()) {
            $this->_afterTabIds[$tabId] = $this->_tabs[$tabId]->getAfter();
        }

        return $this;
    }

    /**
     * @return string
     */
    public function getActiveTabId()
    {
        return $this->getTabId($this->_tabs[$this->_activeTab]);
    }

    /**
     * Set Active Tab
     * Tab has to be not hidden and can show
     *
     * @param  string $tabId
     * @return $this
     */
    public function setActiveTab($tabId)
    {
        if (isset($this->_tabs[$tabId]) && $this->canShowTab($this->_tabs[$tabId])
            && !$this->getTabIsHidden($this->_tabs[$tabId])
        ) {
            $this->_activeTab = $tabId;
        }

        return $this;
    }

    /**
     * Set Active Tab
     *
     * @param  string $tabId
     * @return $this
     */
    protected function _setActiveTab($tabId)
    {
        foreach ($this->_tabs as $key => $tab) {
            if ($this->getTabId($tab) == $tabId) {
                $this->_activeTab = $key;
                $tab->setActive(true);
                return $this;
            }
        }

        return $this;
    }

    /**
     * @inheritDoc
     * @throws Exception
     */
    #[Override]
    protected function _beforeToHtml()
    {
        Mage::dispatchEvent('adminhtml_block_widget_tabs_html_before', ['block' => $this]);
        if ($activeTab = $this->getRequest()->getParam('active_tab')) {
            $this->setActiveTab($activeTab);
        } elseif ($activeTabId = Mage::getSingleton('admin/session')->getActiveTabId()) {
            $this->_setActiveTab($activeTabId);
        }

        if ($this->_activeTab === null && !empty($this->_tabs)) {
            $this->_activeTab = (reset($this->_tabs))->getId();
        }

        if (!empty($this->_afterTabIds)) {
            $this->_tabs = $this->_reorderTabs();
        }

        $this->assign('tabs', $this->_tabs);
        return parent::_beforeToHtml();
    }

    /**
     * Find the root parent Tab ID recursively.
     *
     * @param  string $currentAfterTabId
     * @param  int    $degree            degrees of separation between child and root parent
     * @return string the parent tab ID
     */
    protected function _getRootParentTabId($currentAfterTabId, &$degree)
    {
        if (array_key_exists($currentAfterTabId, $this->_afterTabIds)) {
            $degree++;
            return $this->_getRootParentTabId($this->_afterTabIds[$currentAfterTabId], $degree);
        }

        return $currentAfterTabId;
    }

    /**
     * @return array
     */
    protected function _reorderTabs()
    {
        // Set new position based on $afterTabId.
        foreach ($this->_afterTabIds as $tabId => $afterTabId) {
            if (array_key_exists($afterTabId, $this->_tabs)) {
                $degree = 1; // Initialize to 1 degree of separation.
                $parentAfterTabId = $this->_getRootParentTabId($afterTabId, $degree);
                $this->_tabPositions[$tabId] = $this->_tabPositions[$parentAfterTabId] + $degree;
                $degree++;
            }
        }

        asort($this->_tabPositions);

        $ordered = [];
        foreach (array_keys($this->_tabPositions) as $tabId) {
            if (isset($this->_tabs[$tabId])) {
                $tab = $this->_tabs[$tabId];
                $ordered[$tabId] = $tab;
            }
        }

        return $ordered;
    }

    /**
     * @return string
     */
    public function getJsObjectName()
    {
        return $this->getId() . 'JsTabs';
    }

    /**
     * @return array
     */
    public function getTabsIds()
    {
        if (empty($this->_tabs)) {
            return [];
        }

        return array_keys($this->_tabs);
    }

    /**
     * @param  Mage_Adminhtml_Block_Widget_Tab_Interface|Varien_Object $tab
     * @param  bool                                                    $withPrefix
     * @return string
     */
    public function getTabId($tab, $withPrefix = true)
    {
        if ($tab instanceof Mage_Adminhtml_Block_Widget_Tab_Interface) {
            return ($withPrefix ? $this->getId() . '_' : '') . $tab->getTabId();
        }

        return ($withPrefix ? $this->getId() . '_' : '') . $tab->getId();
    }

    /**
     * @param  Mage_Adminhtml_Block_Widget_Tab_Interface|Varien_Object $tab
     * @return bool
     */
    public function canShowTab($tab)
    {
        if ($tab instanceof Mage_Adminhtml_Block_Widget_Tab_Interface) {
            return $tab->canShowTab();
        }

        return true;
    }

    /**
     * @param  Mage_Adminhtml_Block_Widget_Tab_Interface|Varien_Object $tab
     * @return bool
     */
    public function getTabIsHidden($tab)
    {
        if ($tab instanceof Mage_Adminhtml_Block_Widget_Tab_Interface) {
            return $tab->isHidden();
        }

        return $tab->getIsHidden();
    }

    /**
     * @param  Mage_Adminhtml_Block_Widget_Tab_Interface|Varien_Object $tab
     * @return string
     */
    public function getTabUrl($tab)
    {
        if ($tab instanceof Mage_Adminhtml_Block_Widget_Tab_Interface) {
            if (method_exists($tab, 'getTabUrl')) {
                return $tab->getTabUrl();
            }

            return '#';
        }

        if (!is_null($tab->getUrl())) {
            return $tab->getUrl();
        }

        return '#';
    }

    /**
     * Retrieve the tab title, escaped for use in an HTML attribute
     *
     * Tab titles can come from stored data (the category editor uses attribute group names),
     * so they are escaped here rather than in each template. Existing entities are not encoded
     * again, so a template that still escapes the result shows the same text.
     *
     * @param  Mage_Adminhtml_Block_Widget_Tab_Interface|Varien_Object $tab
     * @return string
     */
    public function getTabTitle($tab)
    {
        if ($tab instanceof Mage_Adminhtml_Block_Widget_Tab_Interface) {
            $title = $tab->getTabTitle();
        } else {
            $title = $tab->getTitle();
        }

        return (string) $this->quoteEscape((string) $title);
    }

    /**
     * @param  Mage_Adminhtml_Block_Widget_Tab_Interface|Varien_Object $tab
     * @return string
     */
    public function getTabClass($tab)
    {
        if ($tab instanceof Mage_Adminhtml_Block_Widget_Tab_Interface) {
            if (method_exists($tab, 'getTabClass')) {
                return $tab->getTabClass();
            }

            return '';
        }

        return (string) $tab->getClass();
    }

    /**
     * @param  Mage_Adminhtml_Block_Widget_Tab_Interface|Varien_Object $tab
     * @return string
     */
    public function getTabLabel($tab)
    {
        if ($tab instanceof Mage_Adminhtml_Block_Widget_Tab_Interface) {
            return $this->escapeHtml($tab->getTabLabel());
        }

        return $this->escapeHtml($tab->getLabel());
    }

    /**
     * @param  Mage_Adminhtml_Block_Widget_Tab_Interface|Varien_Object $tab
     * @return string
     */
    public function getTabContent($tab)
    {
        if ($tab instanceof Mage_Adminhtml_Block_Widget_Tab_Interface) {
            if ($tab->getSkipGenerateContent()) {
                return '';
            }

            return $tab->toHtml();
        }

        return $tab->getContent();
    }

    /**
     * Mark tabs as dependent of each other
     * Arbitrary number of tabs can be specified, but at least two
     *
     * @param string $tabOneId
     * @param string $tabTwoId
     */
    public function bindShadowTabs($tabOneId, $tabTwoId)
    {
        $tabs = [];
        $args = func_get_args();
        if (($args !== []) && (count($args) > 1)) {
            foreach ($args as $tabId) {
                if (isset($this->_tabs[$tabId])) {
                    $tabs[$tabId] = $tabId;
                }
            }

            $blockId = $this->getId();
            foreach ($tabs as $tabId) {
                foreach ($tabs as $tabToId) {
                    if ($tabId !== $tabToId) {
                        if (!$this->_tabs[$tabToId]->getDataByKey('shadow_tabs')) {
                            $this->_tabs[$tabToId]->setData('shadow_tabs', []);
                        }

                        $this->_tabs[$tabToId]->setData('shadow_tabs', array_merge(
                            $this->_tabs[$tabToId]->getDataByKey('shadow_tabs'),
                            [$blockId . '_' . $tabId],
                        ));
                    }
                }
            }
        }
    }

    /**
     * Obtain shadow tabs information
     *
     * @param  bool         $asJson
     * @return array|string
     */
    public function getAllShadowTabs($asJson = true)
    {
        $result = [];
        if (!empty($this->_tabs)) {
            $blockId = $this->getId();
            foreach (array_keys($this->_tabs) as $tabId) {
                if ($this->_tabs[$tabId]->getDataByKey('shadow_tabs')) {
                    $result[$blockId . '_' . $tabId] = $this->_tabs[$tabId]->getDataByKey('shadow_tabs');
                }
            }
        }

        if ($asJson) {
            return Mage::helper('core')->jsonEncode($result);
        }

        return $result;
    }

    /**
     * Set tab property by tab's identifier
     *
     * @param  string $tab
     * @param  string $key
     * @param  mixed  $value
     * @return $this
     */
    public function setTabData($tab, $key, $value)
    {
        if (isset($this->_tabs[$tab]) && $this->_tabs[$tab] instanceof Varien_Object) {
            if ($key == 'url') {
                $value = $this->getUrl($value, ['_current' => true, '_use_rewrite' => true]);
            }

            $this->_tabs[$tab]->setData($key, $value);
        }

        return $this;
    }

    /**
     * Removes tab with passed id from tabs block
     *
     * @param  string $tabId
     * @return $this
     */
    public function removeTab($tabId)
    {
        if (isset($this->_tabs[$tabId])) {
            unset($this->_tabs[$tabId]);
        }

        return $this;
    }
}
