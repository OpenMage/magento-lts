<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Tag\Model;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Core_Model_Session;
use Mage_Tag_Model_Tag as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Tag\Model\TagTrait;

final class TagTest extends OpenMageTest
{
    use TagTrait;

    private const FORM_KEY = 'TestFormKey123';

    protected function setUp(): void
    {
        parent::setUp();

        $coreSession = $this->createPartialMock(Mage_Core_Model_Session::class, ['getFormKey']);
        $coreSession->method('getFormKey')->willReturn(self::FORM_KEY);
        Mage::unregister('_singleton/core/session');
        Mage::register('_singleton/core/session', $coreSession);
    }

    protected function tearDown(): void
    {
        Mage::unregister('_singleton/core/session');

        parent::tearDown();
    }

    /**
     * The "Delete" link on the customer's tag page carries the session form key, which the controller requires
     */
    #[Group('Model')]
    public function testGetRemoveTagUrlCarriesFormKey(): void
    {
        $subject = new Subject();
        $subject->setTagId(5);

        $result = $subject->getRemoveTagUrl();

        self::assertStringContainsString('/tag/customer/remove/', $result);
        self::assertStringContainsString('/tagId/5/', $result);
        self::assertStringContainsString('/form_key/' . self::FORM_KEY . '/', $result);
    }
}
