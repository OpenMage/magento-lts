<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Varien_Event
 */
/**
 * Event regex observer object
 *
 * @package    Varien_Event
 */
class Varien_Event_Observer_Regex extends Varien_Event_Observer
{
    /**
     * Checks the observer's event_regex against event's name
     *
     * @return bool
     */
    #[Override]
    public function isValidFor(Varien_Event $event)
    {
        return preg_match($this->getEventRegex(), $event->getName());
    }
    /**
     * @return string|null
     */
    public function getEventRegex()
    {
        return $this->getDataByKey('event_regex');
    }
}
