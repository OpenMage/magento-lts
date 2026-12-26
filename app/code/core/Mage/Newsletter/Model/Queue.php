<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Newsletter
 */

use Symfony\Component\Validator\Constraints\Email;

/**
 * Newsletter queue model.
 *
 * @package    Mage_Newsletter
 *
 * @method Mage_Newsletter_Model_Resource_Queue            _getResource()
 * @method Mage_Newsletter_Model_Resource_Queue_Collection getCollection()
 * @method string                                          getNewsletterSenderEmail()
 * @method string                                          getNewsletterSenderName()
 * @method string                                          getNewsletterStyles()
 * @method string                                          getNewsletterSubject()
 * @method string                                          getNewsletterText()
 * @method int                                             getNewsletterType()
 * @method string                                          getQueueFinishAt()
 * @method string                                          getQueueStartAt()
 * @method int                                             getQueueStatus()
 * @method Mage_Newsletter_Model_Resource_Queue            getResource()
 * @method Mage_Newsletter_Model_Resource_Queue_Collection getResourceCollection()
 * @method int                                             getTemplateId()
 * @method $this                                           setNewsletterSenderEmail(string $value)
 * @method $this                                           setNewsletterSenderName(string $value)
 * @method $this                                           setNewsletterStyles(string $value)
 * @method $this                                           setNewsletterSubject(string $value)
 * @method $this                                           setNewsletterText(string $value)
 * @method $this                                           setNewsletterType(int $value)
 * @method $this                                           setQueueFinishAt(string $value)
 * @method $this                                           setQueueStartAt(string $value)
 * @method $this                                           setQueueStatus(int $value)
 * @method $this                                           setTemplateId(int $value)
 */
class Mage_Newsletter_Model_Queue extends Mage_Core_Model_Template
{
    /**
     * Newsletter Template object
     *
     * @var null|Mage_Newsletter_Model_Template
     */
    protected $_template;

    /**
     * Subscribers collection
     * @var null|Mage_Newsletter_Model_Resource_Subscriber_Collection
     */
    protected $_subscribersCollection = null;

    /**
     * save template flag
     *
     * @var bool
     * @deprecated since 1.4.0.1
     */
    protected $_saveTemplateFlag = false;

    /**
     * Save stores flag.
     *
     * @var bool
     */
    protected $_saveStoresFlag = false;

    /**
     * Stores assigned to queue.
     *
     * @var array
     */
    protected $_stores = [];

    public const STATUS_NEVER = 0;

    public const STATUS_SENDING = 1;

    public const STATUS_CANCEL = 2;

    public const STATUS_SENT = 3;

