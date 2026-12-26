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
use Mage;
use Mage_Admin_Model_Variable;
use Mage_Adminhtml_Model_Email_PathValidator;
use Mage_Core_Model_Config;
use Mage_Core_Model_Email_Template_Filter as Subject;
use OpenMage\Tests\Unit\Mage\Adminhtml\Model\Email\Fixtures\EncryptedSubclassBackend;
use OpenMage\Tests\Unit\OpenMageTest;
use ReflectionProperty;

/**
 * {{config path="..."}} prints only allowed paths, and never one that holds an encrypted value,
 * whatever the System > Permissions > Variables allow-list says.
 */
final class FilterConfigDirectiveTest extends OpenMageTest
{
    private const SECRET = 'ghsa-86q2-secret-value';

    /**
     * Config nodes the test wrote, with their original value (null when the node did not exist)
     *
     * @var array<string, null|string>
     */
    private array $originalValues = [];

    protected function setUp(): void
    {
        // A core encrypted field, and a field of an extension whose backend model extends the encrypted one
        $this->writeSecret('paypal/wpp/api_password', 'adminhtml/system_config_backend_encrypted');
        $this->writeSecret('ghsa_extension/group/secret', EncryptedSubclassBackend::class);
    }

    protected function tearDown(): void
    {
        foreach ($this->originalValues as $path => $value) {
            if ($value !== null) {
                $this->config()->setNode($path, $value);
                continue;
            }

            $parent = $this->config()->getNode(dirname($path));
            if ($parent !== false) {
                unset($parent->{basename($path)});
            }
        }

        $this->originalValues = [];
    }

    #[Group('Model')]
    #[DataProvider('provideEncryptedPaths')]
    public function testAllowedEncryptedPathIsNotPrinted(string $path): void
    {
        $subject = $this->createSubject([$path]);

        self::assertSame('', $subject->filter('{{config path="' . $path . '"}}'));
    }

    public static function provideEncryptedPaths(): iterable
    {
        yield 'encrypted field' => ['paypal/wpp/api_password'];
        yield 'group of an encrypted field' => ['paypal/wpp'];
        yield 'field whose backend model extends the encrypted one' => ['ghsa_extension/group/secret'];
    }

    /**
     * A node with an encrypted backend model that the path check does not know about is still hidden,
     * because the value is read the way a template expression reads it.
     */
    #[Group('Model')]
    public function testEncryptedValueIsHiddenWhenThePathCheckMissesIt(): void
    {
        $pathValidator = $this->createMock(Mage_Adminhtml_Model_Email_PathValidator::class);
        $pathValidator->method('isValid')->willReturn(false);

        $subject = $this->getMockBuilder(Subject::class)->onlyMethods(['getEmailPathValidator'])->getMock();
        $subject->method('getEmailPathValidator')->willReturn($pathValidator);
        $this->allowPaths($subject, ['ghsa_extension/group/secret']);

        self::assertSame('', $subject->filter('{{config path="ghsa_extension/group/secret"}}'));
        self::assertSame(self::SECRET, Mage::getStoreConfig('ghsa_extension/group/secret'), 'The rest of the request still reads the value');
    }

    #[Group('Model')]
    public function testAllowedPlainPathIsPrinted(): void
    {
        $subject = $this->createSubject(['general/locale/code']);

        self::assertSame('en_US', $subject->filter('{{config path="general/locale/code"}}'));
        self::assertSame('', $subject->filter('{{config path="general/locale/timezone"}}'), 'A path that is not allowed is not printed');
    }

    /**
     * @param list<string> $allowedPaths
     */
    private function createSubject(array $allowedPaths): Subject
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('core/email_template_filter');
        $this->allowPaths($subject, $allowedPaths);

        return $subject;
    }

    /**
     * @param list<string> $allowedPaths
     */
    private function allowPaths(Subject $subject, array $allowedPaths): void
    {
        $permissionVariable = $this->createMock(Mage_Admin_Model_Variable::class);
        $permissionVariable->method('isPathAllowed')->willReturnCallback(
            fn(mixed $path) => in_array($path, $allowedPaths, true),
        );

        (new ReflectionProperty($subject, '_permissionVariable'))->setValue($subject, $permissionVariable);
    }

    /**
     * Store an encrypted value the way the admin saves it, under default/ and under the store's own config
     */
    private function writeSecret(string $path, string $backendModel): void
    {
        $encrypted = (string) Mage::helper('core')->encrypt(self::SECRET);
        // An uninstalled instance falls back to default/, an installed one reads stores/<code>/
        $nodePaths = ['default/' . $path, 'stores/' . Mage::app()->getStore()->getCode() . '/' . $path];
        foreach ($nodePaths as $nodePath) {
            $existing = $this->config()->getNode($nodePath);
            $this->originalValues[$nodePath] = $existing === false ? null : (string) $existing;
            $this->config()->setNode($nodePath, $encrypted);
            $written = $this->config()->getNode($nodePath);
            self::assertNotFalse($written);
            if (!isset($written['backend_model'])) {
                $written->addAttribute('backend_model', $backendModel);
            }
        }
    }

    private function config(): Mage_Core_Model_Config
    {
        $config = Mage::getConfig();
        self::assertInstanceOf(Mage_Core_Model_Config::class, $config);

        return $config;
    }
}
