<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */
/**
 * Convert profiles run block
 *
 * @package    Mage_Adminhtml
 *
 * @method $this setBatchConfig(array $value)
 * @method $this setBatchItemsCount(int $value)
 * @method $this setBatchModelHasAdapter(bool $value)
 * @method $this setImportData(array $value)
 * @method $this setShowFinished(bool $value)
 */
class Mage_Adminhtml_Block_System_Convert_Profile_Run extends Mage_Adminhtml_Block_Abstract
{
    /**
     * Flag for batch model
     * @var bool
     */
    protected $_batchModelPrepared = false;

    /**
     * Batch model instance
     * @var Mage_Dataflow_Model_Batch
     */
    protected $_batchModel = null;

    /**
     * Preparing batch model (initialization)
     * @return $this
     */
    protected function _prepareBatchModel()
    {
        if ($this->_batchModelPrepared) {
            return $this;
        }

        $this->setShowFinished(true);
        $batchModel = Mage::getSingleton('dataflow/batch');
        $this->_batchModel = $batchModel;
        if ($batchModel->getId()) {
            if ($batchModel->getAdapter()) {
                $this->setBatchModelHasAdapter(true);
                $numberOfRecords = $this->getProfile()->getData('gui_data/import/number_of_records');
                if (!$numberOfRecords) {
                    $batchParams = $batchModel->getParams();
                    $numberOfRecords = $batchParams['number_of_records'] ?? 1;
                }

                $this->setNumberOfRecords($numberOfRecords);
                $this->setShowFinished(false);
                $batchImportModel = $batchModel->getBatchImportModel();
                $importIds = $batchImportModel->getIdCollection();
                $this->setBatchItemsCount(count($importIds));
                $this->setBatchConfig(
                    [
                        'styles' => [
                            'error' => [
                                'icon' => Mage::getDesign()->getSkinUrl('images/error_msg_icon.gif'),
                                'bg'   => '#FDD',
                            ],
                            'message' => [
                                'icon' => Mage::getDesign()->getSkinUrl('images/fam_bullet_success.gif'),
                                'bg'   => '#DDF',
                            ],
                            'loader'  => Mage::getDesign()->getSkinUrl('images/ajax-loader.gif'),
                        ],
                        'template' => '<li style="#{style}" id="#{id}">'
                                    . '<img id="#{id}_img" src="#{image}" class="v-middle" style="margin-right:5px"/>'
                                    . '<span id="#{id}_status" class="text">#{text}</span>'
                                    . '</li>',
                        'text'     => $this->__('Processed <strong>%s%% %s/%d</strong> records', '#{percent}', '#{updated}', $this->getBatchItemsCount()),
                        'successText'  => $this->__('Imported <strong>%s</strong> records', '#{updated}'),
                    ],
                );
                $jsonIds = array_chunk($importIds, $numberOfRecords);
                $importData = [];
                foreach ($jsonIds as $ids) {
                    $importData[] = [
                        'batch_id'   => $batchModel->getId(),
                        'rows[]'     => $ids,
                    ];
                }

                $this->setImportData($importData);
            } else {
                $this->setBatchModelHasAdapter(false);
                $batchModel->delete();
            }
        }

        $this->_batchModelPrepared = true;
        return $this;
    }

    /**
     * Return a batch model instance
     * @return Mage_Dataflow_Model_Batch
     */
    protected function _getBatchModel()
    {
        return $this->_batchModel;
    }

    /**
     * Return a batch model config JSON
     * @return string
     */
    public function getBatchConfigJson()
    {
        return Mage::helper('core')->jsonEncode(
            $this->getBatchConfig(),
        );
    }

    /**
     * Encoding to JSON
     * @param  string $source
     * @return string JSON
     */
    public function jsonEncode($source)
    {
        return Mage::helper('core')->jsonEncode($source);
    }

    /**
     * Get a profile
     * @return object
     */
    public function getProfile()
    {
        return Mage::registry('current_convert_profile');
    }

    /**
     * Generating form key
     * @return string
     */
    #[Override]
    public function getFormKey()
    {
        return Mage::getSingleton('core/session')->getFormKey();
    }

    /**
     * Return batch model and initialize it if need
     * @return Mage_Dataflow_Model_Batch
     */
    public function getBatchModel()
    {
        return $this->_prepareBatchModel()
            ->_getBatchModel();
    }

    /**
     * Generating exceptions data
     * @return array
     */
    public function getExceptions()
    {
        if (!is_null(parent::getExceptions())) {
            return parent::getExceptions();
        }

        $exceptions = [];
        $this->getProfile()->run();
        foreach ($this->getProfile()->getExceptions() as $exception) {
            switch ($exception->getLevel()) {
                case Varien_Convert_Exception::FATAL:
                    $img = 'error_msg_icon.gif';
                    $liStyle = 'background-color:#FBB; ';
                    break;
                case Varien_Convert_Exception::ERROR:
                    $img = 'error_msg_icon.gif';
                    $liStyle = 'background-color:#FDD; ';
                    break;
                case Varien_Convert_Exception::WARNING:
                    $img = 'fam_bullet_error.gif';
                    $liStyle = 'background-color:#FFD; ';
                    break;
                case Varien_Convert_Exception::NOTICE:
                default:
                    $img = 'fam_bullet_success.gif';
                    $liStyle = 'background-color:#DDF; ';
                    break;
            }

            $exceptions[] = [
                'style'     => $liStyle,
                'src'       => Mage::getDesign()->getSkinUrl('images/' . $img),
                'message'   => $exception->getMessage(),
                'position'  => $exception->getPosition(),
            ];
        }

        parent::setExceptions($exceptions);
        return $exceptions;
    }

    /**
     * Preserve Dataflow's status links while treating all other message markup as text.
     */
    public function purifyExceptionMessage(string $message): string
    {
        /** @var Mage_Core_Model_Purifier $purifier */
        $purifier = Mage::getModel('core/purifier', [
            'allowedElements' => ['a'],
            'allowedAttributes' => ['a.href', 'a.target', 'a.rel'],
            'allowedClasses' => [],
            'allowedStyleProperties' => [],
            'escapeInvalidTags' => true,
        ]);

        return $purifier->purify($message);
    }
    /**
     * @return null|array
     */
    public function getBatchConfig()
    {
        return $this->getDataByKey('batch_config');
    }
    /**
     * @return null|int
     */
    public function getBatchItemsCount()
    {
        return $this->getDataByKey('batch_items_count');
    }
    /**
     * @return null|bool
     */
    public function getBatchModelHasAdapter()
    {
        return $this->getDataByKey('batch_model_has_adapter');
    }
    /**
     * @return null|array
     */
    public function getImportData()
    {
        return $this->getDataByKey('import_data');
    }
    /**
     * @return null|bool
     */
    public function getShowFinished()
    {
        return $this->getDataByKey('show_finished');
    }
}
