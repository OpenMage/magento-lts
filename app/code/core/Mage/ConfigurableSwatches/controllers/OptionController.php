<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_ConfigurableSwatches
 */

class Mage_ConfigurableSwatches_OptionController extends Mage_Core_Controller_Front_Action
{
    public function imageAction(): void
    {
        $id = $this->getRequest()->getParam('id');
        $version = $this->getRequest()->getParam('version');
        if (is_scalar($id) && ctype_digit((string) $id)
            && is_string($version) && preg_match('/^[0-9a-f]{32}$/D', $version) === 1
        ) {
            $image = Mage::getResourceModel('configurableswatches/option_visual')->getImage((int) $id, $version);
            if ($image !== false && in_array($image['image_type'], ['image/png', 'image/jpeg', 'image/svg+xml'], true)) {
                $this->getResponse()
                    ->setHeader('Content-Type', $image['image_type'], true)
                    ->setHeader('X-Content-Type-Options', 'nosniff', true)
                    ->setHeader('Content-Security-Policy', "sandbox; default-src 'none'", true)
                    ->setHeader('Cache-Control', 'private, max-age=31536000, immutable', true)
                    ->setBody($image['image']);
                return;
            }
        }
        $this->getResponse()->setHttpResponseCode(404)->setHeader('Cache-Control', 'no-store', true);
    }
}
