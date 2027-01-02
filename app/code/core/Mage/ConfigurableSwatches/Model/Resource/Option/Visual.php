<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_ConfigurableSwatches
 */

class Mage_ConfigurableSwatches_Model_Resource_Option_Visual extends Mage_Core_Model_Resource_Db_Abstract
{
    #[Override]
    protected function _construct()
    {
        $this->_init('configurableswatches/option_visual', 'visual_id');
    }

    /**
     * @return array<int|string, array{visual_id: string, color: ?string, image_version: ?string, swatch_type: ?string}>
     */
    public function getMetadata(int $attributeId): array
    {
        $adapter = $this->_getReadAdapter();
        return $adapter->fetchAssoc(
            $adapter->select()
                ->from($this->getMainTable(), ['option_value', 'visual_id', 'color', 'image_version', 'swatch_type'])
                ->where('attribute_id = ?', $attributeId),
        );
    }

    /**
     * @return array<int, string>
     */
    public function getLegacyColors(int $attributeId): array
    {
        $adapter = $this->_getReadAdapter();
        return $adapter->fetchPairs(
            $adapter->select()
                ->from(['o' => $this->getTable('eav/attribute_option')], ['option_id'])
                ->join(['s' => $this->getTable('eav/attribute_option_swatch')], 's.option_id = o.option_id', ['value'])
                ->where('o.attribute_id = ?', $attributeId),
        );
    }

    /**
     * @param array<string, null|string> $visual
     */
    public function saveVisual(int $attributeId, string $value, ?int $optionId, array $visual): void
    {
        $this->_getWriteAdapter()->insertOnDuplicate(
            $this->getMainTable(),
            ['attribute_id' => $attributeId, 'option_value' => $value, 'option_id' => $optionId] + $visual,
            array_keys($visual),
        );
    }

    /**
     * @return array{image: string, image_type: string}|false
     */
    public function getImage(int $visualId, string $version): array|false
    {
        $adapter = $this->_getReadAdapter();
        return $adapter->fetchRow(
            $adapter->select()
                ->from($this->getMainTable(), ['image', 'image_type'])
                ->where('visual_id = ?', $visualId)
                ->where('image_version = ?', $version),
        );
    }
}
