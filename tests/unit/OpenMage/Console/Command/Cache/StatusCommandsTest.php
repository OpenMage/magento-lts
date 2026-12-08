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
use Mage_Core_Model_Layout_Update;
use Mage_Core_Model_Resource_Cache;
use OpenMage\Console\Application;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * cache:enable and cache:disable; the options of core_cache_option are restored after each test
 */
final class StatusCommandsTest extends TestCase
{
    private const LAYOUT_ENTRY = 'openmage_console_test_layout';

    /**
     * @var array<string, int|string>
     */
    private array $savedOptions = [];

    protected function setUp(): void
    {
        Mage::app();
        $this->savedOptions = $this->getOptions();
        Mage::app()->saveCache('layout', self::LAYOUT_ENTRY, [Mage_Core_Model_Layout_Update::LAYOUT_GENERAL_CACHE_TAG]);
    }

    protected function tearDown(): void
    {
        $this->getResource()->saveAllOptions($this->savedOptions);
        Mage::app()->removeCache(self::LAYOUT_ENTRY);
    }

    public function testDisableSavesTheGivenTypesAndCleansThem(): void
    {
        $this->getResource()->saveAllOptions(['layout' => 1, 'block_html' => 1] + $this->savedOptions);
        $tester = $this->createTester('cache:disable');

        self::assertSame(Command::SUCCESS, $tester->execute(['type' => ['layout']]));
        self::assertSame(0, (int) $this->getOptions()['layout']);
        self::assertSame(1, (int) $this->getOptions()['block_html']);
        self::assertFalse(Mage::app()->loadCache(self::LAYOUT_ENTRY));
        self::assertStringContainsString('layout disabled', $tester->getDisplay());
    }

    public function testEnableWithoutArgumentEnablesEveryType(): void
    {
        $this->getResource()->saveAllOptions(array_fill_keys(array_keys(Mage::app()->getCacheInstance()->getTypes()), 0));

        self::assertSame(Command::SUCCESS, $this->createTester('cache:enable')->execute([]));
        foreach (array_keys(Mage::app()->getCacheInstance()->getTypes()) as $type) {
            self::assertSame(1, (int) $this->getOptions()[$type], $type);
        }
    }

    public function testEnableReadsTheSavedOptionsNotThoseOfTheProcess(): void
    {
        $this->getResource()->saveAllOptions(['layout' => 0] + $this->savedOptions);
        $tester = $this->createTester('cache:enable');

        self::assertSame(Command::SUCCESS, $tester->execute(['type' => ['layout']]));
        self::assertSame(1, (int) $this->getOptions()['layout']);
        self::assertStringContainsString('layout enabled', $tester->getDisplay());
    }

    public function testAlreadyEnabledTypeIsReported(): void
    {
        $this->getResource()->saveAllOptions(['layout' => 1] + $this->savedOptions);
        $tester = $this->createTester('cache:enable');

        self::assertSame(Command::SUCCESS, $tester->execute(['type' => ['layout']]));
        self::assertStringContainsString('layout is already enabled', $tester->getDisplay());
    }

    public function testUnknownTypeFailsWithoutSaving(): void
    {
        $this->getResource()->saveAllOptions(['layout' => 1] + $this->savedOptions);
        $tester = $this->createTester('cache:disable');

        self::assertSame(Command::FAILURE, $tester->execute(['type' => ['layout', 'unknown_type']], ['capture_stderr_separately' => true]));
        self::assertStringContainsString('unknown_type', $tester->getErrorOutput());
        self::assertSame(1, (int) $this->getOptions()['layout']);
        self::assertSame('layout', Mage::app()->loadCache(self::LAYOUT_ENTRY));
    }

    /**
     * @return array<string, int|string>
     */
    private function getOptions(): array
    {
        $options = $this->getResource()->getAllOptions();
        self::assertIsArray($options);

        /** @var array<string, int|string> $options */
        return $options;
    }

    private function getResource(): Mage_Core_Model_Resource_Cache
    {
        /** @var Mage_Core_Model_Resource_Cache $resource */
        $resource = Mage::getResourceSingleton('core/cache');

        return $resource;
    }

    private function createTester(string $name): CommandTester
    {
        return new CommandTester(Application::create()->find($name));
    }
}
