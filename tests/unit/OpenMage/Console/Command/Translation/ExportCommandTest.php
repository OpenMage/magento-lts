<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\OpenMage\Console\Command\Translation;

use InvalidArgumentException;
use Mage;
use Mage_Core_Model_Resource;
use Mage_Core_Model_Resource_Translate_String;
use OpenMage\Console\Application;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;

final class ExportCommandTest extends TestCase
{
    /**
     * Locale that no installation uses, so that the rows of the test are the only ones
     */
    private const LOCALE = 'zz_ZZ';

    private ?string $file = null;

    protected function setUp(): void
    {
        Mage::app();
        if (!Mage::isInstalled()) {
            self::markTestSkipped('Needs an installed OpenMage database.');
        }

        $this->deleteRows();
        /** @var Mage_Core_Model_Resource_Translate_String $resource */
        $resource = Mage::getResourceModel('core/translate_string');
        $resource->saveTranslate('Mage_Catalog::Add to Cart', 'Add "now"', self::LOCALE, 0);
        $resource->saveTranslate('Search', 'Find', self::LOCALE, 0);
        $resource->saveTranslate('Search', 'Find here', self::LOCALE, $this->storeId());
    }

    protected function tearDown(): void
    {
        if (Mage::isInstalled()) {
            $this->deleteRows();
        }

        if ($this->file !== null && is_file($this->file)) {
            unlink($this->file);
        }
    }

    public function testExportsTheSharedTranslationsSortedByString(): void
    {
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute(['locale' => self::LOCALE]));
        self::assertSame("\"Mage_Catalog::Add to Cart\",\"Add \"\"now\"\"\"\nSearch,Find\n", $tester->getDisplay());
    }

    public function testStoreViewReplacesTheSharedTranslationsByItsOwn(): void
    {
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute(['locale' => self::LOCALE, '--store-view' => 'default']));
        self::assertStringContainsString("Search,\"Find here\"\n", $tester->getDisplay());
        self::assertStringContainsString('Mage_Catalog::Add to Cart', $tester->getDisplay());
    }

    public function testFileArgumentWritesTheCsv(): void
    {
        $this->file = (string) tempnam(sys_get_temp_dir(), 'translation');
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute(['locale' => self::LOCALE, 'file' => $this->file]));
        self::assertStringContainsString('2 translations of zz_ZZ exported', $tester->getDisplay());
        self::assertSame("\"Mage_Catalog::Add to Cart\",\"Add \"\"now\"\"\"\nSearch,Find\n", file_get_contents($this->file));
    }

    public function testLocaleWithoutTranslationPrintsANotice(): void
    {
        $tester = $this->createTester();

        self::assertSame(Command::SUCCESS, $tester->execute(['locale' => 'zz_YY'], ['capture_stderr_separately' => true]));
        self::assertSame('', $tester->getDisplay());
        self::assertStringContainsString('No inline translation for locale zz_YY', $tester->getErrorOutput());
    }

    public function testInvalidLocaleIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Invalid locale "../fr"');

        $this->createTester()->execute(['locale' => '../fr']);
    }

    public function testUnknownStoreViewIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown store "no_such_store"');

        $this->createTester()->execute(['locale' => self::LOCALE, '--store-view' => 'no_such_store']);
    }

    private function storeId(): int
    {
        return (int) Mage::app()->getStore('default')->getId();
    }

    private function deleteRows(): void
    {
        /** @var Mage_Core_Model_Resource $resource */
        $resource = Mage::getSingleton('core/resource');
        $connection = $resource->getConnection('core_write');
        self::assertNotFalse($connection);
        $connection->delete(
            $resource->getTableName('core/translate'),
            ['locale IN (?)' => [self::LOCALE, 'zz_YY']],
        );
    }

    private function createTester(): CommandTester
    {
        return new CommandTester(Application::create()->find('translation:export'));
    }
}
