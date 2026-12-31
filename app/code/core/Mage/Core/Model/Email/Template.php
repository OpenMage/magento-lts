<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */
/**
 * Template model
 *
 * Example:
 *
 * // Loading of template
 * $emailTemplate  = Mage::getModel('core/email_template')
 *    ->load(Mage::getStoreConfig('path_to_email_template_id_config'));
 * $variables = array(
 *    'someObject' => Mage::getSingleton('some_model')
 *    'someString' => 'Some string value'
 * );
 * $emailTemplate->send('some@domain.com', 'Name Of User', $variables);
 *
 * @package    Mage_Adminhtml
 *
 * @method Mage_Core_Model_Resource_Email_Template            _getResource()
 * @method Mage_Core_Model_Resource_Email_Template_Collection getCollection()
 * @method Mage_Core_Model_Resource_Email_Template            getResource()
 * @method Mage_Core_Model_Resource_Email_Template_Collection getResourceCollection()
 * @method string                                             getTemplateStyles()
 * @method string                                             getTemplateText()
 * @method int                                                hasQueue()
 * @method $this                                              setAddedAt(string $value)
 * @method $this                                              setInlineCssFile(string $value)
 * @method $this                                              setModifiedAt(string $value)
 * @method $this                                              setOrigTemplateCode(string $value)
 * @method $this                                              setOrigTemplateVariables(string $value)
 * @method $this                                              setQueue(Mage_Core_Model_Abstract $value)
 * @method $this                                              setSenderEmail(string $value)
 * @method $this                                              setSenderName(string $value)
 * @method $this                                              setSentSuccess(bool $value)
 * @method $this                                              setTemplateCode(string $value)
 * @method $this                                              setTemplateId(int $value)
 * @method $this                                              setTemplateSenderEmail(string $value)
 * @method $this                                              setTemplateSenderName(string $value)
 * @method $this                                              setTemplateStyles(string $value)
 * @method $this                                              setTemplateSubject(string $value)
 * @method $this                                              setTemplateText(string $value)
 * @method $this                                              setTemplateType(int $value)
 * @method $this                                              setUseAbsoluteLinks(bool $value)
 */
class Mage_Core_Model_Email_Template extends Mage_Core_Model_Email_Template_Abstract
{
    /**
     * Configuration path for default email templates
     */
    public const XML_PATH_TEMPLATE_EMAIL               = 'global/template/email';

    public const XML_PATH_SENDING_SET_RETURN_PATH      = 'system/smtp/set_return_path';

    public const XML_PATH_SENDING_RETURN_PATH_EMAIL    = 'system/smtp/return_path_email';

    protected $_templateFilter;

    protected $_preprocessFlag = false;

    protected $_mail;

    protected $_bccEmails = [];

