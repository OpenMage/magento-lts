<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Translation;

use InvalidArgumentException;
use Mage;
use Mage_Core_Exception;
use Mage_Core_Model_App;
use Mage_Core_Model_Resource_Translate;
use Mage_Core_Model_Store;
use OpenMage\Console\Command\AbstractCommand;
use Override;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Ported from the dev:translate:export command of n98-magerun (https://github.com/netz98/n98-magerun)
 *
 * n98-magerun: Copyright (c) netz98 GmbH, MIT license, see lib/OpenMage/Console/LICENSE-n98-magerun.txt
 */
#[AsCommand(name: 'translation:export', description: 'Export the inline translations of a locale as CSV')]
final class ExportCommand extends AbstractCommand
{
    #[Override]
    protected function configure(): void
    {
        $this
            ->addArgument('locale', InputArgument::REQUIRED, 'Locale code, e.g. fr_FR')
            ->addArgument('file', InputArgument::OPTIONAL, 'CSV file to write; without it, the CSV is printed')
            ->addOption('store-view', null, InputOption::VALUE_REQUIRED, 'Store view code or ID whose translations are exported')
            ->setHelp(<<<'HELP'
                Exports the translations saved with the inline translation tool (table core_translate) in the format
                of the translation CSV files: one line per string, with the original string and its translation, without header.
                Strings saved with a module scope keep it, e.g. "Mage_Catalog::Add to Cart".

                Without <info>--store-view</info>, the translations shared by all store views (store ID 0) are exported.
                With a store view, the translations it shows are exported: the shared ones, replaced by its own where it has them.
                Lines are sorted by string. An existing file is overwritten.
                HELP);
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $locale = (string) $input->getArgument('locale');
        if (preg_match('/^[a-z]{2,3}(_[A-Za-z]{2,4})*$/', $locale) !== 1) {
            throw new InvalidArgumentException(sprintf('Invalid locale "%s", expected a code such as fr_FR.', $locale));
        }

        $storeView = $input->getOption('store-view');
        $storeId = $storeView === null ? Mage_Core_Model_App::ADMIN_STORE_ID : $this->resolveStoreId((string) (is_scalar($storeView) ? $storeView : ''));

        /** @var Mage_Core_Model_Resource_Translate $resource */
        $resource = Mage::getResourceSingleton('core/translate');
        /** @var array<string, string> $translations */
        $translations = $resource->getTranslationArray($storeId, $locale);
        ksort($translations, SORT_STRING);

        $file = $input->getArgument('file');
        $csv = $this->toCsv($translations);
        if (is_string($file) && $file !== '') {
            if (file_put_contents($file, $csv) === false) {
                throw new RuntimeException(sprintf('Cannot write the file "%s".', $file));
            }

            $output->writeln(sprintf('<info>%d translations of %s exported to %s</info>', count($translations), $locale, $file));
        } else {
            $output->write($csv, false, OutputInterface::OUTPUT_RAW);
        }

        if ($translations === []) {
            $this->writeError($output, sprintf('<comment>No inline translation for locale %s.</comment>', $locale));
        }

        return Command::SUCCESS;
    }

    private function resolveStoreId(string $code): int
    {
        try {
            $store = Mage::app()->getStore(preg_match('/^\d+$/', $code) === 1 ? (int) $code : $code);
        } catch (Mage_Core_Exception) {
            $store = null;
        }

        if (!$store instanceof Mage_Core_Model_Store || $store->getId() === null) {
            throw new InvalidArgumentException(sprintf('Unknown store "%s".', $code));
        }

        return (int) $store->getId();
    }

    /**
     * @param array<string, string> $translations
     */
    private function toCsv(array $translations): string
    {
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new RuntimeException('Unable to open a temporary stream for the CSV output.');
        }

        // Same escape character as Varien_File_Csv, which reads the translation files
        foreach ($translations as $string => $translation) {
            fputcsv($stream, [(string) $string, $translation], ',', '"', '\\');
        }

        rewind($stream);
        $csv = (string) stream_get_contents($stream);
        fclose($stream);

        return $csv;
    }
}
