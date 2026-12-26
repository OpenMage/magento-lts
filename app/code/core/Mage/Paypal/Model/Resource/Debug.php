<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Paypal
 */

use Carbon\Carbon;

class Mage_Paypal_Model_Resource_Debug extends Mage_Core_Model_Resource_Db_Abstract
{
    protected function _construct()
    {
        $this->_init('paypal/debug', 'entity_id');
    }

    /**
     * Delete debug records created more than $days days ago.
     */
    public function deleteOlderThan(int $days): int
    {
        $cutoff = gmdate(Varien_Date::DATETIME_PHP_FORMAT, Carbon::now()->subDays(max(1, $days))->getTimestamp());

        return $this->_getWriteAdapter()->delete($this->getMainTable(), ['created_at < ?' => $cutoff]);
    }
}