    protected static $_defaultTemplates;

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('core/email_template');
    }

    /**
     * Retrieve mail object instance
     *
     * @return Zend_Mail
     */
    public function getMail()
    {
        $this->_mail ??= new Zend_Mail('utf-8');

        return $this->_mail;
    }

    /**
     * Declare template processing filter
     *
     * @return $this
     */
    public function setTemplateFilter(Varien_Filter_Template $filter)
    {
        $this->_templateFilter = $filter;
        return $this;
    }

    /**
     * Get filter object for template processing logi
     *
     * @return Mage_Core_Model_Email_Template_Filter
     */
    public function getTemplateFilter()
    {
        if (empty($this->_templateFilter)) {
            $this->_templateFilter = Mage::getModel('core/email_template_filter');
            $this->_templateFilter->setUseAbsoluteLinks($this->getUseAbsoluteLinks())
                ->setStoreId($this->getDesignConfig()->getStore());
        }

        return $this->_templateFilter;
    }

    /**
     * Load template by code
     *
     * @param  string $templateCode
     * @return $this
     */
    public function loadByCode($templateCode)
    {
        $this->addData($this->getResource()->loadByCode($templateCode));
        return $this;
    }

    /**
     * Load default email template from locale translate
     *
     * @param  string $templateId
     * @param  string $locale
     * @return $this
     */
    public function loadDefault($templateId, $locale = null)
    {
        $defaultTemplates = self::getDefaultTemplates();
        if (!isset($defaultTemplates[$templateId])) {
            return $this;
        }

        $data = &$defaultTemplates[$templateId];
        $this->setTemplateType($data['type'] == 'html' ? self::TYPE_HTML : self::TYPE_TEXT);

        $templateText = Mage::app()->getTranslator()->getTemplateFile(
            $data['file'],
            'email',
            $locale,
        );

        if (preg_match('/<!--@subject\s*(.*?)\s*@-->/u', $templateText, $matches)) {
            $this->setTemplateSubject($matches[1]);
            $templateText = str_replace($matches[0], '', $templateText);
        }

        if (preg_match('/<!--@vars\s*((?:.)*?)\s*@-->/us', $templateText, $matches)) {
            $this->setData('orig_template_variables', str_replace("\n", '', $matches[1]));
            $templateText = str_replace($matches[0], '', $templateText);
        }

        if (preg_match('/<!--@styles\s*(.*?)\s*@-->/s', $templateText, $matches)) {
            $this->setTemplateStyles($matches[1]);
            $templateText = str_replace($matches[0], '', $templateText);
        }

        /**
         * Remove comment lines
         */
        $templateText = preg_replace('#\{\*.*\*\}#suU', '', $templateText);

        $this->setTemplateText($templateText);
        $this->setId($templateId);

        return $this;
    }

    /**
     * Retrieve default templates from config
     *
     * @return array
     */
    public static function getDefaultTemplates()
    {
        self::$_defaultTemplates ??= Mage::getConfig()->getNode(self::XML_PATH_TEMPLATE_EMAIL)->asArray();

        return self::$_defaultTemplates;
    }

    /**
     * Retrieve default templates as options array
     *
     * @return array
     */
    public static function getDefaultTemplatesAsOptionsArray()
    {
        $options = [
            ['value' => '', 'label' => ''],
        ];

        $idLabel = [];
        foreach (self::getDefaultTemplates() as $templateId => $row) {
            $module = isset($row['@']) && isset($row['@']['module']) ? $row['@']['module'] : 'adminhtml';

            $idLabel[$templateId] = Mage::helper($module)->__($row['label']);
        }

        asort($idLabel);
        foreach ($idLabel as $templateId => $label) {
            $options[] = ['value' => $templateId, 'label' => $label];
        }

        return $options;
    }

    /**
     * Return template id
     * return int|null
     */
    #[Override]
    public function getId()
    {
        return $this->getTemplateId();
    }

    /**
     * Set id of template
     * @param  int   $value
     * @return $this
     */
    #[Override]
    public function setId($value)
    {
        return $this->setTemplateId($value);
    }

    /**
     * Return true if this template can be used for sending queue as main template
     *
     * @return bool
     */
    public function isValidForSend()
    {
        return !Mage::getStoreConfigFlag('system/smtp/disable')
            && $this->getSenderName()
            && $this->getSenderEmail()
            && $this->getTemplateSubject();
    }

    /**
     * @inheritDoc
     */
    public function getType()
    {
        return $this->getTemplateType();
    }

    /**
     * Process email template code
     *
     * @return string
     */
    public function getProcessedTemplate(array $variables = [])
    {
        $processor = $this->getTemplateFilter();
        $processor->setUseSessionInUrl(false)
            ->setPlainTemplateMode($this->isPlain());

        if (!$this->_preprocessFlag) {
            $variables['this'] = $this;
        }

        if (isset($variables['subscriber']) && ($variables['subscriber'] instanceof Mage_Newsletter_Model_Subscriber)) {
            $processor->setStoreId($variables['subscriber']->getStoreId());
        }

        // Apply design config so that all subsequent code will run within the context of the correct store
        $this->_applyDesignConfig();

        // Populate the variables array with store, store info, logo, etc. variables
        $variables = $this->_addEmailVariables($variables, $processor->getStoreId());

        $processor
            ->setTemplateProcessor($this->getTemplateByConfigPath(...))
            ->setIncludeProcessor($this->getInclude(...))
            ->setVariables($variables);

        try {
            // Filter the template text so that all HTML content will be present
            $result = $processor->filter($this->getTemplateText());
            // If the {{inlinecss file=""}} directive was included in the template, grab filename to use for inlining
            $this->setInlineCssFile($processor->getInlineCssFile());
            // Now that all HTML has been assembled, run email through CSS inlining process
            $processedResult = $this->getPreparedTemplateText($result);
        } catch (Exception $exception) {
            $this->_cancelDesignConfig();
            throw $exception;
        }

        $this->_cancelDesignConfig();
        return $processedResult;
    }

    /**
     * Makes additional text preparations for HTML templates
     *
     * @return string
     */
    /**
     * @param  null|string $html
     * @return string
     */
    public function getPreparedTemplateText($html = null)
    {
        if ($this->isPlain() && $html) {
            return $html;
        }

        if ($this->isPlain()) {
            return $this->getTemplateText();
        }

        return $this->_applyInlineCss($html);
    }

    /**
     * Get template code for include directive
     *
     * @param  string $template
     * @return string
     */
    public function getInclude($template, array $variables)
    {
        $thisClass = self::class;
        $includeTemplate = new $thisClass();
        $includeTemplate->loadByCode($template);

        return $includeTemplate->getProcessedTemplate($variables);
    }

    /**
     * Send mail to recipient
     *
     * @param  array|string      $email     E-mail(s)
     * @param  null|array|string $name      receiver name(s)
     * @param  array             $variables template variables
     * @return bool
     **/
    public function send($email, $name = null, array $variables = [])
    {
        if (!$this->isValidForSend()) {
            Mage::logException(new Exception('This letter cannot be sent.')); // translation is intentionally omitted
            return false;
        }

        $emails = array_values((array) $email);
        $names = is_array($name) ? $name : (array) $name;
        $names = array_values($names);
        foreach ($emails as $key => $email) {
            $names[$key] ??= substr($email, 0, strpos($email, '@'));
        }

        $variables['email'] = reset($emails);
        $variables['name'] = reset($names);

        $this->setUseAbsoluteLinks(true);
        $text = $this->getProcessedTemplate($variables, true);
        $subject = $this->getProcessedTemplateSubject($variables);

        $setReturnPath = Mage::getStoreConfigAsInt(self::XML_PATH_SENDING_SET_RETURN_PATH);
        $returnPathEmail = match ($setReturnPath) {
            1 => $this->getSenderEmail(),
            2 => Mage::getStoreConfig(self::XML_PATH_SENDING_RETURN_PATH_EMAIL),
            default => null,
        };

        if ($this->hasQueue() && $this->getQueue() instanceof Mage_Core_Model_Email_Queue) {
            $emailQueue = $this->getQueue();
            $emailQueue->clearRecipients();
            $emailQueue->setMessageBody($text);
            $emailQueue->setMessageParameters([
                'subject'           => $subject,
                'return_path_email' => $returnPathEmail,
                'is_plain'          => $this->isPlain(),
                'from_email'        => $this->getSenderEmail(),
                'from_name'         => $this->getSenderName(),
                'reply_to'          => $this->getMail()->getReplyTo(),
                'return_to'         => $this->getMail()->getReturnPath(),
            ])
                ->addRecipients($emails, $names, Mage_Core_Model_Email_Queue::EMAIL_TYPE_TO)
                ->addRecipients($this->_bccEmails, [], Mage_Core_Model_Email_Queue::EMAIL_TYPE_BCC);
            $emailQueue->addMessageToQueue();

            return true;
        }

        ini_set('SMTP', Mage::getStoreConfig('system/smtp/host'));
        ini_set('smtp_port', Mage::getStoreConfig('system/smtp/port'));

        $mail = $this->getMail();

        // Passed to this message only, not set as the default transport, so the envelope sender does not carry over to later emails
        $returnPathTransport = Mage_Core_Model_Email_Transport::createForReturnPath($returnPathEmail);

        foreach ($emails as $key => $email) {
            $mail->addTo($email, $this->getBase64EncodedString($names[$key]));
        }

        if ($this->isPlain()) {
            $mail->setBodyText($text);
        } else {
            $mail->setBodyHtml($text);
        }

        $mail->setSubject($this->getBase64EncodedString($subject));
        $mail->setFrom($this->getSenderEmail(), $this->getSenderName());

        try {
            $transport = new Varien_Object();

            Mage::dispatchEvent('email_template_send_before', [
                'mail'      => $mail,
                'template'  => $this,
                'transport' => $transport,
                'variables' => $variables,
            ]);

            if ($transport->getTransport()) {
                $mail->send($transport->getTransport());
            } elseif ($returnPathTransport instanceof Mage_Core_Model_Email_Transport) {
                $mail->send($returnPathTransport);
            } else {
                $mail->send();
            }

            foreach ($emails as $email) {
                Mage::dispatchEvent('email_template_send_after', [
                    'to'         => $email,
                    'html'       => !$this->isPlain(),
                    'subject'    => $subject,
                    'template'   => $this->getTemplateId(),
                    'email_body' => $text,
                ]);
            }

            $this->_mail = null;
        } catch (Exception $exception) {
            $this->_mail = null;
            Mage::logException($exception);
            return false;
        }

        return true;
    }

    /**
     * Send transactional email to recipient
     *
     * @param int|string        $templateId
     * @param array|string      $sender     sender information, can be declared as part of config path
     * @param string            $email      recipient email
     * @param null|array|string $name       recipient name
     * @param array             $vars       variables which can be used in template
     * @param null|int          $storeId
     *
     * @return $this
     * @throws Mage_Core_Exception
     */
    public function sendTransactional($templateId, $sender, $email, $name, $vars = [], $storeId = null)
    {
        $this->setSentSuccess(false);
        if (($storeId === null) && $this->getDesignConfig()->getStore()) {
            $storeId = $this->getDesignConfig()->getStore();
        }

        if (is_numeric($templateId)) {
            $queue = $this->getQueue();
            $this->load($templateId);
            $this->setQueue($queue);
        } else {
            $localeCode = Mage::getStoreConfig('general/locale/code', $storeId);
            $this->loadDefault($templateId, $localeCode);
        }

        if (!$this->getId()) {
            throw Mage::exception('Mage_Core', Mage::helper('core')->__('Invalid transactional email code: %s', $templateId));
        }

        if (!is_array($sender)) {
            $this->setSenderName(Mage::getStoreConfig('trans_email/ident_' . $sender . '/name', $storeId));
            $this->setSenderEmail(Mage::getStoreConfig('trans_email/ident_' . $sender . '/email', $storeId));
        } else {
            $this->setSenderName($sender['name']);
            $this->setSenderEmail($sender['email']);
        }

        $vars['store'] ??= Mage::app()->getStore($storeId);

        $this->setSentSuccess($this->send($email, $name, $vars));
        return $this;
    }

    /**
     * Process email subject
     *
     * @return string
     */
    public function getProcessedTemplateSubject(array $variables)
    {
        $processor = $this->getTemplateFilter();

        if (!$this->_preprocessFlag) {
            $variables['this'] = $this;
        }

        $processor->setVariables($variables);

        $this->_applyDesignConfig();
        try {
            $processedResult = $processor->filter($this->getTemplateSubject());
        } catch (Exception $exception) {
            $this->_cancelDesignConfig();
            throw $exception;
        }

        $this->_cancelDesignConfig();
        return $processedResult;
    }

    /**
     * @param  array|string $bcc
     * @return $this
     */
    public function addBcc($bcc)
    {
        if (is_array($bcc)) {
            foreach ($bcc as $email) {
                $this->_bccEmails[] = $email;
                $this->getMail()->addBcc($email);
            }
        } elseif ($bcc) {
            $this->_bccEmails[] = $bcc;
            $this->getMail()->addBcc($bcc);
        }

        return $this;
    }

    /**
     * Set Return Path
     *
     * @param  string $email
     * @return $this
     */
    public function setReturnPath($email)
    {
        $this->getMail()->setReturnPath($email);
        return $this;
    }

    /**
     * Add Reply-To header
     *
     * @param  string $email
     * @return $this
     */
    public function setReplyTo($email)
    {
        $this->getMail()->setReplyTo($email);
        return $this;
    }

    /**
     * Parse variables string into array of variables
     *
     * @param  string $variablesString
     * @return array
     */
    protected function _parseVariablesString($variablesString)
    {
        $variables = [];
        if ($variablesString && is_string($variablesString)) {
            $variablesString = str_replace("\n", '', $variablesString);
            $variables = Zend_Json::decode($variablesString);
        }

        return is_array($variables) ? $variables : [];
    }

    /**
     * Retrieve option array of variables
     *
     * @param  bool  $withGroup if true wrap variable options in group
     * @return array
     */
    public function getVariablesOptionArray($withGroup = false)
    {
        $optionArray = [];
        $variables = $this->_parseVariablesString($this->getDataByKey('orig_template_variables'));
        if ($variables) {
            foreach ($variables as $value => $label) {
                if (!is_scalar($label)) {
                    continue;
                }

                $optionArray[] = [
                    'value' => '{{' . $value . '}}',
                    'label' => Mage::helper('core')->__('%s', Mage::helper('core')->escapeHtml((string) $label)),
                ];
            }

            if ($withGroup) {
                $optionArray = [
                    'label' => Mage::helper('core')->__('Template Variables'),
                    'value' => $optionArray,
                ];
            }
        }

        return $optionArray;
    }

    /**
     * Validate email template code
     *
     * {@inheritDoc}
     */
    #[Override]
    protected function _beforeSave()
    {
        $code = $this->getTemplateCode();
        if (empty($code)) {
            Mage::throwException(Mage::helper('core')->__('The template Name must not be empty.'));
        }

        if ($this->_getResource()->checkCodeUsage($this)) {
            Mage::throwException(Mage::helper('core')->__('Duplicate Of Template Name'));
        }

        return parent::_beforeSave();
    }

    protected function getBase64EncodedString(string $string): string
    {
        return '=?utf-8?B?' . base64_encode($string) . '?=';
    }
    /**
     * @return null|string
     */
    public function getAddedAt()
    {
        return $this->getDataByKey('added_at');
    }
    /**
     * @return null|string
     */
    public function getModifiedAt()
    {
        return $this->getDataByKey('modified_at');
    }
    /**
     * @return null|string
     */
    public function getOrigTemplateCode()
    {
        return $this->getDataByKey('orig_template_code');
    }
    /**
     * @return null|string
     */
    public function getOrigTemplateVariables()
    {
        return $this->getDataByKey('orig_template_variables');
    }
    /**
     * @return null|Mage_Core_Model_Email_Queue
     */
    public function getQueue()
    {
        return $this->getDataByKey('queue');
    }
    /**
     * @return null|string
     */
    public function getSenderEmail()
    {
        return $this->getDataByKey('sender_email');
    }
    /**
     * @return null|string
     */
    public function getSenderName()
    {
        return $this->getDataByKey('sender_name');
    }
    /**
     * @return null|bool
     */
    public function getSentSuccess()
    {
        return $this->getDataByKey('sent_success');
    }
    /**
     * @return null|int
     */
    public function getTemplateActual()
    {
        return $this->getDataByKey('template_actual');
    }
    /**
     * @return null|string
     */
    public function getTemplateCode()
    {
        return $this->getDataByKey('template_code');
    }
    /**
     * @return null|int
     */
    public function getTemplateId()
    {
        return $this->getDataByKey('template_id');
    }
    /**
     * @return null|string
     */
    public function getTemplateSenderEmail()
    {
        return $this->getDataByKey('template_sender_email');
    }
    /**
     * @return null|string
     */
    public function getTemplateSenderName()
    {
        return $this->getDataByKey('template_sender_name');
    }
    /**
     * @return null|string
     */
    public function getTemplateSubject()
    {
        return $this->getDataByKey('template_subject');
    }
    /**
     * @return null|int
     */
    public function getTemplateType()
    {
        return $this->getDataByKey('template_type');
    }
    /**
     * @return null|bool
     */
    public function getUseAbsoluteLinks()
    {
        return $this->getDataByKey('use_absolute_links');
    }
}
