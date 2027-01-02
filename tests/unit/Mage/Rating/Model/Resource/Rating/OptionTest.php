<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Rating\Model\Resource\Rating;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Customer_Model_Session;
use Mage_Rating_Model_Rating_Option;
use Mage_Rating_Model_Resource_Rating_Option as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Rating\Model\Resource\Rating\OptionTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use Varien_Db_Adapter_Pdo_Mysql;

final class OptionTest extends OpenMageTest
{
    use OptionTrait;

    private const CUSTOMER_SESSION_KEY = '_singleton/customer/session';

    protected function tearDown(): void
    {
        Mage::unregister(self::CUSTOMER_SESSION_KEY);
        parent::tearDown();
    }

    /**
     * A vote without a customer id belongs to the customer who is logged in, never to the customer whose ID a
     * persistent shopping cart sets in the session without a login
     */
    #[DataProvider('provideAddVoteCustomerId')]
    #[Group('Model')]
    public function testAddVoteCustomerId(?int $expected, ?int $voteCustomerId, bool $isLoggedIn, ?int $sessionCustomerId): void
    {
        $session = $this->createPartialMock(Mage_Customer_Model_Session::class, ['isLoggedIn', 'getCustomerId', 'getId']);
        $session->method('isLoggedIn')->willReturn($isLoggedIn);
        $session->method('getCustomerId')->willReturn($sessionCustomerId);
        $session->method('getId')->willReturn($isLoggedIn ? $sessionCustomerId : null);
        Mage::unregister(self::CUSTOMER_SESSION_KEY);
        Mage::register(self::CUSTOMER_SESSION_KEY, $session);

        $inserted = [];
        $adapter = $this->createMock(Varien_Db_Adapter_Pdo_Mysql::class);
        $adapter->method('insert')->willReturnCallback(function ($table, array $bind) use (&$inserted): int {
            $inserted[] = $bind;
            return 1;
        });

        $subject = $this->createPartialMock(Subject::class, ['_getWriteAdapter', 'loadDataById', 'aggregate']);
        $subject->method('_getWriteAdapter')->willReturn($adapter);
        $subject->method('loadDataById')->willReturn(['value' => 4]);

        $option = $this->createPartialMock(Mage_Rating_Model_Rating_Option::class, ['getId']);
        $option->method('getId')->willReturn(3);
        $option->setRatingId(1)->setReviewId(11)->setEntityPkValue(5)->setCustomerId($voteCustomerId);

        $subject->addVote($option);

        self::assertCount(1, $inserted);
        self::assertSame($expected, $inserted[0]['customer_id']);
    }
}
