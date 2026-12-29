<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Setup;

use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Exception\RuntimeException;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;

/**
 * Writes app/etc/local.xml from app/etc/local.xml.template, as the installer does
 *
 * Runs without the application, before local.xml exists.
 */
#[AsCommand(name: 'setup:config:generate', description: 'Generate app/etc/local.xml with the database connection and the encryption key')]
final class ConfigGenerateCommand extends Command
{
    /**
     * Options asked for when missing, with their question
     */
    private const REQUIRED_OPTIONS = [
        'db-host' => 'Database host, e.g. localhost or db:3306: ',
        'db-name' => 'Database name: ',
        'db-user' => 'Database user: ',
        'db-password' => 'Database password: ',
    ];

    private readonly string $etcDir;

    public function __construct(?string $etcDir = null)
    {
        $this->etcDir = $etcDir ?? BP . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'etc';

        parent::__construct();
    }

    #[Override]
    protected function configure(): void
    {
        $this
            ->addOption('db-host', null, InputOption::VALUE_REQUIRED, 'Database host, with the port or the socket if needed')
            ->addOption('db-name', null, InputOption::VALUE_REQUIRED, 'Database name')
            ->addOption('db-user', null, InputOption::VALUE_REQUIRED, 'Database user')
            ->addOption('db-password', null, InputOption::VALUE_REQUIRED, 'Database password, may be empty')
            ->addOption('db-prefix', null, InputOption::VALUE_REQUIRED, 'Table name prefix', '')
            ->addOption('session-save', null, InputOption::VALUE_REQUIRED, 'Session storage: files or db', 'files')
            ->addOption('admin-frontname', null, InputOption::VALUE_REQUIRED, 'Path of the admin URL', 'admin')
            ->addOption('key', null, InputOption::VALUE_REQUIRED, 'Encryption key; a new one is generated when none is given')
            ->addOption('force', null, InputOption::VALUE_NONE, 'Overwrite an existing app/etc/local.xml')
            ->setHelp('Writes app/etc/local.xml from app/etc/local.xml.template, with the values the installer writes.' . PHP_EOL
                . 'The database options are asked for when missing; with --no-interaction, the command fails instead.' . PHP_EOL
                . 'Give the --key of the database to connect to: values encrypted with another key cannot be read.' . PHP_EOL
                . 'Runs without application and without database; the database is not checked.');
    }

    /**
     * Checked before the questions of interact()
     */
    #[Override]
    protected function initialize(InputInterface $input, OutputInterface $output): void
    {
        $file = $this->getLocalXmlFile();
        if (file_exists($file) && $input->getOption('force') !== true) {
            throw new RuntimeException(sprintf('%s already exists; use --force to overwrite it.', $file));
        }
    }

    #[Override]
    protected function interact(InputInterface $input, OutputInterface $output): void
    {
        $helper = $this->getHelper('question');
        if (!$helper instanceof QuestionHelper) {
            return;
        }

        foreach (self::REQUIRED_OPTIONS as $option => $text) {
            if ($input->getOption($option) !== null) {
                continue;
            }

            $question = new Question($text, '');
            if ($option === 'db-password') {
                $question->setHidden(true)->setHiddenFallback(false);
            }

            $input->setOption($option, $helper->ask($input, $output, $question));
        }
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $file = $this->getLocalXmlFile();
        $values = $this->getValues($input);
        $keyGenerated = !is_string($input->getOption('key')) || $input->getOption('key') === '';

        $template = $this->etcDir . DIRECTORY_SEPARATOR . 'local.xml.template';
        $content = is_readable($template) ? file_get_contents($template) : false;
        if ($content === false) {
            throw new RuntimeException(sprintf('Cannot read the template %s.', $template));
        }

        // Mage_Install_Model_Installer_Config writes every value as CDATA.
        foreach ($values as $name => $value) {
            $content = str_replace('{{' . $name . '}}', '<![CDATA[' . $value . ']]>', $content);
        }

        if (file_put_contents($file, $content, LOCK_EX) === false) {
            throw new RuntimeException(sprintf('Cannot write %s.', $file));
        }

        $output->writeln(sprintf('<info>%s written</info>', $file));
        if ($keyGenerated) {
            $output->writeln('A new encryption key was generated: values encrypted with another key cannot be read.');
        }

        return Command::SUCCESS;
    }

    private function getLocalXmlFile(): string
    {
        return $this->etcDir . DIRECTORY_SEPARATOR . 'local.xml';
    }

    /**
     * Values of the template placeholders; the database model, type and init statements are those of the installer
     *
     * @return array<string, string>
     */
    private function getValues(InputInterface $input): array
    {
        $missing = [];
        foreach (array_keys(self::REQUIRED_OPTIONS) as $option) {
            $value = $input->getOption($option);
            if (!is_string($value) || ($value === '' && $option !== 'db-password')) {
                $missing[] = '--' . $option;
            }
        }

        if ($missing !== []) {
            throw new RuntimeException(sprintf('Missing value for: %s.', implode(', ', $missing)));
        }

        $sessionSave = (string) $input->getOption('session-save');
        if (!in_array($sessionSave, ['files', 'db'], true)) {
            throw new RuntimeException(sprintf('Invalid --session-save "%s": expected files or db.', $sessionSave));
        }

        $adminFrontname = (string) $input->getOption('admin-frontname');
        if (preg_match('/^[a-z]+[a-z0-9_]+$/i', $adminFrontname) !== 1) {
            throw new RuntimeException(sprintf(
                'Invalid --admin-frontname "%s": letters, digits and underscores only, starting with a letter.',
                $adminFrontname,
            ));
        }

        $key = $input->getOption('key');
        $values = [
            'date' => gmdate('r'),
            'key' => is_string($key) && $key !== '' ? $key : bin2hex(random_bytes(16)),
            'db_prefix' => (string) $input->getOption('db-prefix'),
            'db_host' => (string) $input->getOption('db-host'),
            'db_user' => (string) $input->getOption('db-user'),
            'db_pass' => (string) $input->getOption('db-password'),
            'db_name' => (string) $input->getOption('db-name'),
            'db_init_statemants' => 'SET NAMES utf8',
            'db_model' => 'mysql4',
            'db_type' => 'pdo_mysql',
            'db_pdo_type' => '',
            'session_save' => $sessionSave,
            'admin_frontname' => $adminFrontname,
        ];

        foreach ($values as $name => $value) {
            if (str_contains($value, ']]>')) {
                throw new RuntimeException(sprintf('The value of %s cannot contain "]]>".', $name));
            }
        }

        return $values;
    }
}
