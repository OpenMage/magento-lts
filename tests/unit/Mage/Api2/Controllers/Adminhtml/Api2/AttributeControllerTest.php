<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Api2\Controllers\Adminhtml\Api2;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage_Api2_Adminhtml_Api2_AttributeController as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionClass;
use ReflectionMethod;

/**
 * The REST attribute rules save only the resources, operations and attributes that the edit page offers
 */
final class AttributeControllerTest extends OpenMageTest
{
    /**
     * @param array<string, mixed> $postResources
     * @param array<string, mixed> $expected
     */
    #[Group('Controller')]
    #[DataProvider('provideFilterPostResourcesData')]
    public function testFilterPostResources(array $postResources, array $expected): void
    {
        $permissions = [
            'product' => [
                'operations' => [
                    'read' => [
                        'attributes' => [
                            'name' => ['status' => 'allow', 'title' => 'Name'],
                            'sku' => ['status' => 'deny', 'title' => 'SKU'],
                        ],
                    ],
                ],
            ],
        ];

        $subject = (new ReflectionClass(Subject::class))->newInstanceWithoutConstructor();

        self::assertSame(
            $expected,
            (new ReflectionMethod($subject, 'filterPostResources'))->invoke($subject, $postResources, $permissions),
        );
    }

    /**
     * @return Generator<string, array{array<string, mixed>, array<string, mixed>}>
     */
    public static function provideFilterPostResourcesData(): Generator
    {
        yield 'offered attributes' => [
            ['product' => ['read' => ['name' => 'allow', 'sku' => 'allow']]],
            ['product' => ['read' => ['name' => 'allow', 'sku' => 'allow']]],
        ];
        yield 'attributes not offered' => [
            ['product' => ['read' => ['name' => 'allow', 'cost' => 'allow', 'special_cost' => 'allow']]],
            ['product' => ['read' => ['name' => 'allow']]],
        ];
        yield 'operation not offered' => [
            ['product' => ['read' => ['name' => 'allow'], 'write' => ['name' => 'allow', 'cost' => 'allow']]],
            ['product' => ['read' => ['name' => 'allow']]],
        ];
        yield 'resource not offered' => [
            ['customer' => ['read' => ['email' => 'allow']], 'product' => ['read' => ['sku' => 'allow']]],
            ['product' => ['read' => ['sku' => 'allow']]],
        ];
        yield 'offered operation without attributes' => [
            ['product' => ['read' => []]],
            ['product' => ['read' => []]],
        ];
        yield 'all resources' => [
            ['all' => ['' => 'allow']],
            ['all' => []],
        ];
    }
}
