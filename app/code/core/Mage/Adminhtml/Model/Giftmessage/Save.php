<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Adminhtml
 */
/**
 * Adminhtml giftmessage save model
 *
 * @package    Mage_Adminhtml
 */
class Mage_Adminhtml_Model_Giftmessage_Save extends Varien_Object
{
    /**
     * Gift message fields a caller may set
     *
     * Any other field, such as gift_message_id, would change which message is saved.
     */
    protected const GIFTMESSAGE_FIELDS = ['type', 'sender', 'recipient', 'message'];

    /**
     * Message types of the session quote: the quote itself and its items
     */
    protected const QUOTE_TYPES = ['main', 'item'];

    /**
     * Message types of an order: the order itself and its items
     */
    protected const ORDER_TYPES = ['order', 'order_item'];

    protected $_saved = false;

    /**
     * Save all seted giftmessages
     *
     * Saves the messages of the session quote and its items only.
     *
     * @return $this
     * @throws Mage_Core_Exception when a message is not of the session quote or one of its items
     * @throws Throwable
     */
    public function saveAllInQuote()
    {
        return $this->_saveAll(static::QUOTE_TYPES);
    }

    /**
     * @return bool
     */
    public function getSaved()
    {
        return $this->_saved;
    }

    /**
     * Save the messages of an order and its items
     *
     * The order and its items are loaded by the posted ids, so the caller must make sure
     * that every message belongs to the order it acts on.
     *
     * @return $this
     * @throws Mage_Core_Exception when a message is not of an order or an order item
     * @throws Throwable
     */
    public function saveAllInOrder()
    {
        return $this->_saveAll(static::ORDER_TYPES);
    }

    /**
     * Save the posted messages if all of them are of the given types
     *
     * @param  list<string>        $types
     * @return $this
     * @throws Mage_Core_Exception when a message is of another type
     * @throws Throwable
     */
    protected function _saveAll(array $types)
    {
        $giftmessages = $this->getGiftmessages();

        if (!is_array($giftmessages)) {
            return $this;
        }

        foreach ($giftmessages as $giftmessage) {
            if (!is_array($giftmessage) || !in_array($giftmessage['type'] ?? null, $types, true)) {
                Mage::throwException(Mage::helper('giftmessage')->__('An error occurred while saving the gift message.'));
            }
        }

        foreach ($giftmessages as $entityId => $giftmessage) {
            $this->_saveOne($entityId, $giftmessage);
        }

        return $this;
    }

    /**
     * Save a single gift message
     *
     * @param  int       $entityId
     * @param  array     $giftmessage
     * @return $this
     * @throws Throwable
     */
    protected function _saveOne($entityId, $giftmessage)
    {
        $giftmessageModel = $this->_getGiftmessageModel();
        $entityType = $this->_getMappedType($giftmessage['type']);

        $entityModel = match ($entityType) {
            'quote' => $this->_getQuote(),
            'quote_item' => $this->_getQuote()->getItemById($entityId),
            default => $giftmessageModel->getEntityModelByType($entityType)
                ->load($entityId),
        };

        if (!$entityModel) {
            return $this;
        }

        if ($entityModel->getGiftMessageId()) {
            $giftmessageModel->load($entityModel->getGiftMessageId());
        }

        $giftmessageModel->addData(array_intersect_key($giftmessage, array_flip(static::GIFTMESSAGE_FIELDS)));

        if ($giftmessageModel->isMessageEmpty() && $giftmessageModel->getId()) {
            // remove empty giftmessage
            $this->_deleteOne($entityModel, $giftmessageModel);
            $this->_saved = false;
        } elseif (!$giftmessageModel->isMessageEmpty()) {
            $giftmessageModel->save();
            $entityModel->setGiftMessageId($giftmessageModel->getId());
            if ($entityType != 'quote') {
                $entityModel->save();
            }

            $this->_saved = true;
        }

        return $this;
    }

    /**
     * Delete a single gift message from entity
     *
     * @param  Varien_Object                       $entityModel
     * @param  null|Mage_GiftMessage_Model_Message $giftmessageModel
     * @return $this
     * @throws Throwable
     */
    protected function _deleteOne($entityModel, $giftmessageModel = null)
    {
        $giftmessageModel ??= Mage::getModel('giftmessage/message')
            ->load($entityModel->getGiftMessageId());

        $giftmessageModel->delete();
        $entityModel->setGiftMessageId(0)
            ->save();
        return $this;
    }

    /**
     * Set allowed quote items for gift messages
     *
     * @param  array $items
     * @return $this
     */
    public function setAllowQuoteItems($items)
    {
        $this->_getSession()->setAllowQuoteItemsGiftMessage($items);
        return $this;
    }

