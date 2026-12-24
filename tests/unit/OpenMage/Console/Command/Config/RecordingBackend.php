<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Config;

use Mage_Core_Model_Config_Data;
use Override;

/**
 * Backend model of a test field that keeps what config:set --validate gave it
 */
final class RecordingBackend extends Mage_Core_Model_Config_Data
{
    /**
     * @var null|array<string, mixed>
     */
    public static ?array $saved = null;

    #[Override]
    protected function _beforeSave()
    {
        self::$saved = [
            'path' => $this->getPath(),
            'field' => $this->getField(),
            'group_id' => $this->getGroupId(),
            'groups' => $this->getGroups(),
            'fieldset_data' => $this->getFieldsetData(),
        ];

        return parent::_beforeSave();
    }
}
