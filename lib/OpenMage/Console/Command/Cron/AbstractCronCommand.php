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
use Mage_Core_Model_App;
use Mage_Core_Model_Config_Element;
use OpenMage\Console\Command\AbstractCommand;
use Override;

/**
 * Starts the application as cron.php does: admin store, crontab event area, no session id in URLs
 */
abstract class AbstractCronCommand extends AbstractCommand
{
    protected ?string $eventArea = 'crontab';

    /**
     * Without rewrites, store URLs carry the name of the running script: custom_entry_point makes them use index.php.
     */
    #[Override]
    protected function initApp(string $store): Mage_Core_Model_App
    {
        if (Mage::registry('custom_entry_point') === null) {
            Mage::register('custom_entry_point', true);
        }

        $app = parent::initApp($store);
        $app->setUseSessionInUrl(false);

        return $app;
    }

    /**
     * Jobs keyed by code and sorted by code; as in Mage_Cron_Model_Observer::dispatch(), a job of crontab/jobs
     * without <run> takes the one of default/crontab/jobs
     *
     * @return array<string, Mage_Core_Model_Config_Element>
     */
    protected function getJobs(): array
    {
        $jobs = [];
        foreach (['default/crontab/jobs', 'crontab/jobs'] as $path) {
            $root = Mage::getConfig()?->getNode($path);
            if (!$root instanceof Mage_Core_Model_Config_Element) {
                continue;
            }

            /** @var Mage_Core_Model_Config_Element $job */
            foreach ($root->children() as $code => $job) {
                if (isset($job->run)) {
                    $jobs[$code] = $job;
                }
            }
        }

        ksort($jobs);

        return $jobs;
    }

    /**
     * Cron expression of a job: the value at <config_path> first, then <cron_expr>, as Mage_Cron_Model_Observer::_generateJobs() reads them
     */
    protected function getCronExpr(Mage_Core_Model_Config_Element $job): string
    {
        $cronExpr = '';
        if (isset($job->schedule->config_path)) {
            $cronExpr = (string) Mage::getStoreConfig((string) $job->schedule->config_path);
        }

        if ($cronExpr === '' && isset($job->schedule->cron_expr)) {
            $cronExpr = (string) $job->schedule->cron_expr;
        }

        return trim($cronExpr);
    }
}
