<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Eav
 */
/**
 * Eav attribute set model
 *
 * @package    Mage_Eav
 *
 * @method Mage_Eav_Model_Resource_Entity_Attribute_Set            _getResource()
 * @method Mage_Eav_Model_Resource_Entity_Attribute_Set_Collection getCollection()
 * @method Mage_Eav_Model_Resource_Entity_Attribute_Set            getResource()
 * @method Mage_Eav_Model_Resource_Entity_Attribute_Set_Collection getResourceCollection()
 * @method $this                                                   setAttributeSetName(string $value)
 * @method $this                                                   setEntityTypeId(int $value)
 * @method $this                                                   setGroups(Mage_Eav_Model_Entity_Attribute_Group[] $value)
 * @method $this                                                   setRemoveAttributes(Mage_Eav_Model_Entity_Attribute[] $value)
 * @method $this                                                   setRemoveGroups(Mage_Eav_Model_Entity_Attribute_Group[] $value)
 * @method $this                                                   setSortOrder(int $value)
 */
class Mage_Eav_Model_Entity_Attribute_Set extends Mage_Core_Model_Abstract
{
    /**
     * Prefix of model events names
     * @var string
     */
    protected $_eventPrefix = 'eav_entity_attribute_set';

    /**
     * @inheritDoc
     */
    protected function _construct()
    {
        $this->_init('eav/entity_attribute_set');
    }

    /**
     * Init attribute set from skeleton (another attribute set)
     *
     * @param  int   $skeletonId
     * @return $this
     */
    public function initFromSkeleton($skeletonId)
    {
        $groups = Mage::getModel('eav/entity_attribute_group')
            ->getResourceCollection()
            ->setAttributeSetFilter($skeletonId)
            ->load();

        $newGroups = [];
        /** @var Mage_Eav_Model_Entity_Attribute_Group $group */
        foreach ($groups as $group) {
            $newGroup = clone $group;
            $newGroup->setId(null)
                ->setAttributeSetId($this->getId())
                ->setDefaultId($group->getDefaultId());

            $groupAttributesCollection = Mage::getModel('eav/entity_attribute')
                ->getResourceCollection()
                ->setAttributeGroupFilter($group->getId())
                ->load();

            $newAttributes = [];
            /** @var Mage_Eav_Model_Entity_Attribute $attribute */
            foreach ($groupAttributesCollection as $attribute) {
                $newAttribute = Mage::getModel('eav/entity_attribute')
                    ->setId($attribute->getId())
                    //->setAttributeGroupId($newGroup->getId())
                    ->setAttributeSetId($this->getId())
                    ->setEntityTypeId($this->getEntityTypeId())
                    ->setSortOrder($attribute->getSortOrder());
                $newAttributes[] = $newAttribute;
            }

            $newGroup->setAttributes($newAttributes);
            $newGroups[] = $newGroup;
        }

        $this->setGroups($newGroups);

        return $this;
    }

    /**
     * Collect data for save
     *
     * @param  array $data
     * @return $this
     */
    public function organizeData($data)
    {
        $modelGroupArray = [];
        $modelAttributeArray = [];
        $attributeIds = [];
        if ($data['attributes']) {
            $ids = [];
            foreach ($data['attributes'] as $attribute) {
                $ids[] = $attribute[0];
            }

            $attributeIds = Mage::getResourceSingleton('eav/entity_attribute')
                ->getValidAttributeIds($ids);
        }

        if ($data['groups']) {
            foreach ($data['groups'] as $group) {
                $modelGroup = Mage::getModel('eav/entity_attribute_group');
                $modelGroup->setId(is_numeric($group[0]) && $group[0] > 0 ? $group[0] : null)
                    ->setAttributeGroupName($group[1])
                    ->setAttributeSetId($this->getId())
                    ->setSortOrder($group[2]);

                if ($data['attributes']) {
                    foreach ($data['attributes'] as $attribute) {
                        if ($attribute[1] == $group[0] && in_array($attribute[0], $attributeIds)) {
                            $modelAttribute = Mage::getModel('eav/entity_attribute');
                            $modelAttribute->setId($attribute[0])
                                ->setAttributeGroupId($attribute[1])
                                ->setAttributeSetId($this->getId())
                                ->setEntityTypeId($this->getEntityTypeId())
                                ->setSortOrder($attribute[2]);
                            $modelAttributeArray[] = $modelAttribute;
                        }
                    }

                    $modelGroup->setAttributes($modelAttributeArray);
                    $modelAttributeArray = [];
                }

                $modelGroupArray[] = $modelGroup;
            }

            $this->setGroups($modelGroupArray);
        }

        if ($data['not_attributes']) {
            foreach ($data['not_attributes'] as $attributeId) {
                $modelAttribute = Mage::getModel('eav/entity_attribute');

                $modelAttribute->setEntityAttributeId($attributeId);
                $modelAttributeArray[] = $modelAttribute;
            }

            $this->setRemoveAttributes($modelAttributeArray);
        }

        if ($data['removeGroups']) {
            $modelGroupArray = [];
            foreach ($data['removeGroups'] as $groupId) {
                $modelGroup = Mage::getModel('eav/entity_attribute_group');
                $modelGroup->setId($groupId);

                $modelGroupArray[] = $modelGroup;
            }

            $this->setRemoveGroups($modelGroupArray);
        }

        $this->setAttributeSetName($data['attribute_set_name'])
            ->setEntityTypeId($this->getEntityTypeId());

        return $this;
    }

