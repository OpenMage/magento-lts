<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Media;

use Mage;
use Mage_Catalog_Model_Product_Image;
use Mage_ConfigurableSwatches_Helper_Productimg;
use Mage_Core_Model_App_Area;
use Mage_Core_Model_Design_Package;
use OpenMage\Console\Command\AbstractCommand;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'media:cache:clean', description: 'Clean the product image, JavaScript/CSS and swatch caches of the media directory')]
final class CacheCleanCommand extends AbstractCommand
{
    protected ?string $eventArea = Mage_Core_Model_App_Area::AREA_ADMINHTML;

    #[Override]
    protected function configure(): void
    {
        $this
            ->addOption('images', null, InputOption::VALUE_NONE, 'Clean the resized product images')
            ->addOption('jscss', null, InputOption::VALUE_NONE, 'Clean the merged JavaScript and CSS files')
            ->addOption('swatches', null, InputOption::VALUE_NONE, 'Clean the resized configurable swatch images')
            ->setHelp('Cleans the caches of the media directory, as the buttons "Flush Catalog Images Cache",'
                . ' "Flush JavaScript/CSS Cache" and "Flush Swatch Images Cache" of the admin cache management do.' . PHP_EOL
                . 'Without option, all three are cleaned; each option limits the command to its cache.');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $selected = array_filter(
            ['images' => true, 'jscss' => true, 'swatches' => true],
            static fn(string $option): bool => $input->getOption($option) === true,
            ARRAY_FILTER_USE_KEY,
        );
        $all = $selected === [];

        if ($all || isset($selected['images'])) {
            /** @var Mage_Catalog_Model_Product_Image $image */
            $image = Mage::getModel('catalog/product_image');
            $image->clearCache();
            Mage::dispatchEvent('clean_catalog_images_cache_after');
            $output->writeln('<info>Product image cache cleaned</info>');
        }

        $result = Command::SUCCESS;
        if ($all || isset($selected['jscss'])) {
            /** @var Mage_Core_Model_Design_Package $package */
            $package = Mage::getModel('core/design_package');
            if ($package->cleanMergedJsCss()) {
                Mage::dispatchEvent('clean_media_cache_after');
                $output->writeln('<info>JavaScript/CSS cache cleaned</info>');
            } else {
                $this->writeError($output, '<error>The JavaScript/CSS cache could not be cleaned: check the permissions of media/js and media/css.</error>');
                $result = Command::FAILURE;
            }
        }

        if ($all || isset($selected['swatches'])) {
            if (Mage::helper('core')->isModuleEnabled('Mage_ConfigurableSwatches')) {
                /** @var Mage_ConfigurableSwatches_Helper_Productimg $helper */
                $helper = Mage::helper('configurableswatches/productimg');
                $helper->clearSwatchesCache();
                Mage::dispatchEvent('clean_configurable_swatches_cache_after');
                $output->writeln('<info>Swatch image cache cleaned</info>');
            } elseif (!$all) {
                $this->writeError($output, '<error>The module Mage_ConfigurableSwatches is disabled.</error>');
                $result = Command::FAILURE;
            }
        }

        return $result;
    }
}
