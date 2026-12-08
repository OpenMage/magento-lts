<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Media;

use Mage;
use OpenMage\Console\Application;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class CacheCleanCommandTest extends TestCase
{
    private const IMAGE = 'catalog/product/cache/openmage_console_test/image.jpg';

    private const JS = 'js/openmage_console_test.js';

    private const SWATCH = 'catalog/swatches/openmage_console_test/swatch.png';

    protected function setUp(): void
    {
        Mage::app();
        foreach ([self::IMAGE, self::JS, self::SWATCH] as $file) {
            $path = $this->getPath($file);
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0777, true);
            }

            file_put_contents($path, 'test');
        }
    }

    protected function tearDown(): void
    {
        foreach ([self::IMAGE, self::JS, self::SWATCH] as $file) {
            $path = $this->getPath($file);
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function testCleansTheThreeCachesWithoutOption(): void
    {
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute([]));
        self::assertFileDoesNotExist($this->getPath(self::IMAGE));
        self::assertFileDoesNotExist($this->getPath(self::JS));
        self::assertFileDoesNotExist($this->getPath(self::SWATCH));
        self::assertStringContainsString('Product image cache cleaned', $tester->getDisplay());
        self::assertStringContainsString('JavaScript/CSS cache cleaned', $tester->getDisplay());
        self::assertStringContainsString('Swatch image cache cleaned', $tester->getDisplay());
    }

    public function testImagesOptionCleansTheProductImagesOnly(): void
    {
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute(['--images' => true]));
        self::assertFileDoesNotExist($this->getPath(self::IMAGE));
        self::assertFileExists($this->getPath(self::JS));
        self::assertFileExists($this->getPath(self::SWATCH));
    }

    public function testOptionsCombine(): void
    {
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute(['--jscss' => true, '--swatches' => true]));
        self::assertFileExists($this->getPath(self::IMAGE));
        self::assertFileDoesNotExist($this->getPath(self::JS));
        self::assertFileDoesNotExist($this->getPath(self::SWATCH));
    }

    private function getPath(string $file): string
    {
        return Mage::getBaseDir('media') . DS . str_replace('/', DS, $file);
    }

    private function createTester(): CommandTester
    {
        return new CommandTester(Application::create()->find('media:cache:clean'));
    }
}
