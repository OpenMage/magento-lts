<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Varien\Data;

use OpenMage\Tests\Unit\OpenMageTest;
use Varien_Data_Collection as Subject;
use Varien_Object;

final class CollectionWalkTest extends OpenMageTest
{
    /**
     * @var Subject<Varien_Object>
     */
    private Subject $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $this->subject = new Subject();
        foreach ([1, 2, 3] as $id) {
            $this->subject->addItem(new Varien_Object(['id' => $id]));
        }
    }

    /**
     * @group Varien_Data
     */
    public function testExternalCallbackGetsItemAndArguments(): void
    {
        $callback = static fn(...$args): array => [$args[0]->getId(), ...array_slice($args, 1)];

        self::assertSame(
            [1 => [1, 'a', 'b'], 2 => [2, 'a', 'b'], 3 => [3, 'a', 'b']],
            $this->subject->walk($callback, ['a', 'b']),
        );
    }

    /**
     * @group Varien_Data
     */
    public function testExternalCallbackWithoutArgumentsGetsOnlyTheItem(): void
    {
        self::assertSame([1 => 1, 2 => 1, 3 => 1], $this->subject->walk(static fn(...$args): int => count($args)));
    }

    /**
     * @group Varien_Data
     */
    public function testExternalCallbackKeepsReferences(): void
    {
        /** @var list<int> $ids */
        $ids = [];
        $this->subject->walk(static function (Varien_Object $item, array &$ids): void {
            $ids[] = $item->getId();
        }, [&$ids]);

        self::assertSame([1, 2, 3], $ids);
    }

    /**
     * @group Varien_Data
     */
    public function testItemMethodGetsArguments(): void
    {
        self::assertSame([1 => 1, 2 => 2, 3 => 3], $this->subject->walk('getData', ['id']));
    }
}
