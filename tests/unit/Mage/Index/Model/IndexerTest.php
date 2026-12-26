<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Index\Model;

use PHPUnit\Framework\Attributes\Group;
use Override;
use Mage;
use Mage_Index_Model_Event;
use Mage_Index_Model_Indexer as Subject;
use Mage_Index_Model_Resource_Process_Collection;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\Attributes\IgnoreDeprecations;

final class IndexerTest extends OpenMageTest
{
    private static Subject $subject;

    #[Override]
    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();
        self::$subject = Mage::getModel('index/indexer');
    }

    #[Group('Model')]
    public function testGetProcessesCollection(): void
    {
        self::assertInstanceOf(Mage_Index_Model_Resource_Process_Collection::class, self::$subject->getProcessesCollection());
    }

    #[Group('Model')]
    public function testHasErrors(): void
    {
        self::assertIsBool(self::$subject->hasErrors());
    }

    #[Group('Model')]
    public function testGetErrors(): void
    {
        self::assertIsArray(self::$subject->getErrors());
    }

    #[IgnoreDeprecations]
    #[Group('Model')]
    public function testLockIndexer(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->lockIndexer());
    }

    #[IgnoreDeprecations]
    #[Group('Model')]
    public function testUnlockIndexer(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->unlockIndexer());
    }

    #[Group('Model')]
    public function testIndexEvent(): void
    {
        $event = new Mage_Index_Model_Event();
        self::assertInstanceOf(Subject::class, self::$subject->indexEvent($event));
    }

    #[Group('Model')]
    public function testRegisterEvent(): void
    {
        $event = new Mage_Index_Model_Event();
        self::assertInstanceOf(Subject::class, self::$subject->registerEvent($event));
    }

    #[Group('Model')]
    public function testAllowTableChanges(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->allowTableChanges());
    }

    #[Group('Model')]
    public function testDisallowTableChanges(): void
    {
        self::assertInstanceOf(Subject::class, self::$subject->disallowTableChanges());
    }
}
