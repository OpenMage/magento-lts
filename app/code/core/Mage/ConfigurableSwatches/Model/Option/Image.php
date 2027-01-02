<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_ConfigurableSwatches
 */

class Mage_ConfigurableSwatches_Model_Option_Image
{
    private const MAX_BYTES = 524288;
    public const MAX_SIDE = 2048;

    /**
     * Only PHP's multipart upload supplies the temporary filename.
     *
     * @return array{image: string, image_type: string, image_version: string}
     * @SuppressWarnings("PHPMD.Superglobals")
     */
    public function readUpload(int|string $key): array
    {
        $uploads = $_FILES['visual_image'] ?? [];
        $filename = $uploads['tmp_name'][$key] ?? null;
        $name = $uploads['name'][$key] ?? null;
        $size = $uploads['size'][$key] ?? null;
        if (($uploads['error'][$key] ?? null) !== UPLOAD_ERR_OK || !is_string($filename)
            || !is_string($name) || !is_int($size) || $size < 1 || $size > self::MAX_BYTES
            || !is_uploaded_file($filename)
        ) {
            $this->invalidImage();
        }

        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $uploader = Mage::getModel('core/file_uploader', ['tmp_name' => $filename, 'name' => $name]);
        $uploader->setAllowedExtensions(['png', 'jpg', 'jpeg', 'svg']);
        if (!$uploader->checkAllowedExtension($extension)) {
            $this->invalidImage();
        }

        $contents = file_get_contents($filename);
        if ($contents === false || $contents === '' || strlen($contents) > self::MAX_BYTES) {
            $this->invalidImage();
        }
        if ($extension === 'svg') {
            $image = Mage::getModel('configurableswatches/option_svg')->sanitize($contents);
            $mime = 'image/svg+xml';
        } else {
            $type = $extension === 'png' ? IMAGETYPE_PNG : IMAGETYPE_JPEG;
            $image = $this->encodeRaster($contents, $type);
            $mime = image_type_to_mime_type($type);
        }

        if ($image === '' || strlen($image) > 2 * self::MAX_BYTES) {
            $this->invalidImage();
        }

        return ['image' => $image, 'image_type' => $mime, 'image_version' => bin2hex(random_bytes(16))];
    }

    /**
     * Bound pixel count before decoding and always re-encode, even if media reprocessing is disabled.
     * GD warns on malformed input, which is rejected here.
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    private function encodeRaster(string $contents, int $type): string
    {
        $info = @getimagesizefromstring($contents);
        if ($info === false || $info[2] !== $type || min($info[0], $info[1]) < 1
            || max($info[0], $info[1]) > self::MAX_SIDE
        ) {
            $this->invalidImage();
        }

        $decoded = @imagecreatefromstring($contents);
        if ($decoded === false) {
            $this->invalidImage();
        }

        ob_start();
        try {
            if ($type === IMAGETYPE_PNG) {
                imagesavealpha($decoded, true);
                $success = imagepng($decoded);
            } else {
                $success = imagejpeg($decoded, null, 90);
            }
            $image = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if (!$success || $image === false) {
            $this->invalidImage();
        }
        return $image;
    }

    private function invalidImage(): never
    {
        Mage::throwException(
            Mage::helper('configurableswatches')->__('Choose a valid PNG, JPEG or static SVG of up to 512 KB and 2048 x 2048 px.'),
        );
    }
}
