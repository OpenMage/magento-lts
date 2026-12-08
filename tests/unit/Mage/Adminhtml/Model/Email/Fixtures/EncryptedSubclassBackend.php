<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Model\Email\Fixtures;

use Mage_Adminhtml_Model_System_Config_Backend_Encrypted;

/**
 * An extension's backend model that extends the encrypted one: its values are encrypted all the same
 */
final class EncryptedSubclassBackend extends Mage_Adminhtml_Model_System_Config_Backend_Encrypted {}
