<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Review\Controllers;

use Mage_Review_Model_Review;
use Override;

/**
 * A review that records what would be saved, without a database
 */
final class ProductControllerTestReviewFixture extends Mage_Review_Model_Review
{
    /**
     * @var list<array<string, mixed>>
     */
    public static array $saved = [];

    #[Override]
    public function validate(): bool
    {
        return true;
    }

    #[Override]
    public function getEntityIdByCode($entityCode): int
    {
        return 1;
    }

    #[Override]
    public function save()
    {
        $this->setIdFieldName('review_id');
        $this->setId(11);
        self::$saved[] = $this->getData();

        return $this;
    }

    #[Override]
    public function aggregate()
    {
        return $this;
    }
}
