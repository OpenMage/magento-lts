<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Controllers;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Adminhtml_TagController as Subject;
use Mage_Core_Controller_Request_Http;
use Mage_Tag_Model_Tag;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\MockObject\MockObject;
use ReflectionMethod;
use ReflectionProperty;

/**
 * The tag editor uses the id of an existing store view, never the raw store parameter, because it reaches the
 * tag load query.
 */
final class TagControllerTest extends OpenMageTest
{
    /**
     * Store views 0 (admin), 1 and 2 exist.
     */
    private const STORE_IDS = [0, 1, 2];

    protected function tearDown(): void
    {
        Mage::unregister('current_tag');
        parent::tearDown();
    }

    #[Group('Controller')]
    #[DataProvider('provideRequestedStoreIdData')]
    public function testGetRequestedStoreId(mixed $store, null|false|int $expected): void
    {
        $subject = $this->createSubject($store === null ? [] : ['store' => $store]);

        self::assertSame($expected, (new ReflectionMethod($subject, '_getRequestedStoreId'))->invoke($subject));
    }

    /**
     * @return Generator<string, array{mixed, null|false|int}>
     */
    public static function provideRequestedStoreIdData(): Generator
    {
        yield 'no store' => [null, null];
        yield 'empty store' => ['', null];
        yield 'store view' => ['1', 1];
        yield 'admin store' => ['0', 0];
        yield 'leading zero' => ['02', 2];
        yield 'unknown store' => ['99', false];
        yield 'boolean condition appended' => ['1 AND 1=0', false];
        yield 'subquery' => ['(SELECT 1)', false];
        yield 'negative' => ['-1', false];
        yield 'decimal' => ['1.0', false];
        yield 'padded' => [' 1', false];
        yield 'array' => [['1'], false];
    }

    #[Group('Controller')]
    public function testInitTagRefusesStoreThatIsNotAStoreId(): void
    {
        $subject = $this->createSubject(['store' => '1 AND 1=0', 'tag_id' => '5']);

        self::assertFalse((new ReflectionMethod($subject, '_initTag'))->invoke($subject));
        self::assertNull(Mage::registry('current_tag'));
    }

    #[Group('Controller')]
    public function testInitTagUsesResolvedStoreId(): void
    {
        $subject = $this->createSubject(['store' => '02']);

        $tag = (new ReflectionMethod($subject, '_initTag'))->invoke($subject);

        self::assertInstanceOf(Mage_Tag_Model_Tag::class, $tag);
        self::assertSame(2, $tag->getStoreId());
    }

    /**
     * @param  array<string, mixed> $params
     * @return MockObject&Subject
     */
    private function createSubject(array $params): MockObject
    {
        $subject = $this->createPartialMock(Subject::class, ['_resolveStoreId']);
        $subject->method('_resolveStoreId')->willReturnCallback(
            static fn(int $storeId): ?int => in_array($storeId, self::STORE_IDS, true) ? $storeId : null,
        );

        $request = new Mage_Core_Controller_Request_Http();
        foreach ($params as $key => $value) {
            $request->setParam($key, $value);
        }

        (new ReflectionProperty($subject, '_request'))->setValue($subject, $request);

        return $subject;
    }
}
