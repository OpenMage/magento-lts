<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */
/**
 * @package    Mage_Adminhtml
 *
 * @method $this  setCloseText(string $value)
 * @method $this  setCriticalText(string $value)
 * @method $this  setHeaderText(string $value)
 * @method $this  setMajorText(string $value)
 * @method $this  setMinorText(string $value)
 * @method $this  setNoticeMessageText(string $value)
 * @method $this  setNoticeMessageUrl(string $value)
 * @method $this  setNoticeSeverity(string $value)
 * @method $this  setNoticeText(string $value)
 * @method $this  setReadDetailsText(string $value)
 *
 * @property string $_aclResourcePath
 */
class Mage_Adminhtml_Block_Notification_Window extends Mage_Adminhtml_Block_Notification_Toolbar
{
    /**
     * XML path of Severity icons url
     */
    #[Deprecated]
    public const XML_SEVERITY_ICONS_URL_PATH  = 'system/adminnotification/severity_icons_url';

    /**
     * Severity icons url
     *
     * @var null|string
     */
    protected $_severityIconsUrl;

    /**
     * Is available flag
     *
     * @var null|bool
     */
    protected $_available = null;

    /**
     * @inheritDoc
     */
    #[Override]
    protected function _construct()
    {
        parent::_construct();

        $this->setHeaderText($this->escapeHtml($this->__('Incoming Message')));
        $this->setCloseText($this->escapeHtml($this->__('close')));
        $this->setReadDetailsText($this->escapeHtml($this->__('Read details')));
        $this->setNoticeText($this->escapeHtml($this->__('NOTICE')));
        $this->setMinorText($this->escapeHtml($this->__('MINOR')));
        $this->setMajorText($this->escapeHtml($this->__('MAJOR')));
        $this->setCriticalText($this->escapeHtml($this->__('CRITICAL')));

        $this->setNoticeMessageText($this->escapeHtml($this->getLastNotice()->getTitle()));
        $this->setNoticeMessageUrl($this->escapeUrl($this->getLastNotice()->getUrl()));

        switch ($this->getLastNotice()->getSeverity()) {
            default:
            case Mage_AdminNotification_Model_Inbox::SEVERITY_NOTICE:
                $severity = 'SEVERITY_NOTICE';
                break;
            case Mage_AdminNotification_Model_Inbox::SEVERITY_MINOR:
                $severity = 'SEVERITY_MINOR';
                break;
            case Mage_AdminNotification_Model_Inbox::SEVERITY_MAJOR:
                $severity = 'SEVERITY_MAJOR';
                break;
            case Mage_AdminNotification_Model_Inbox::SEVERITY_CRITICAL:
                $severity = 'SEVERITY_CRITICAL';
                break;
        }

        $this->setNoticeSeverity($severity);
    }

    /**
     * Can we show notification window
     *
     * @return bool
     * @throws Exception
     */
    public function canShow()
    {
        if (!is_null($this->_available)) {
            return $this->_available;
        }

        if (!Mage::getSingleton('admin/session')->isFirstPageAfterLogin()) {
            $this->_available = false;
            return false;
        }

        if (!$this->isModuleOutputEnabled('Mage_AdminNotification')) {
            $this->_available = false;
            return false;
        }

        if (!$this->_isAllowed()) {
            $this->_available = false;
            return false;
        }

        $this->_available ??= $this->isShow();

        return $this->_available;
    }

    /**
     * Return swf object url
     *
     * @return string
     */
    #[Deprecated(message: 'v19.4.16')]
    public function getObjectUrl()
    {
        return $this->_getHelper()->getPopupObjectUrl();
    }

    /**
     * Retrieve Last Notice object
     *
     * @return Mage_AdminNotification_Model_Inbox
     */
    public function getLastNotice()
    {
        return $this->_getHelper()->getLatestNotice();
    }

    /**
     * Retrieve severity icons url
     *
     * @return string
     * @throws Mage_Core_Exception
     */
    public function getSeverityIconsUrl()
    {
        $this->_severityIconsUrl ??= sprintf(
            '%s/%s.gif',
            $this->getSkinUrl('images/severity'),
            $this->getSeverityText(),
        );

        return $this->_severityIconsUrl;
    }

    /**
     * Retrieve severity text
     *
     * @return string
     */
    public function getSeverityText()
    {
        return strtolower(str_replace('SEVERITY_', '', $this->getNoticeSeverity()));
    }

    /**
     * Check if current block allowed in ACL
     *
     * @return bool
     */
    protected function _isAllowed()
    {
        if (!is_null($this->_aclResourcePath)) {
            return Mage::getSingleton('admin/session')
                ->isAllowed('admin/system/adminnotification/show_toolbar');
        }

        return true;
    }
    /**
     * @return string|null
     */
    public function getCloseText()
    {
        return $this->getDataByKey('close_text');
    }
    /**
     * @return string|null
     */
    public function getCriticalText()
    {
        return $this->getDataByKey('critical_text');
    }
    /**
     * @return string|null
     */
    public function getHeaderText()
    {
        return $this->getDataByKey('header_text');
    }
    /**
     * @return string|null
     */
    public function getMajorText()
    {
        return $this->getDataByKey('major_text');
    }
    /**
     * @return string|null
     */
    public function getMinorText()
    {
        return $this->getDataByKey('minor_text');
    }
    /**
     * @return string|null
     */
    public function getNoticeMessageText()
    {
        return $this->getDataByKey('notice_message_text');
    }
    /**
     * @return string|null
     */
    public function getNoticeMessageUrl()
    {
        return $this->getDataByKey('notice_message_url');
    }
    /**
     * @return string|null
     */
    public function getNoticeSeverity()
    {
        return $this->getDataByKey('notice_severity');
    }
    /**
     * @return string|null
     */
    public function getNoticeText()
    {
        return $this->getDataByKey('notice_text');
    }
    /**
     * @return string|null
     */
    public function getReadDetailsText()
    {
        return $this->getDataByKey('read_details_text');
    }
}
