<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Review\Controllers;

use Mage_Rating_Model_Rating;
use Override;

/**
 * A rating that records the votes it would add, without a database
 */
final class ProductControllerTestRatingFixture extends Mage_Rating_Model_Rating
{
    /**
     * @var list<array{mixed, mixed, mixed}> option id, product id, customer id
     */
    public static array $votes = [];

    #[Override]
    public function addOptionVote($optionId, $entityPkValue, $customerId = null)
    {
        self::$votes[] = [$optionId, $entityPkValue, $customerId];

        return $this;
    }
}