    /**
     * Validate attribute set name
     *
     * @return bool
     * @throws Mage_Core_Exception
     */
    public function validate()
    {
        $this->_prepareAttributeSetName();
        if (!$this->_getResource()->validate($this, $this->getAttributeSetName())) {
            throw Mage::exception(
                'Mage_Eav',
                Mage::helper('eav')->__('Attribute set with the "%s" name already exists.', $this->getAttributeSetName()),
            );
        }

        return true;
    }

    /**
     * @inheritDoc
     * @throws Mage_Core_Exception
     */
    #[Override]
    protected function _beforeSave()
    {
        $this->_prepareAttributeSetName();
        return parent::_beforeSave();
    }

    /**
     * Remove tags from a new or changed set name, as the admin set editor does
     *
     * Set names are printed in admin pages. This covers every writer (admin form, SOAP/XML-RPC API, extension
     * code). Names that are already stored and not changed are kept.
     *
     * @throws Mage_Core_Exception when the name is not a string or is empty without its tags
     */
    protected function _prepareAttributeSetName(): void
    {
        if (!$this->isObjectNew() && !$this->dataHasChangedFor('attribute_set_name')) {
            return;
        }

        $name = $this->getAttributeSetName();
        if ($name !== null && !is_scalar($name)) {
            throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('The attribute set name is not valid.'));
        }

        $name = trim(Mage::helper('eav')->stripTags((string) $name));
        if ($name === '') {
            throw Mage::exception('Mage_Eav', Mage::helper('eav')->__('The attribute set name cannot be empty.'));
        }

        $this->setAttributeSetName($name);
    }

    /**
     * Add set info to attributes
     *
     * @param  Mage_Eav_Model_Entity_Type|string $entityType
     * @param  int                               $setId
     * @return $this
     */
    public function addSetInfo($entityType, array $attributes, $setId = null)
    {
        $attributeIds   = [];
        $config         = Mage::getSingleton('eav/config');
        $entityType     = $config->getEntityType($entityType);
        foreach ($attributes as $attribute) {
            $attribute = $config->getAttribute($entityType, $attribute);
            if ($setId && is_array($attribute->getAttributeSetInfo($setId))) {
                continue;
            }

            if (!$attribute->getAttributeId()) {
                continue;
            }

            $attributeIds[] = $attribute->getAttributeId();
        }

        if ($attributeIds !== []) {
            $setInfo = $this->_getResource()
                ->getSetInfo($attributeIds, $setId);

            foreach ($attributes as $attribute) {
                $attribute = $config->getAttribute($entityType, $attribute);
                if (!$attribute->getAttributeId()) {
                    continue;
                }

                if (!in_array($attribute->getAttributeId(), $attributeIds)) {
                    continue;
                }

                if (is_numeric($setId)) {
                    $attributeSetInfo = $attribute->getAttributeSetInfo();
                    if (!is_array($attributeSetInfo)) {
                        $attributeSetInfo = [];
                    }

                    if (isset($setInfo[$attribute->getAttributeId()][$setId])) {
                        $attributeSetInfo[$setId] = $setInfo[$attribute->getAttributeId()][$setId];
                    }

                    $attribute->setAttributeSetInfo($attributeSetInfo);
                } elseif (isset($setInfo[$attribute->getAttributeId()])) {
                    $attribute->setAttributeSetInfo($setInfo[$attribute->getAttributeId()]);
                } else {
                    $attribute->setAttributeSetInfo([]);
                }
            }
        }

        return $this;
    }

    /**
     * Return default Group Id for current or defined Attribute Set
     *
     * @param  int         $setId
     * @return null|string
     */
    public function getDefaultGroupId($setId = null)
    {
        $setId ??= $this->getId();

        if ($setId) {
            return $this->_getResource()->getDefaultGroupId($setId);
        }

        return null;
    }
    /**
     * @return null|int
     */
    public function getAttributeSetId()
    {
        return $this->getDataByKey('attribute_set_id');
    }
    /**
     * @return null|string
     */
    public function getAttributeSetName()
    {
        return $this->getDataByKey('attribute_set_name');
    }
    /**
     * @return null|int
     */
    public function getEntityTypeId()
    {
        return $this->getDataByKey('entity_type_id');
    }
    /**
     * @return null|Mage_Eav_Model_Entity_Attribute_Group[]
     */
    public function getGroups()
    {
        return $this->getDataByKey('groups');
    }
    /**
     * @return null|Mage_Eav_Model_Entity_Attribute[]
     */
    public function getRemoveAttributes()
    {
        return $this->getDataByKey('remove_attributes');
    }
    /**
     * @return null|Mage_Eav_Model_Entity_Attribute_Group[]
     */
    public function getRemoveGroups()
    {
        return $this->getDataByKey('remove_groups');
    }
    /**
     * @return null|int
     */
    public function getSortOrder()
    {
        return $this->getDataByKey('sort_order');
    }
}
