<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Bundle\Model\Product;

/**
 * Records of the bundle option and selection stubs, for TypeSaveOwnershipTest
 */
final class TypeSaveStubs
{
    /** @var list<array{data: array<string, mixed>, deleted: bool}> */
    public static array $options = [];

    /** @var list<array{data: array<string, mixed>, deleted: bool}> */
    public static array $selections = [];

    /** @var array<int, int> bundle product id by option id */
    public static array $optionOwners = [];

    /** @var array<int, int> bundle product id by selection id */
    public static array $selectionOwners = [];

    /**
     * @param  array<mixed>    $ids
     * @param  array<int, int> $owners
     * @return array<int, int>
     */
    public static function lookup(array $ids, array $owners): array
    {
        $result = [];
        foreach ($ids as $id) {
            if (is_scalar($id) && isset($owners[(int) $id])) {
                $result[(int) $id] = $owners[(int) $id];
            }
        }

        return $result;
    }

    public static function reset(): void
    {
        self::$options = [];
        self::$selections = [];
        self::$optionOwners = [];
        self::$selectionOwners = [];
    }
}
