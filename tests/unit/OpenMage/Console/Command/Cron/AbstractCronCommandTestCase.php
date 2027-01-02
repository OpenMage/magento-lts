<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Cron;

use Mage;
use Mage_Core_Model_Config;
use Mage_Core_Model_Config_Element;
use OpenMage\Console\Application;
use OpenMage\Tests\Unit\OpenMage\Console\Command\Cron\Fixtures\RecordingJob;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;
use Varien_Db_Adapter_Interface;

/**
 * Declares a test cron job backed by RecordingJob and removes it and its schedule rows afterwards
 */
abstract class AbstractCronCommandTestCase extends TestCase
{
    public const JOB_CODE = 'openmage_console_test';

    public const MODEL_GROUP = 'openmageconsoletest';

    protected function setUp(): void
    {
        Mage::app();
        RecordingJob::$runs = [];
        $this->getConfig()->setNode('global/models/' . self::MODEL_GROUP . '/rewrite/job', RecordingJob::class);
        $this->declareJob('run');
        $this->deleteSchedules();
    }

    protected function tearDown(): void
    {
        $this->deleteSchedules();
        $this->removeNode('crontab/jobs', self::JOB_CODE);
        $this->removeNode('global/models', self::MODEL_GROUP);
    }

    protected function declareJob(string $method, string $cronExpr = '*/5 * * * *'): void
    {
        $path = 'crontab/jobs/' . self::JOB_CODE;
        $this->getConfig()->setNode($path . '/schedule/cron_expr', $cronExpr);
        $this->getConfig()->setNode($path . '/run/model', self::MODEL_GROUP . '/job::' . $method);
    }

    protected function createTester(string $name): CommandTester
    {
        return new CommandTester(Application::create()->find($name));
    }

    protected function getConfig(): Mage_Core_Model_Config
    {
        $config = Mage::getConfig();
        self::assertInstanceOf(Mage_Core_Model_Config::class, $config);

        return $config;
    }

    /**
     * @param array<string, string> $data
     */
    protected function insertSchedule(array $data): void
    {
        $this->getConnection()->insert($this->getScheduleTable(), ['job_code' => self::JOB_CODE] + $data);
    }

    /**
     * @return list<array<string, null|string>>
     */
    protected function fetchSchedules(): array
    {
        $connection = $this->getConnection();
        /** @var list<array<string, null|string>> $rows */
        $rows = $connection->fetchAll(
            $connection->select()
                ->from($this->getScheduleTable())
                ->where('job_code = ?', self::JOB_CODE)
                ->order('schedule_id'),
        );

        return $rows;
    }

    private function deleteSchedules(): void
    {
        $this->getConnection()->delete($this->getScheduleTable(), ['job_code = ?' => self::JOB_CODE]);
    }

    private function removeNode(string $parentPath, string $name): void
    {
        $parent = $this->getConfig()->getNode($parentPath);
        if ($parent instanceof Mage_Core_Model_Config_Element) {
            unset($parent->{$name});
        }
    }

    private function getConnection(): Varien_Db_Adapter_Interface
    {
        $connection = Mage::getSingleton('core/resource')->getConnection('core_write');
        self::assertInstanceOf(Varien_Db_Adapter_Interface::class, $connection);

        return $connection;
    }

    private function getScheduleTable(): string
    {
        return Mage::getSingleton('core/resource')->getTableName('cron/schedule');
    }
}
