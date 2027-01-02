<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Helper;

use Carbon\Carbon;
use Generator;

trait DataTrait
{
    public static function provideFormatTimezoneDate(): Generator
    {
        /** @phpstan-ignore method.nonObject */
        $date           = date_create()->getTimestamp();
        $dateShort      = Carbon::createFromTimestamp($date, 'UTC')->format('n/j/Y');
        $dateLong       = Carbon::createFromTimestamp($date, 'UTC')->format('F j, Y');

        yield 'null' => [
            $dateShort,
            null,
        ];
        yield 'empty date' => [
            $dateShort,
            '',
        ];
        yield 'string date' => [
            $dateShort,
            'now',
        ];
        yield 'numeric date' => [
            $dateShort,
            '0',
        ];
        yield 'invalid date' => [
            '',
            'invalid',
        ];
        yield 'invalid format' => [
            (string) $date,
            $date,
            'invalid',
        ];
        yield 'date short' => [
            $dateShort,
            $date,
        ];
        yield 'date long' => [
            $dateLong,
            $date,
            'long',
        ];
        //        yield 'date short w/ time' => [
        //            $dateShortTime,
        //            $date,
        //            'short',
        //            true,
        //        ];
    }

    public static function provideRemoveAccents(): Generator
    {
        $string = 'Ae-Ä Oe-Ö Ue-Ü ae-ä oe-ö ue-ü';

        yield 'german false' => [
            'Ae-A Oe-O Ue-U ae-a oe-o ue-u',
            $string,
            false,
        ];
        yield 'german true' => [
            'Ae-Ae Oe-Oe Ue-Ue ae-ae oe-oe ue-ue',
            $string,
            true,
        ];
    }

    public static function provideIsCountryInEUData(): Generator
    {
        yield 'DE true' => [
            true,
            'DE',
        ];
        yield 'US false' => [
            false,
            'US',
        ];
    }

    /**
     * @return Generator<string, array{0: bool, 1: string, 2: ?string, 3: string, 4?: list<string>, 5?: array<string, string>}>
     */
    public static function provideIsDevAllowed(): Generator
    {
        yield 'empty list allows any client' => [
            true,
            '',
            '198.51.100.7',
            'example.com',
        ];
        yield 'client address in the list' => [
            true,
            '198.51.100.1, 203.0.113.50',
            '203.0.113.50',
            'example.com',
        ];
        yield 'list with spaces around the commas' => [
            true,
            ' 198.51.100.1 ,203.0.113.50 , ',
            '203.0.113.50',
            'example.com',
        ];
        yield 'client address not in the list' => [
            false,
            '203.0.113.50',
            '198.51.100.7',
            'example.com',
        ];
        yield 'Host header equal to an allowed IP is not the client address' => [
            false,
            '203.0.113.50',
            '198.51.100.7',
            '203.0.113.50',
        ];
        yield 'IPv6 address written differently in the list' => [
            true,
            '2001:db8::1',
            '2001:0DB8:0000:0000:0000:0000:0000:0001',
            'example.com',
        ];
        yield 'IPv4-mapped IPv6 client address' => [
            true,
            '203.0.113.50',
            '::ffff:203.0.113.50',
            'example.com',
        ];
        yield 'IPv4-mapped IPv6 list entry' => [
            true,
            '::ffff:203.0.113.50',
            '203.0.113.50',
            'example.com',
        ];
        yield 'missing client address' => [
            false,
            '203.0.113.50',
            null,
            '203.0.113.50',
        ];
        yield 'client address from a configured proxy header' => [
            true,
            '203.0.113.50',
            '10.0.0.1',
            'example.com',
            ['HTTP_X_FORWARDED_FOR'],
            ['HTTP_X_FORWARDED_FOR' => '203.0.113.50, 10.0.0.2'],
        ];
        yield 'empty client address from a configured proxy header' => [
            false,
            '203.0.113.50',
            '10.0.0.1',
            'example.com',
            ['HTTP_X_FORWARDED_FOR'],
            ['HTTP_X_FORWARDED_FOR' => ', 10.0.0.2'],
        ];
        yield 'client address that is not an IP address' => [
            false,
            'localhost',
            'localhost',
            'example.com',
        ];
        yield 'list of separators only refuses every client' => [
            false,
            ' , ,',
            '198.51.100.7',
            'example.com',
        ];
        yield 'IPv6 list entry in brackets' => [
            true,
            '[2001:db8::1]',
            '2001:db8::1',
            'example.com',
        ];
    }
}
