<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Theme;

use InvalidArgumentException;
use OpenMage\Console\Application;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class ListCommandTest extends TestCase
{
    public function testListsTheThemesOfBothAreas(): void
    {
        $rows = $this->executeJson([]);

        self::assertContains(['area' => 'frontend', 'package' => 'base', 'theme' => 'default'], $rows);
        self::assertContains(['area' => 'frontend', 'package' => 'rwd', 'theme' => 'default'], $rows);
        self::assertContains(['area' => 'adminhtml', 'package' => 'default', 'theme' => 'default'], $rows);
        self::assertNotContains('install', array_column($rows, 'area'));
    }

    public function testAreaOptionKeepsOneArea(): void
    {
        $areas = array_unique(array_column($this->executeJson(['--area' => 'adminhtml']), 'area'));

        self::assertSame(['adminhtml'], array_values($areas));
    }

    public function testUnknownAreaIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown area "install"');

        $this->createTester()->execute(['--area' => 'install']);
    }

    /**
     * @param  array<string, string>                                     $input
     * @return list<array{area: string, package: string, theme: string}>
     */
    private function executeJson(array $input): array
    {
        $tester = $this->createTester();
        self::assertSame(Command::SUCCESS, $tester->execute($input + ['--format' => 'json']));

        /** @var list<array{area: string, package: string, theme: string}> $rows */
        $rows = json_decode($tester->getDisplay(), true, 512, JSON_THROW_ON_ERROR);

        return $rows;
    }

    private function createTester(): CommandTester
    {
        return new CommandTester(Application::create()->find('theme:list'));
    }
}
