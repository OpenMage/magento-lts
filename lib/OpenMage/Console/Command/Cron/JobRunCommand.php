<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Cron;

use Mage;
use Mage_Core_Model_Config_Element;
use Mage_Cron_Model_Observer;
use Mage_Cron_Model_Schedule;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\QuestionHelper;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Throwable;
use Varien_Db_Adapter_Pdo_Mysql;

/**
 * Ported from the sys:cron:run command of n98-magerun (https://github.com/netz98/n98-magerun)
 *
 * n98-magerun: Copyright (c) netz98 GmbH, MIT license, see lib/OpenMage/Console/LICENSE-n98-magerun.txt
 */
#[AsCommand(name: 'cron:job:run', description: 'Run a cron job now, asks for it when none is given')]
final class JobRunCommand extends AbstractCronCommand
{
    #[Override]
    protected function configure(): void
    {
        $this
            ->addArgument('job_code', InputArgument::OPTIONAL, 'Code of the job, as cron:list prints it')
            ->setHelp('Runs the job at once, whatever its schedule, and records the run in the cron schedule as cron:run does.' . PHP_EOL
                . 'Without code, lists the jobs and reads a number or a code.' . PHP_EOL
                . 'Exits with an error when the job fails; cron:history shows its message.');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $jobs = $this->getJobs();

        $code = $input->getArgument('job_code');
        if (!is_string($code) || $code === '') {
            if (!$input->isInteractive()) {
                $this->writeError($output, '<error>No job code given; cron:list lists the jobs.</error>');

                return Command::FAILURE;
            }

            $code = $this->askForCode($input, $output, array_keys($jobs));
        }

        if (!isset($jobs[$code])) {
            $this->writeError($output, sprintf('<error>Unknown job code: %s; cron:list lists the jobs.</error>', $code));

            return Command::FAILURE;
        }

        return $this->runJob($output, $code, $jobs[$code]);
    }

    /**
     * Same checks, statuses and messages as Mage_Cron_Model_Observer::_processJob(), without its schedule window.
     */
    private function runJob(OutputInterface $output, string $code, Mage_Core_Model_Config_Element $job): int
    {
        $now = date(Varien_Db_Adapter_Pdo_Mysql::TIMESTAMP_FORMAT);
        /** @var Mage_Cron_Model_Schedule $schedule */
        $schedule = Mage::getModel('cron/schedule');
        $schedule
            ->setJobCode($code)
            ->setStatus(Mage_Cron_Model_Schedule::STATUS_RUNNING)
            ->setCreatedAt($now)
            ->setScheduledAt($now)
            ->setExecutedAt($now)
            ->save();

        $output->writeln(sprintf('<info>Run <comment>%s</comment></info>', $code));
        $error = 'the job flagged an error';
        try {
            $callback = $this->getCallback((string) $job->run->model);
            $callback($schedule);
            $schedule
                ->setStatus(Mage_Cron_Model_Schedule::STATUS_SUCCESS)
                ->setFinishedAt(date(Varien_Db_Adapter_Pdo_Mysql::TIMESTAMP_FORMAT));
        } catch (Throwable $throwable) {
            $error = $throwable->getMessage();
            $schedule
                ->setStatus(Mage_Cron_Model_Schedule::STATUS_ERROR)
                ->setMessages((string) $throwable);
        }

        if ($schedule->getIsError()) {
            $schedule->setStatus(Mage_Cron_Model_Schedule::STATUS_ERROR);
        }

        $schedule->save();

        if ($schedule->getStatus() === Mage_Cron_Model_Schedule::STATUS_ERROR) {
            $this->writeError($output, sprintf(
                '<error>Job %s failed (schedule %d): %s</error>',
                $code,
                (int) $schedule->getId(),
                $error,
            ));

            return Command::FAILURE;
        }

        $output->writeln(sprintf('<info>Job <comment>%s</comment> done</info>', $code));

        return Command::SUCCESS;
    }

    /**
     * @return callable(Mage_Cron_Model_Schedule): mixed
     */
    private function getCallback(string $runModel): callable
    {
        if (preg_match(Mage_Cron_Model_Observer::REGEX_RUN_MODEL, $runModel, $run) !== 1) {
            Mage::throwException(Mage::helper('cron')->__('Invalid model/method definition, expecting "model/class::method".'));
        }

        $model = Mage::getModel($run[1]);
        if ($model === false || !method_exists($model, $run[2])) {
            Mage::throwException(Mage::helper('cron')->__('Invalid callback: %s::%s does not exist', $run[1], $run[2]));
        }

        /** @var callable(Mage_Cron_Model_Schedule): mixed $callback */
        $callback = [$model, $run[2]];

        return $callback;
    }

    /**
     * @param list<string> $codes
     */
    private function askForCode(InputInterface $input, OutputInterface $output, array $codes): string
    {
        $question = new ChoiceQuestion('<question>Please select a job, by number or code:</question> ', $codes);
        $question->setMaxAttempts(3);

        /** @var QuestionHelper $helper */
        $helper = $this->getHelper('question');
        /** @var string $answer */
        $answer = $helper->ask($input, $output, $question);

        return $answer;
    }
}
