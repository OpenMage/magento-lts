<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model;

use Generator;

trait UrlTrait
{
    public static function provideIsOwnOriginUrl(): Generator
    {
        yield 'store page' => [true, 'https://shop.example/catalog/product/view/id/1'];
        yield 'other store domain' => [true, 'https://other-shop.example/'];
        yield 'foreign page' => [false, 'https://attacker.example/'];
        yield 'subdomain of a store domain' => [false, 'https://shop.example.attacker.example/'];
        yield 'no Referer' => [false, null];
        yield 'empty Referer' => [false, ''];
        yield 'Referer without a host' => [false, '/catalog/product/view/id/1'];
        yield 'malformed Referer' => [false, 'https:///'];
    }
}
