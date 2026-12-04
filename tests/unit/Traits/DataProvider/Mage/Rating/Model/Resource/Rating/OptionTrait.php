<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Rating\Model\Resource\Rating;

use Generator;

trait OptionTrait
{
    /**
     * [expected vote customer id, customer id given with the vote, logged in, customer id in the session]
     */
    public static function provideAddVoteCustomerId(): Generator
    {
        yield 'persistent cart of a customer, not logged in' => [null, null, false, 7];
        yield 'guest' => [null, null, false, null];
        yield 'customer logged in' => [7, null, true, 7];
        yield 'customer id given with the vote' => [9, 9, false, 7];
    }
}
