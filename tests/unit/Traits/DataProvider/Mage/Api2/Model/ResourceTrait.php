<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits\DataProvider\Mage\Api2\Model;

use Generator;
use Mage_Api2_Model_Resource;

trait ResourceTrait
{
    public static function provideCollectionPagingData(): Generator
    {
        yield 'no page, no limit' => [null, null, null];
        yield 'page and limit' => [null, '2', '5'];
        yield 'empty limit' => [null, '1', ''];
        yield 'zero limit' => [null, '1', '0'];
        yield 'negative page' => [Mage_Api2_Model_Resource::RESOURCE_COLLECTION_PAGING_ERROR, '-1', null];
        yield 'non-numeric page' => [Mage_Api2_Model_Resource::RESOURCE_COLLECTION_PAGING_ERROR, 'abc', null];
        yield 'empty page' => [Mage_Api2_Model_Resource::RESOURCE_COLLECTION_PAGING_ERROR, '', null];
        yield 'array page' => [Mage_Api2_Model_Resource::RESOURCE_COLLECTION_PAGING_ERROR, ['1'], null];
        yield 'negative limit' => [Mage_Api2_Model_Resource::RESOURCE_COLLECTION_PAGING_LIMIT_ERROR, null, '-5'];
        yield 'limit above maximum' => [Mage_Api2_Model_Resource::RESOURCE_COLLECTION_PAGING_LIMIT_ERROR, null, '101'];
        yield 'non-numeric limit' => [Mage_Api2_Model_Resource::RESOURCE_COLLECTION_PAGING_LIMIT_ERROR, null, 'abc'];
    }
}
