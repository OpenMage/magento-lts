<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Core\Model\Email\Template;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Generator;
use Mage;
use Mage_Core_Model_Email_Template_Filter as Subject;
use OpenMage\Tests\Unit\Mage\Admin\Helper\BlockTypeAllowedTest;
use OpenMage\Tests\Unit\OpenMageTest;

/**
 * GHSA-86q2-h4f7-v62q: {{block}} does not create a denied block through another spelling of an allowed type
 */
final class FilterBlockTypeTest extends OpenMageTest
{
    private const HELPER_REGISTRY_KEY = '_helper/admin/block';

    protected function setUp(): void
    {
        parent::setUp();
        Mage::unregister(self::HELPER_REGISTRY_KEY);
        Mage::register(self::HELPER_REGISTRY_KEY, BlockTypeAllowedTest::createSubject());
    }

    protected function tearDown(): void
    {
        Mage::unregister(self::HELPER_REGISTRY_KEY);
        parent::tearDown();
    }

    #[Group('Model')]
    #[DataProvider('provideBlockDirective')]
    public function testBlockDirective(bool $expectCreated, string $type): void
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('core/email_template_filter');
        // a created block prints its (anonymous) layout name, a refused one prints nothing
        $parameters = ' type="' . $type . '" output="getNameInLayout"';
        $html = $subject->blockDirective(['{{block' . $parameters . '}}', 'block', $parameters]);

        if ($expectCreated) {
            self::assertStringStartsWith('ANONYMOUS_', $html);
        } else {
            self::assertSame('', $html);
        }
    }

    /**
     * "output" may name toHtml or a getter, as template variables may, and falls back to toHtml otherwise
     */
    #[Group('Model')]
    #[DataProvider('provideBlockDirectiveOutput')]
    public function testBlockDirectiveOutput(bool $expectCalled, string $output): void
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('core/email_template_filter');
        $parameters = ' type="core/template" output="' . $output . '"';
        $html = $subject->blockDirective(['{{block' . $parameters . '}}', 'block', $parameters]);

        if ($expectCalled) {
            self::assertStringStartsWith('ANONYMOUS_', $html);
        } else {
            // a template block without a template renders nothing
            self::assertSame('', $html);
        }
    }

    public static function provideBlockDirectiveOutput(): Generator
    {
        yield 'getter' => [true, 'getNameInLayout'];
        yield 'getter, other case' => [true, 'GetNameInLayout'];
        yield 'toHtml' => [false, 'toHtml'];
        yield 'not a getter' => [false, 'unsetChildren'];
        yield 'protected method' => [false, '_toHtml'];
    }

    public static function provideBlockDirective(): Generator
    {
        yield 'allowed type' => [true, 'core/template'];
        yield 'not on the allow-list' => [false, 'cms/block'];
        yield 'denied class, extra segment' => [false, 'install/end/x'];
        yield 'denied class, trailing slash' => [false, 'install/end/'];
        yield 'denied class, other case' => [false, 'install/End'];
    }
}
