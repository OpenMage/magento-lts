<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Install
 */

/**
 * Installation ending block
 *
 * @package    Mage_Install
 */
class Mage_Install_Block_End extends Mage_Install_Block_Abstract
{
    public function __construct()
    {
        parent::__construct();
        $this->setTemplate('install/end.phtml');
    }

    /**
     * Encryption key to show at the end of the installation
     *
     * Only a key set on the block is returned: the installation wizard sets it when it shows its final
     * step (Mage_Install_WizardController::endAction()). The block does not read the key from the
     * configuration itself, so a block created anywhere else, for example from content, has no key.
     *
     * @return string
     */
    public function getEncryptionKey()
    {
        $key = $this->getDataByKey('encryption_key');

        return is_string($key) ? $key : '';
    }
}
