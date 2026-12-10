<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Admin\Model\Resource;

use Mage;
use Mage_Admin_Model_Resource_Variable as Subject;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * Allow-list rows saved before encrypted paths were refused must not reach the {{config}} directive.
 */
final class VariableEncryptedPathTest extends OpenMageTest
{
    /**
     * @group Model
     */
    public function testFilterAllowedPathsDropsEncryptedPaths(): void
    {
        /** @var Subject $subject */
        $subject = Mage::getResourceSingleton('admin/variable');

        self::assertSame(
            ['general/locale/code' => 0, 'web/unsecure/base_url' => 1],
            $subject->filterAllowedPaths([
                'general/locale/code',
                'payment/paypal/client_secret',
                'payment/paypal',
                'payment',
                '/payment/authorizenet/login/',
                'web/unsecure/base_url',
            ]),
        );
    }
}
