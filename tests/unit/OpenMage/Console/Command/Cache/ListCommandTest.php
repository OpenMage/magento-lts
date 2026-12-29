<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Cache;

use Mage;
use OpenMage\Console\Application;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class ListCommandTest extends TestCase
{
    protected function tearDown(): void
    {
        Mage::app()->getCacheInstance()->cleanType('layout');
    }

    public function testListsTheCacheTypesAsATable(): void
    {
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertMatchesRegularExpression('/code\s+\|\s+label\s+\|\s+status\s+\|\s+invalidated/', $tester->getDisplay());
        self::assertMatchesRegularExpression('/config\s+\|\s+Configuration\s+\|\s+(enabled|disabled)\s+\|/', $tester->getDisplay());
    }

    public function testMarksTheInvalidatedTypes(): void
    {
        Mage::app()->getCacheInstance()->invalidateType('layout');

        $rows = array_column($this->listAsJson(), null, 'code');

        self::assertSame(['code', 'label', 'status', 'invalidated'], array_keys($rows['config']));
        self::assertSame(Mage::app()->useCache('layout') === true ? 'yes' : 'no', $rows['layout']['invalidated']);
        self::assertSame('no', $rows['config']['invalidated']);
    }

    public function testListsEveryDeclaredType(): void
    {
        $codes = array_column($this->listAsJson(), 'code');

        self::assertSame(array_keys(Mage::app()->getCacheInstance()->getTypes()), $codes);
    }

    /**
     * @return list<array<string, string>>
     */
    private function listAsJson(): array
    {
        $tester = $this->createTester();
        self::assertSame(Command::SUCCESS, $tester->execute(['--format' => 'json']));

        /** @var list<array<string, string>> $rows */
        $rows = json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR);

        return $rows;
    }

    private function createTester(): CommandTester
    {
        return new CommandTester(Application::create()->find('cache:list'));
    }
}
