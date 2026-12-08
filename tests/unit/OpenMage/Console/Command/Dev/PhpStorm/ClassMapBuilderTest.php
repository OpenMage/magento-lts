<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Dev\PhpStorm;

use Mage;
use Mage_Core_Model_Config;
use OpenMage\Console\Command\Dev\PhpStorm\ClassMapBuilder;
use PHPUnit\Framework\TestCase;

final class ClassMapBuilderTest extends TestCase
{
    /**
     * A module with a rewrite, a resource model group, and a core module (Mage_Sample) declaring no class prefix
     */
    private const CONFIG = <<<'XML'
        <config>
            <modules>
                <Mage_Sample><active>true</active><codePool>core</codePool></Mage_Sample>
                <Mage_Off><active>false</active><codePool>core</codePool></Mage_Off>
            </modules>
            <global>
                <models>
                    <acme><class>Acme_Shop_Model</class><resourceModel>acme_resource</resourceModel></acme>
                    <acme_resource><class>Acme_Shop_Model_Resource</class></acme_resource>
                    <other><rewrite><thing>Acme_Shop_Model_Thing</thing></rewrite></other>
                </models>
                <helpers>
                    <acme><class>Acme_Shop_Helper</class></acme>
                </helpers>
                <blocks>
                    <acme><class>Acme_Shop_Block</class><rewrite><widget>Acme_Shop_Block_Better</widget></rewrite></acme>
                </blocks>
            </global>
        </config>
        XML;

    private string $codeDir;

    protected function setUp(): void
    {
        $this->codeDir = sys_get_temp_dir() . '/openmage-console-meta-' . bin2hex(random_bytes(4));
        $this->addClass('community', 'Acme_Shop_Model_Thing');
        $this->addClass('community', 'Acme_Shop_Model_Order_Item');
        $this->addClass('local', 'Acme_Shop_Model_Resource_Order');
        $this->addClass('community', 'Acme_Shop_Helper_Data');
        $this->addClass('community', 'Acme_Shop_Helper_Url');
        $this->addClass('community', 'Acme_Shop_Block_Widget');
        $this->addClass('community', 'Acme_Shop_Block_Better');
        $this->addClass('core', 'Mage_Sample_Helper_Data');
        $this->addClass('core', 'Mage_Off_Helper_Data');
        $this->addFile('community', 'Acme/Shop/Model/Misnamed.php', "<?php\nclass Acme_Shop_Model_Elsewhere {}\n");
        $this->addFile('community', 'Acme/Shop/Model/upgrade-1.0-1.1.php', "<?php\n");
    }

    protected function tearDown(): void
    {
        $this->removeDirectory($this->codeDir);
    }

    public function testModelsMapTheAliasOfEachClassFile(): void
    {
        self::assertSame(
            [
                'acme/order_item' => 'Acme_Shop_Model_Order_Item',
                'acme/resource_order' => 'Acme_Shop_Model_Resource_Order',
                'acme_resource/order' => 'Acme_Shop_Model_Resource_Order',
                'acme/thing' => 'Acme_Shop_Model_Thing',
            ],
            $this->builder()->build(ClassMapBuilder::GROUP_MODELS),
        );
    }

    public function testResourceModelsUseTheResourceClassPrefix(): void
    {
        self::assertSame(
            ['acme/order' => 'Acme_Shop_Model_Resource_Order'],
            $this->builder()->build(ClassMapBuilder::GROUP_RESOURCE_MODELS),
        );
    }

    public function testHelpersHaveTheirDataAliasAndTheDefaultPrefixOfCoreModules(): void
    {
        self::assertSame(
            [
                'acme' => 'Acme_Shop_Helper_Data',
                'acme/data' => 'Acme_Shop_Helper_Data',
                'acme/url' => 'Acme_Shop_Helper_Url',
                'sample' => 'Mage_Sample_Helper_Data',
                'sample/data' => 'Mage_Sample_Helper_Data',
            ],
            $this->builder()->build(ClassMapBuilder::GROUP_HELPERS),
        );
    }

    public function testRewrittenAliasMapsToTheRewriteClass(): void
    {
        $blocks = $this->builder()->build(ClassMapBuilder::GROUP_BLOCKS);

        self::assertSame('Acme_Shop_Block_Better', $blocks['acme/widget']);
        self::assertSame('Acme_Shop_Block_Better', $blocks['acme/better']);
    }

    public function testResourceHelpersOfTheInstallation(): void
    {
        $config = Mage::app()->getConfig();
        $helpers = (new ClassMapBuilder($config, Mage::getBaseDir('code')))->build(ClassMapBuilder::GROUP_RESOURCE_HELPERS);

        self::assertSame('Mage_Core_Model_Resource_Helper_Mysql4', $helpers['core']);
        self::assertSame('Mage_Catalog_Model_Resource_Helper_Mysql4', $helpers['catalog']);
    }

    /**
     * Mage_Core_Model_Config_Element::getClassName() resolves the class prefix through Mage::getConfig()
     */
    private function builder(): ClassMapBuilder
    {
        Mage::app();
        $config = new Mage_Core_Model_Config();
        $config->loadString(self::CONFIG);

        return new ClassMapBuilder($config, $this->codeDir);
    }

    private function addClass(string $codePool, string $class): void
    {
        $this->addFile($codePool, str_replace('_', '/', $class) . '.php', sprintf("<?php\nclass %s {}\n", $class));
    }

    private function addFile(string $codePool, string $path, string $contents): void
    {
        $file = $this->codeDir . '/' . $codePool . '/' . $path;
        if (!is_dir(dirname($file))) {
            mkdir(dirname($file), 0o777, true);
        }

        file_put_contents($file, $contents);
    }

    private function removeDirectory(string $directory): void
    {
        $entries = is_dir($directory) ? scandir($directory) : false;
        foreach ($entries === false ? [] : $entries as $name) {
            if ($name === '.' || $name === '..') {
                continue;
            }

            $path = $directory . '/' . $name;
            is_dir($path) ? $this->removeDirectory($path) : unlink($path);
        }

        if (is_dir($directory)) {
            rmdir($directory);
        }
    }
}
