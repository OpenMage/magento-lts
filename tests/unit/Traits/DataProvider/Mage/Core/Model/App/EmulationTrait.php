<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\App;

use Generator;

trait EmulationTrait
{
    /**
     * @return Generator<string, array{string}>
     */
    public static function provideStopEnvironmentEmulationData(): Generator
    {
        yield 'same locale' => [
            'en_US',
        ];
        yield 'other locale' => [
            'de_DE',
        ];
    }
}
