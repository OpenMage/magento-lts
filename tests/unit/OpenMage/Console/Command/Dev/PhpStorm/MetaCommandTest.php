<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Dev\PhpStorm;

use OpenMage\Console\Application;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class MetaCommandTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir() . '/openmage-console-phpstorm-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        $files = glob($this->directory . '/*');
        foreach ($files === false ? [] : $files as $file) {
            unlink($file);
        }

        if (is_dir($this->directory)) {
            rmdir($this->directory);
        }
    }

    public function testWritesOneFilePerGroupAndPerMethodGroup(): void
    {
        $tester = new CommandTester(Application::create()->find('dev:phpstorm:meta'));

        self::assertSame(Command::SUCCESS, $tester->execute(['--dir' => $this->directory]));

        $paths = glob($this->directory . '/*.php');
        $files = array_map(basename(...), $paths === false ? [] : $paths);
        self::assertSame(
            [
                'magento_blocks.meta.php',
                'magento_blocks_methods.meta.php',
                'magento_helpers.meta.php',
                'magento_helpers_methods.meta.php',
                'magento_models.meta.php',
                'magento_models_methods.meta.php',
                'magento_resource_helpers.meta.php',
                'magento_resource_models.meta.php',
                'magento_resource_models_methods.meta.php',
            ],
            $files,
        );

        $models = (string) file_get_contents($this->directory . '/magento_models.meta.php');
        self::assertStringStartsWith("<?php\nnamespace PHPSTORM_META {\n" . $this->override('Mage', 'getModel') . "\n        map( [\n", $models);
        self::assertStringContainsString($this->override('Mage', 'getSingleton') . "\n", $models);
        self::assertStringContainsString($this->entry('catalog/product', 'Mage_Catalog_Model_Product') . "\n", $models);
        self::assertStringEndsWith("        ])\n    );\n}", $models);
    }

    public function testStdoutPrintsTheFilesWithoutWritingThem(): void
    {
        $tester = new CommandTester(Application::create()->find('dev:phpstorm:meta'));

        self::assertSame(Command::SUCCESS, $tester->execute(['--stdout' => true]));
        self::assertStringContainsString($this->override('Mage_Core_Model_Layout', 'createBlock'), $tester->getDisplay());
        self::assertStringContainsString($this->entry('core/data', 'Mage_Core_Helper_Data'), $tester->getDisplay());
        self::assertDirectoryDoesNotExist($this->directory);
    }

    private function override(string $class, string $method): string
    {
        return sprintf('    override( \\%s::%s(0),', $class, $method);
    }

    private function entry(string $alias, string $class): string
    {
        return sprintf("            '%s' => \\%s::class,", $alias, $class);
    }
}
