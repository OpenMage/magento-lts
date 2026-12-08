<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Dev\PhpStorm;

use Mage;
use OpenMage\Console\Command\AbstractCommand;
use Override;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Ported from the dev:ide:phpstorm:meta command of n98-magerun (https://github.com/netz98/n98-magerun)
 *
 * n98-magerun: Copyright (c) netz98 GmbH, MIT license, see lib/OpenMage/Console/LICENSE-n98-magerun.txt
 */
#[AsCommand(name: 'dev:phpstorm:meta', description: 'Generate the PhpStorm metadata of the factory methods in .phpstorm.meta.php')]
final class MetaCommand extends AbstractCommand
{
    public const DIRECTORY = '.phpstorm.meta.php';

    /**
     * Static factories of each group, written to magento_<group>.meta.php
     *
     * @var array<string, list<array{0: string, 1: string}>>
     */
    private const STATIC_FACTORIES = [
        ClassMapBuilder::GROUP_BLOCKS => [['Mage', 'getBlockSingleton']],
        ClassMapBuilder::GROUP_HELPERS => [['Mage', 'helper']],
        ClassMapBuilder::GROUP_MODELS => [['Mage', 'getModel'], ['Mage', 'getSingleton']],
        ClassMapBuilder::GROUP_RESOURCE_MODELS => [['Mage', 'getResourceModel'], ['Mage', 'getResourceSingleton']],
        ClassMapBuilder::GROUP_RESOURCE_HELPERS => [['Mage', 'getResourceHelper']],
    ];

    /**
     * Instance methods taking a class alias, written to magento_<group>_methods.meta.php when they exist
     *
     * @var array<string, list<array{0: string, 1: string}>>
     */
    private const METHOD_FACTORIES = [
        ClassMapBuilder::GROUP_BLOCKS => [
            ['Mage_Core_Model_Layout', 'createBlock'],
        ],
        ClassMapBuilder::GROUP_HELPERS => [
            ['Mage_Admin_Model_User', '_getHelper'],
            ['Mage_Adminhtml_Controller_Rss_Abstract', '_getHelper'],
            ['Mage_Adminhtml_Tax_RuleController', '_getHelperModel'],
            ['Mage_Api_Model_User', '_getHelper'],
            ['Mage_Bundle_Model_Product_Price', '_getHelperData'],
            ['Mage_Core_Block_Abstract', 'helper'],
            ['Mage_Core_Model_App', 'getHelper'],
            ['Mage_Core_Model_Factory', 'getHelper'],
            ['Mage_Core_Model_Layout', 'helper'],
            ['Mage_Customer_AccountController', '_getHelper'],
            ['Mage_Customer_Model_Customer', '_getHelper'],
            ['Mage_ImportExport_Model_Import_Entity_Product', 'getHelper'],
            ['Mage_Rss_Controller_Abstract', '_getHelper'],
            ['Mage_SalesRule_Model_Validator', '_getHelper'],
            ['Mage_Weee_Helper_Data', '_getHelper'],
            ['Mage_Weee_Model_Config_Source_Fpt_Tax', '_getHelper'],
        ],
        ClassMapBuilder::GROUP_MODELS => [
            ['Mage_Adminhtml_Tax_RuleController', '_getSingletonModel'],
            ['Mage_Catalog_Block_Product_Abstract', '_getSingletonModel'],
            ['Mage_Checkout_Helper_Cart', '_getSingletonModel'],
            ['Mage_Core_Model_Factory', 'getModel'],
            ['Mage_Core_Model_Factory', 'getSingleton'],
            ['Mage_Customer_AccountController', '_getModel'],
            ['Mage_SalesRule_Model_Validator', '_getSingleton'],
            ['Mage_Shipping_Model_Carrier_Tablerate', '_getModel'],
            ['Mage_Wishlist_Helper_Data', '_getSingletonModel'],
        ],
        ClassMapBuilder::GROUP_RESOURCE_MODELS => [
            ['Mage_Core_Model_Factory', 'getResourceModel'],
        ],
    ];

    #[Override]
    protected function configure(): void
    {
        $this
            ->addOption('dir', null, InputOption::VALUE_REQUIRED, 'Directory to write the files to, instead of .phpstorm.meta.php in the OpenMage root')
            ->addOption('stdout', null, InputOption::VALUE_NONE, 'Print the files instead of writing them')
            ->setHelp(<<<'HELP'
                Writes one file per factory group in the .phpstorm.meta.php directory of the OpenMage root,
                so that PhpStorm knows the class returned by Mage::getModel('catalog/product'), Mage::helper('core'),
                Mage::getResourceModel(), Mage::getBlockSingleton(), Mage::getResourceHelper() and similar methods.

                The aliases come from the classes found in app/code for the class prefixes of the configuration,
                and resolve to the class that the factory returns, rewrites included.
                The files are replaced, other files of the directory are kept; run the command again after installing or changing a module.
                HELP);
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $config = Mage::getConfig();
        if ($config === null) {
            throw new RuntimeException('The OpenMage configuration is not loaded.');
        }

        $builder = new ClassMapBuilder($config, Mage::getBaseDir('code'));
        $files = [];
        foreach (ClassMapBuilder::GROUPS as $group) {
            $classes = $builder->build($group);
            $fileGroup = str_replace(' ', '_', $group);
            $files['magento_' . $fileGroup . '.meta.php'] = $this->render(self::STATIC_FACTORIES[$group], $classes);

            $methods = array_values(array_filter(
                self::METHOD_FACTORIES[$group] ?? [],
                static fn(array $method): bool => method_exists($method[0], $method[1]),
            ));
            if ($methods !== []) {
                $files['magento_' . $fileGroup . '_methods.meta.php'] = $this->render($methods, $classes);
            }
        }

        if ($input->getOption('stdout') === true) {
            foreach ($files as $content) {
                $output->writeln($content, OutputInterface::OUTPUT_RAW);
            }

            return Command::SUCCESS;
        }

        $dir = $input->getOption('dir');
        $directory = is_string($dir) && $dir !== '' ? rtrim($dir, '/\\') : Mage::getBaseDir() . DIRECTORY_SEPARATOR . self::DIRECTORY;
        if (!is_dir($directory) && !mkdir($directory, 0o777, true) && !is_dir($directory)) {
            throw new RuntimeException(sprintf('Cannot create the directory "%s".', $directory));
        }

        foreach ($files as $name => $content) {
            if (file_put_contents($directory . DIRECTORY_SEPARATOR . $name, $content) === false) {
                throw new RuntimeException(sprintf('Cannot write the file "%s".', $directory . DIRECTORY_SEPARATOR . $name));
            }

            $output->writeln(sprintf('<info>%s</info> generated', $directory . DIRECTORY_SEPARATOR . $name));
        }

        return Command::SUCCESS;
    }

    /**
     * @param list<array{0: string, 1: string}> $methods
     * @param array<string, string>             $classes
     */
    private function render(array $methods, array $classes): string
    {
        $map = '';
        foreach ($classes as $alias => $class) {
            if (preg_match('/^[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*$/', $class) === 1) {
                $map .= sprintf("            '%s' => \\%s::class,\n", $alias, $class);
            }
        }

        $content = "<?php\nnamespace PHPSTORM_META {\n";
        foreach ($methods as $method) {
            $content .= sprintf("    override( \\%s::%s(0),\n        map( [\n%s        ])\n    );\n", $method[0], $method[1], $map);
        }

        return $content . '}';
    }
}
