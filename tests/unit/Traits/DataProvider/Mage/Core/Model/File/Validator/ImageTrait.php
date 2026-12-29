<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Core\Model\File\Validator;

use Generator;

trait ImageTrait
{
    public static function provideNotAnImage(): Generator
    {
        yield 'empty file' => [''];
        yield 'two bytes' => ['ab'];
        yield 'text' => ['not an image'];
        yield 'php' => ['<?php echo "payload"; ?>'];
    }
}
