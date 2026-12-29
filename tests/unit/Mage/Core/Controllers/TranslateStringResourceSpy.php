<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Controllers;

/**
 * Stands in for core/translate_string in AjaxControllerTest: records the translations written, without a database
 */
final class TranslateStringResourceSpy
{
    /** @var list<array{string, string, null|int|string}> */
    public static array $saved = [];

    /** @var list<array{string, null|string, null|bool|int}> */
    public static array $deleted = [];

    /**
     * @param  string          $string
     * @param  string          $translate
     * @param  null|string     $locale
     * @param  null|int|string $storeId
     * @return $this
     */
    public function saveTranslate($string, $translate, $locale = null, $storeId = null)
    {
        self::$saved[] = [$string, $translate, $storeId];
        return $this;
    }

    /**
     * @param  string        $string
     * @param  null|string   $locale
     * @param  null|bool|int $storeId
     * @return $this
     */
    public function deleteTranslate($string, $locale = null, $storeId = null)
    {
        self::$deleted[] = [$string, $locale, $storeId];
        return $this;
    }
}
