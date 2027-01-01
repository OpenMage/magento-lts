<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_Core
 */
/**
 * @package    Mage_Core
 *
 * @method $this  setContentType(string $value)
 */
class Mage_Core_Block_Text_Tag_Meta extends Mage_Core_Block_Text
{
    /**
     * @return string
     */
    #[Override]
    protected function _toHtml()
    {
        if (!$this->getContentType()) {
            $this->setContentType('text/html; charset=utf-8');
        }

        $this->addText('<meta http-equiv="Content-Type" content="' . $this->getContentType() . '"/>' . "\n");
        $this->addText('<title>' . $this->getTitle() . '</title>' . "\n");
        $this->addText('<meta name="title" content="' . $this->getTitle() . '"/>' . "\n");
        $this->addText('<meta name="description" content="' . $this->getDescription() . '"/>' . "\n");
        $this->addText('<meta name="keywords" content="' . $this->getKeywords() . '"/>' . "\n");
        $this->addText('<meta name="robots" content="' . $this->getRobots() . '"/>' . "\n");

        return parent::_toHtml();
    }
    /**
     * @return string|null
     */
    public function getContentType()
    {
        return $this->getDataByKey('content_type');
    }
    /**
     * @return string|null
     */
    public function getDescription()
    {
        return $this->getDataByKey('description');
    }
    /**
     * @return string|null
     */
    public function getKeywords()
    {
        return $this->getDataByKey('keywords');
    }
    /**
     * @return string|null
     */
    public function getRobots()
    {
        return $this->getDataByKey('robots');
    }
    /**
     * @return string|null
     */
    public function getTitle()
    {
        return $this->getDataByKey('title');
    }
}
