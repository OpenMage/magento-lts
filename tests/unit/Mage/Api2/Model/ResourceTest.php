<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Api2\Model;

use Mage;
use Mage_Api2_Exception;
use Mage_Api2_Model_Request;
use Mage_Api2_Model_Resource as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Api2\Model\ResourceTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use Varien_Data_Collection_Db;

final class ResourceTest extends OpenMageTest
{
    use ResourceTrait;

    /**
     * Paging parameters come straight from the query string: a missing page must not raise a deprecation,
     * and a non-numeric one must be rejected with the paging error, not a TypeError
     *
     * @param null|array<int, string>|string $page
     * @group Model
     */
    #[DataProvider('provideCollectionPagingData')]
    public function testApplyCollectionModifiersPaging(?string $expectedError, null|array|string $page, ?string $limit): void
    {
        $request = $this->getMockWithCalledMethods(Mage_Api2_Model_Request::class, [
            'getPageNumber' => $page,
            'getPageSize'   => $limit,
            'getOrderField' => null,
            'getFilter'     => null,
        ]);
        $subject = new class extends Subject {};
        $subject->setRequest($request);

        $collection = Mage::getResourceModel('core/store_collection');
        self::assertInstanceOf(Varien_Data_Collection_Db::class, $collection);

        $deprecations = [];
        $error = null;
        set_error_handler(static function (int $errno, string $errstr) use (&$deprecations): bool {
            $deprecations[] = $errstr;
            return true;
        }, E_USER_DEPRECATED | E_DEPRECATED);

        try {
            (new ReflectionMethod(Subject::class, '_applyCollectionModifiers'))->invoke($subject, $collection);
        } catch (Mage_Api2_Exception $mageApi2Exception) {
            $error = $mageApi2Exception->getMessage();
        } finally {
            restore_error_handler();
        }

        self::assertSame([], $deprecations);
        self::assertSame($expectedError, $error);
    }
}