    public const STATUS_PAUSE = 4;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('newsletter/queue');
    }

    /**
     * Validate the newsletter sender
     *
     * The sender email becomes the sendmail envelope sender (-f) when Set Return-Path is enabled.
     *
     * @throws Mage_Core_Exception
     */
    public function validate(): void
    {
        if ($this->getValidationHelper()->validateEmailSenderName($this->getNewsletterSenderName())->count() > 0) {
            Mage::throwException(Mage::helper('newsletter')->__('Please enter a sender name.'));
        }

        $email = $this->getNewsletterSenderEmail();
        if (!Mage_Core_Model_Email_Transport::isValidReturnPath($email)
            || $this->getValidationHelper()->validateEmail(value: $email, mode: Email::VALIDATION_MODE_HTML5)->count() > 0
        ) {
            Mage::throwException(Mage::helper('newsletter')->__('Please enter a valid sender email address.'));
        }
    }

    /**
     * Validate the sender when it changes. The sending cron also saves the queue and must not fail on older rows.
     *
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave()
    {
        if ($this->dataHasChangedFor('newsletter_sender_email') || $this->dataHasChangedFor('newsletter_sender_name')) {
            $this->validate();
        }

        return parent::_beforeSave();
    }

    /**
     * Return: is this queue newly created or not.
     *
     * @return bool
     */
    public function isNew()
    {
        return (is_null($this->getQueueStatus()));
    }

    /**
     * Returns subscribers collection for this queue
     *
     * @return Mage_Newsletter_Model_Resource_Subscriber_Collection
     */
    public function getSubscribersCollection()
    {
        $this->_subscribersCollection ??= Mage::getResourceModel('newsletter/subscriber_collection')
            ->useQueue($this);

        return $this->_subscribersCollection;
    }

    /**
     * Add template data to queue.
     *
     * @param  Varien_Object $data
     * @return $this
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_4_0_1)]
    public function addTemplateData($data)
    {
        $template = $this->getTemplate();
        if ($data->getTemplateId() && $data->getTemplateId() != $template->getId()) {
            $template->load($data->getTemplateId());
        }

        return $this;
    }

    /**
     * Set $_data['queue_start'] based on string from backend, which based on locale.
     *
     * @param  null|string $startAt start date of the mailing queue
     * @return $this
     */
    public function setQueueStartAtByString($startAt)
    {
        if (is_null($startAt) || $startAt == '') {
            $this->setQueueStartAt(null);
        } else {
            $locale = Mage::app()->getLocale();
            $format = $locale->getDateTimeFormat(Mage_Core_Model_Locale::FORMAT_TYPE_MEDIUM);
            $time = $locale->date($startAt, $format)->getTimestamp();
            $this->setQueueStartAt(Mage::getModel('core/date')->gmtDate(null, $time));
        }

        return $this;
    }

    /**
     * Send messages to subscribers for this queue
     *
     * @param  int   $count
     * @return $this
     */
    public function sendPerSubscriber($count = 20, array $additionalVariables = [])
    {
        $storeIds = array_values($this->getStores());
        if ($storeIds === []) {
            $storeIds = [null];
        }

        $disabledStoreIds = array_values(array_filter(
            $storeIds,
            static fn($storeId) => Mage::getStoreConfigFlag('system/smtp/disable', $storeId),
        ));
        if ($disabledStoreIds === $storeIds) {
            return $this;
        }

        if ($this->getQueueStatus() != self::STATUS_SENDING
            && ($this->getQueueStatus() != self::STATUS_NEVER && $this->getQueueStartAt())
        ) {
            return $this;
        }

        if ($this->getSubscribersCollection()->getSize() == 0) {
            $this->_finishQueue();
            return $this;
        }

        $collection = $this->getSubscribersCollection()
            ->useOnlyUnsent()
            ->showCustomerInfo()
            ->setPageSize($count)
            ->setCurPage(1);
        if ($disabledStoreIds !== []) {
            $collection->addFieldToFilter('main_table.store_id', ['nin' => $disabledStoreIds]);
        }

        $collection->load();

        $sender = Mage::getModel('core/email_template');
        $sender->setSenderName($this->getNewsletterSenderName())
            ->setSenderEmail($this->getNewsletterSenderEmail())
            ->setTemplateType(self::TYPE_HTML)
            ->setTemplateSubject($this->getNewsletterSubject())
            ->setTemplateText($this->getNewsletterText())
            ->setTemplateStyles($this->getNewsletterStyles())
            ->setTemplateFilter(Mage::helper('newsletter')->getTemplateProcessor());

        /** @var Mage_Newsletter_Model_Subscriber $item */
        foreach ($collection->getItems() as $item) {
            $email = $item->getSubscriberEmail();
            $name = $item->getSubscriberFullName();

            $sender->emulateDesign($item->getStoreId());
            $successSend = $sender->send($email, $name, ['subscriber' => $item]);
            $sender->revertDesign();

            if ($successSend) {
                $item->received($this);
            } else {
                $problem = Mage::getModel('newsletter/problem');
                $notification = Mage::helper('newsletter')->__('Please refer to exeption.log');
                $problem->addSubscriberData($item)
                    ->addQueueData($this)
                    ->addErrorData(new Exception($notification))
                    ->save();
                $item->received($this);
            }
        }

        if ((count($collection->getItems()) < $count - 1 || count($collection->getItems()) === 0)
            && ($disabledStoreIds === [] || !$this->hasUnsentSubscribers())
        ) {
            $this->_finishQueue();
        }

        return $this;
    }

    protected function hasUnsentSubscribers(): bool
    {
        return Mage::getResourceModel('newsletter/subscriber_collection')
            ->useQueue($this)
            ->useOnlyUnsent()
            ->getSize() > 0;
    }

    /**
     * Finish queue: set status SENT and update finish date
     *
     * @return $this
     */
    protected function _finishQueue()
    {
        $this->setQueueFinishAt(Mage::getSingleton('core/date')->gmtDate());
        $this->setQueueStatus(self::STATUS_SENT);
        $this->save();

        return $this;
    }

    /**
     * Getter data for saving
     *
     * @return array<string, int|string>
     */
    public function getDataForSave()
    {
        return [
            'template_id' => $this->getTemplateId(),
            'queue_status' => $this->getQueueStatus(),
            'queue_start_at' => $this->getQueueStartAt(),
            'queue_finish_at' => $this->getQueueFinishAt(),
        ];
    }

    /**
     * Add subscribers to queue.
     *
     * @return $this
     */
    public function addSubscribersToQueue(array $subscriberIds)
    {
        $this->_getResource()->addSubscribersToQueue($this, $subscriberIds);
        return $this;
    }

    /**
     * Setter for save template flag.
     *
     * @param  bool|int|string $value
     * @return $this
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_4_0_1)]
    public function setSaveTemplateFlag($value)
    {
        $this->_saveTemplateFlag = (bool) $value;
        return $this;
    }

    /**
     * Getter for save template flag.
     *
     * @return bool
     */
    #[Deprecated(since: OpenMageVersionInterface::VERSION_1_4_0_1)]
    public function getSaveTemplateFlag()
    {
        return $this->_saveTemplateFlag;
    }

    /**
     * Setter for save stores flag.
     *
     * @param  bool|int|string $value
     * @return $this
     */
    public function setSaveStoresFlag($value)
    {
        $this->_saveStoresFlag = (bool) $value;
        return $this;
    }

    /**
     * Getter for save stores flag.
     *
     * @return bool
     */
    public function getSaveStoresFlag()
    {
        return $this->_saveStoresFlag;
    }

    /**
     * Setter for stores of queue.
     *
     * @return $this
     */
    public function setStores(array $storesIds)
    {
        $this->setSaveStoresFlag(true);
        $this->_stores = $storesIds;
        return $this;
    }

    /**
     * Getter for stores of queue.
     *
     * @return array
     */
    public function getStores()
    {
        if (!$this->_stores) {
            $this->_stores = $this->_getResource()->getStores($this);
        }

        return $this->_stores;
    }

    /**
     * Retrieve Newsletter Template object
     *
     * @return Mage_Newsletter_Model_Template
     */
    public function getTemplate()
    {
        $this->_template ??= Mage::getModel('newsletter/template')
            ->load($this->getTemplateId());

        return $this->_template;
    }

    /**
     * @inheritDoc
     */
    public function getType()
    {
        return $this->getNewsletterType();
    }
}
