<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Sales
 */

declare(strict_types=1);

/**
 * Keeps a quote, quote address or quote payment on the database row it was last loaded from or saved to
 *
 * The bound row is the original id of the model. Loading a row, through any load method or a collection, or
 * saving the model binds it to that row, so an instance can be reused for another row. An id changed after that
 * (for example by data copied from a request) would make a save overwrite the other row or a delete remove it,
 * so both are refused.
 *
 * @package Mage_Sales
 */
trait Mage_Sales_Model_Quote_RowBindingTrait
{
    /**
     * Bind the model to the row its id points at now
     *
     * Called when a row was loaded into the model, before the load-time work that may save it, and after a save.
     */
    protected function bindToCurrentRow(): void
    {
        $this->setOrigData($this->getIdFieldName(), $this->getId());
    }

    /**
     * Refuse to save or delete the model under the id of another row than the one it is bound to
     *
     * @throws Mage_Core_Exception
     */
    protected function validateIdUnchanged(): void
    {
        $boundId = $this->getOrigData($this->getIdFieldName());
        $id = $this->getId();
        if ($boundId !== null && $boundId !== '' && $id !== null && $id !== '' && (string) $boundId !== (string) $id) {
            Mage::throwException($this->getIdChangedMessage());
        }
    }

    /**
     * Error of a save or delete under the id of another row
     */
    abstract protected function getIdChangedMessage(): string;
}
