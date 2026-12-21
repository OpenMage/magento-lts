<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\Email;

use Generator;

trait TransportTrait
{
    /**
     * @return Generator<string, list{string}, void, void>
     */
    public static function provideValidReturnPath(): Generator
    {
        yield 'plain' => ['bounce@example.com'];
        yield 'dots, plus and subdomain' => ['first.last+tag@mail.example.co.uk'];
        yield 'apostrophe' => ["o'brien@example.com"];
    }

    /**
     * Values that must never reach the sendmail command line as -f
     *
     * @return Generator<string, list{mixed}, void, void>
     */
    public static function provideInvalidReturnPath(): Generator
    {
        yield from self::provideInvalidReturnPathString();
        yield 'array' => [['bounce@example.com']];
        yield 'integer' => [1];
    }

    /**
     * @return Generator<string, list{string}, void, void>
     */
    public static function provideInvalidReturnPathString(): Generator
    {
        yield 'tab-separated sendmail options' => ["x@example.com\t-oQ/tmp/\t-X/var/www/html/x.php\ty@example.com"];
        yield 'tab' => ["bounce@example.com\t-v"];
        yield 'space' => ['bounce@example.com -v'];
        yield 'newline' => ["bounce@example.com\n-v"];
        yield 'carriage return' => ["bounce@example.com\r-v"];
        yield 'vertical tab' => ["bounce@example.com\v-v"];
        yield 'form feed' => ["bounce@example.com\f-v"];
        yield 'null byte' => ["bounce@example.com\0-v"];
        yield 'trailing space' => ['bounce@example.com '];
        yield 'quoted local part' => ['"a;b"@example.com'];
        yield 'quoted local part with space' => ['"a -v"@example.com'];
        yield 'backslash' => ['a\\b@example.com'];
        yield 'not an email address' => ['-v'];
        yield 'empty string' => [''];
    }
}
