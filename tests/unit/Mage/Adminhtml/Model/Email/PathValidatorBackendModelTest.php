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
use Mage_Adminhtml_Model_Email_PathValidator as Subject;
use OpenMage\Tests\Unit\Mage\Adminhtml\Model\Email\Fixtures\EncryptedSubclassBackend;
use OpenMage\Tests\Unit\OpenMageTest;
use PHPUnit\Framework\MockObject\MockObject;
use Varien_Simplexml_Element;

/**
 * A field is encrypted when its backend model resolves to the encrypted backend model or a subclass of it,
 * however system.xml or config.xml names it.
 */
final class PathValidatorBackendModelTest extends OpenMageTest
{
    #[Group('Model')]
    #[DataProvider('provideEncryptedPaths')]
    public function testEncryptedPathsAreBlocked(string $path): void
    {
        self::assertTrue($this->createSubject()->isValid($path));
    }

    public static function provideEncryptedPaths(): iterable
    {
        yield 'system xml field naming the class' => ['ghsa_section/plain_group/by_class'];
        yield 'system xml field with another case of the alias' => ['ghsa_section/plain_group/other_case'];
        yield 'system xml field with a subclass' => ['ghsa_section/plain_group/by_subclass'];
        yield 'system xml field with a subclass and config_path' => ['ghsa_other/group/redirected'];
        yield 'system xml field in a nested group' => ['ghsa_section/nested_group/nested_field'];
        yield 'group of a system xml field with a subclass' => ['ghsa_section/plain_group'];
        yield 'default config node with a subclass' => ['ghsa_default/group/secret'];
        yield 'group of a default config node with a subclass' => ['ghsa_default/group'];
        yield 'core encrypted field is still found' => ['paypal/wpp/api_password'];
    }

    #[Group('Model')]
    #[DataProvider('provideUnencryptedPaths')]
    public function testUnencryptedPathsAreAllowed(string $path): void
    {
        self::assertFalse($this->createSubject()->isValid($path));
    }

    public static function provideUnencryptedPaths(): iterable
    {
        yield 'system xml field with another backend model' => ['ghsa_section/plain_group/not_encrypted'];
        yield 'default config node with another backend model' => ['ghsa_default/group/plain'];
        yield 'store name' => ['general/store_information/name'];
    }

    private function createSubject(): MockObject&Subject
    {
        $subclass = EncryptedSubclassBackend::class;
        $sections = new Varien_Simplexml_Element(<<<XML
            <config><sections><ghsa_section><groups><plain_group>
                <fields>
                    <by_class><backend_model>Mage_Adminhtml_Model_System_Config_Backend_Encrypted</backend_model></by_class>
                    <other_case><backend_model>adminhtml/system_config_backend_Encrypted</backend_model></other_case>
                    <by_subclass><backend_model>{$subclass}</backend_model></by_subclass>
                    <redirected>
                        <backend_model>{$subclass}</backend_model>
                        <config_path>ghsa_other/group/redirected</config_path>
                    </redirected>
                    <not_encrypted><backend_model>adminhtml/system_config_backend_locale</backend_model></not_encrypted>
                </fields>
                <groups><nested_group><fields>
                    <nested_field><backend_model>{$subclass}</backend_model></nested_field>
                </fields></nested_group></groups>
            </plain_group></groups></ghsa_section></sections></config>
            XML);
        $default = new Varien_Simplexml_Element(<<<XML
            <config><default><ghsa_default><group>
                <secret backend_model="{$subclass}">ciphertext</secret>
                <plain backend_model="adminhtml/system_config_backend_locale">en_US</plain>
            </group></ghsa_default></default></config>
            XML);

        $subject = $this->createPartialMock(Subject::class, ['_getSystemConfigSections', '_getDefaultConfig']);
        $subject->method('_getSystemConfigSections')->willReturn($sections->sections);
        $subject->method('_getDefaultConfig')->willReturn($default->default);

        return $subject;
    }
}
