<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Oauth2
 */

declare(strict_types=1);

/**
 * @package    Mage_Oauth2
 */
class Mage_Oauth2_Model_Resource_Client extends Mage_Core_Model_Resource_Db_Abstract
{
    #[Override]
    protected function _construct()
    {
        $this->_init('oauth2/client', 'entity_id');
    }
}
