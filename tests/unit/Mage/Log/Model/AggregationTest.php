<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Log\Model;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DoesNotPerformAssertions;
use Override;
use Mage;
use Mage_Log_Model_Aggregation as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

final class AggregationTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('log/aggregation');
    }

    #[Group('Model')]
    #[DoesNotPerformAssertions]
    public function testRun(): void
    {
        self::$subject->run();
    }
}