    /**
     * Add allowed quote item for gift messages
     *
     * @param  int   $item
     * @return $this
     */
    public function addAllowQuoteItem($item)
    {
        $items = $this->getAllowQuoteItems();
        if (!in_array($item, $items)) {
            $items[] = $item;
        }

        $this->setAllowQuoteItems($items);

        return $this;
    }

    /**
     * Retrieve allowed quote items for gift messages
     *
     * @return array
     */
    public function getAllowQuoteItems()
    {
        if (!is_array($this->_getSession()->getAllowQuoteItemsGiftMessage())) {
            $this->setAllowQuoteItems([]);
        }

        return $this->_getSession()->getAllowQuoteItemsGiftMessage();
    }

    /**
     * Retrieve allowed quote items products for gift messages
     *
     * @return array
     */
    public function getAllowQuoteItemsProducts()
    {
        $result = [];
        foreach ($this->getAllowQuoteItems() as $itemId) {
            $item = $this->_getQuote()->getItemById($itemId);
            if (!$item) {
                continue;
            }

            $result[] = $item->getProduct()->getId();
        }

        return $result;
    }

    /**
     * Checks allowed quote item for gift messages
     *
     * @param  Varien_Object $item
     * @return bool
     */
    public function getIsAllowedQuoteItem($item)
    {
        if (!in_array($item->getId(), $this->getAllowQuoteItems())) {
            if ($item->getGiftMessageId() && $this->isGiftMessagesAvailable($item)) {
                $this->addAllowQuoteItem($item->getId());
                return true;
            }

            return false;
        }

        return true;
    }

    /**
     * Retrieve is gift message available for item (product)
     *
     * @param  Varien_Object $item
     * @return bool
     */
    public function isGiftMessagesAvailable($item)
    {
        return Mage::helper('giftmessage/message')->getIsMessagesAvailable(
            'item',
            $item,
            $item->getStore(),
        );
    }

    /**
     * Imports quote items for gift messages from products data
     *
     * @param  array $products
     * @return $this
     */
    public function importAllowQuoteItemsFromProducts($products)
    {
        $allowedItems = $this->getAllowQuoteItems();
        $deleteAllowedItems = [];
        foreach ($products as $productId => $data) {
            $product = Mage::getModel('catalog/product')
                ->setStore($this->_getSession()->getStore())
                // phpcs:ignore Ecg.Performance.Loop.ModelLSD
                ->load($productId);
            $item = $this->_getQuote()->getItemByProduct($product);

            if (!$item) {
                continue;
            }

            if (in_array($item->getId(), $allowedItems)
                && !isset($data['giftmessage'])
            ) {
                $deleteAllowedItems[] = $item->getId();
            } elseif (!in_array($item->getId(), $allowedItems)
                      && isset($data['giftmessage'])
            ) {
                $allowedItems[] = $item->getId();
            }
        }

        $allowedItems = array_diff($allowedItems, $deleteAllowedItems);

        $this->setAllowQuoteItems($allowedItems);
        return $this;
    }

    public function importAllowQuoteItemsFromItems($items)
    {
        $allowedItems = $this->getAllowQuoteItems();
        $deleteAllowedItems = [];
        foreach ($items as $itemId => $data) {
            $item = $this->_getQuote()->getItemById($itemId);

            if (!$item) {
                // Clean not exists items
                $deleteAllowedItems[] = $itemId;
                continue;
            }

            if (in_array($item->getId(), $allowedItems)
                && !isset($data['giftmessage'])
            ) {
                $deleteAllowedItems[] = $item->getId();
            } elseif (!in_array($item->getId(), $allowedItems)
                      && isset($data['giftmessage'])
            ) {
                $allowedItems[] = $item->getId();
            }
        }

        $allowedItems = array_diff($allowedItems, $deleteAllowedItems);
        $this->setAllowQuoteItems($allowedItems);
        return $this;
    }

    /**
     * Retrieve mapped type for entity
     *
     * @param  string $type
     * @return string
     */
    protected function _getMappedType($type)
    {
        $map = [
            'main'          =>  'quote',
            'item'          =>  'quote_item',
            'order'         =>  'order',
            'order_item'    =>  'order_item',
        ];

        return $map[$type] ?? null;
    }

    /**
     * New gift message model
     *
     * @return Mage_GiftMessage_Model_Message
     */
    protected function _getGiftmessageModel()
    {
        return Mage::getModel('giftmessage/message');
    }

    /**
     * Retrieve session object
     *
     * @return Mage_Adminhtml_Model_Session_Quote
     */
    protected function _getSession()
    {
        return Mage::getSingleton('adminhtml/session_quote');
    }

    /**
     * Retrieve quote object
     *
     * @return Mage_Sales_Model_Quote
     */
    protected function _getQuote()
    {
        return $this->_getSession()->getQuote();
    }
    /**
     * @return null|array
     */
    public function getGiftmessages()
    {
        return $this->getDataByKey('giftmessages');
    }
}
