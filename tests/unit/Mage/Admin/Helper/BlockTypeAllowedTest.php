<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Admin\Helper;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage_Admin_Helper_Block as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionClass;
use ReflectionProperty;

/**
 * GHSA-86q2-h4f7-v62q: an allow-list row is refused at render time when its class is denied, so rows saved
 * before the class check existed stop working
 */
final class BlockTypeAllowedTest extends OpenMageTest
{
    #[Group('Helper')]
    #[DataProvider('provideIsTypeAllowed')]
    public function testIsTypeAllowed(bool $expected, mixed $type): void
    {
        self::assertSame($expected, self::createSubject()->isTypeAllowed($type));
    }

    public static function provideIsTypeAllowed(): Generator
    {
        yield 'allowed row' => [true, 'core/template'];
        yield 'not on the allow-list' => [false, 'cms/block'];
        yield 'saved row, extra segment' => [false, 'install/end/x'];
        yield 'saved row, trailing slash' => [false, 'install/end/'];
        yield 'saved row, other case' => [false, 'install/End'];
        yield 'saved row, layout deny list' => [false, 'rss/order_new'];
        yield 'saved row, admin block' => [false, 'adminhtml/dashboard'];
        yield 'not a string' => [false, ['core/template']];
    }

    /**
     * A helper with a fixed allow-list, as if these rows had been saved before the fix
     */
    public static function createSubject(): Subject
    {
        $subject = (new ReflectionClass(Subject::class))->newInstanceWithoutConstructor();
        $property = new ReflectionProperty(Subject::class, '_allowedTypes');
        $property->setValue($subject, array_flip([
            'core/template',
            'install/end/x',
            'install/end/',
            'install/End',
            'rss/order_new',
            'adminhtml/dashboard',
        ]));

        return $subject;
    }
}
