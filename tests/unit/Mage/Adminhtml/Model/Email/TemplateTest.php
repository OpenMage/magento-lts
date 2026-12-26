<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Model\Email;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Mage;
use Mage_Adminhtml_Model_Email_Template as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Model\Email\TemplateTrait;

/**
 * The "used as default for" lookup accepts only known default template ids and compares config values in PHP, so
 * the template code never becomes part of a query over the config tree.
 */
final class TemplateTest extends OpenMageTest
{
    use TemplateTrait;

    /**
     * @param list<array{path: string}> $expected
     */
    #[Group('Mage_Adminhtml')]
    #[DataProvider('provideSystemConfigPathsWhereUsedAsDefaultData')]
    public function testGetSystemConfigPathsWhereUsedAsDefault(mixed $origTemplateCode, array $expected): void
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('adminhtml/email_template');
        $subject->setData('orig_template_code', $origTemplateCode);

        self::assertSame($expected, $subject->getSystemConfigPathsWhereUsedAsDefault());
    }

    #[Group('Mage_Adminhtml')]
    #[DataProvider('provideIsDefaultTemplateCodeData')]
    public function testIsDefaultTemplateCode(mixed $templateCode, bool $expected): void
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('adminhtml/email_template');

        self::assertSame($expected, $subject->isDefaultTemplateCode($templateCode));
    }
}
