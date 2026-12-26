<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Base;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Iterator;
use Composer\InstalledVersions;
use PHPUnit\Framework\TestCase;

/**
 * Composer dependencies must not be reachable or runnable over the web
 */
final class VendorWebAccessTest extends TestCase
{
    private const ZF1_PACKAGE = 'shardj/zf1-future';

    #[Group('Base')]
    public function testHtaccessDeniesOnlyExistingComposerFiles(): void
    {
        [$htaccess, $rule, , $flags] = $this->vendorRewriteRule();

        self::assertContains('R=404', $flags);
        self::assertContains('L', $flags);
        self::assertContains('NC', $flags);

        $conditions = [];
        $lines = explode("\n", substr($htaccess, 0, (int) strpos($htaccess, $rule)));
        array_pop($lines);
        while (($line = trim((string) array_pop($lines))) !== '' && str_starts_with($line, 'RewriteCond')) {
            array_unshift($conditions, (string) preg_replace('/\s+/', ' ', $line));
        }

        self::assertSame([
            'RewriteCond %{REQUEST_FILENAME} -f [OR]',
            'RewriteCond %{REQUEST_FILENAME} -d [OR]',
            'RewriteCond %{REQUEST_FILENAME} -l',
        ], $conditions, 'The vendor/ rule must apply only to files, directories and links that exist');

        $rewriteBlock = strpos($htaccess, '<IfModule mod_rewrite.c>');
        $frontController = strpos($htaccess, 'RewriteRule .* index.php');
        $position = strpos($htaccess, $rule);
        self::assertIsInt($rewriteBlock);
        self::assertIsInt($frontController);
        self::assertGreaterThan($rewriteBlock, $position);
        self::assertLessThan($frontController, $position);
    }

    #[Group('Base')]
    #[DataProvider('provideHtaccessPaths')]
    public function testHtaccessRuleMatchesComposerDirectories(string $path, bool $expectedMatch): void
    {
        [, , $pattern] = $this->vendorRewriteRule();

        self::assertSame($expectedMatch, preg_match('#' . $pattern . '#i', $path) === 1);
    }

    /**
     * @return Iterator<string, array{string, bool}>
     */
    public static function provideHtaccessPaths(): Iterator
    {
        yield 'vendor directory' => ['vendor', true];
        yield 'vendor directory with slash' => ['vendor/', true];
        yield 'vendor PHP file' => ['vendor/shardj/zf1-future/bin/zf.php', true];
        yield 'vendor upper case' => ['VENDOR/autoload.php', true];
        yield 'vendor-bin PHP file' => ['vendor-bin/vendor-patches/vendor/autoload.php', true];
        yield 'URL key starting with vendor' => ['vendor.html', false];
        yield 'directory starting with vendor' => ['vendors/list', false];
        yield 'vendor below another path' => ['catalog/vendor/view', false];
    }

    #[Group('Base')]
    #[DataProvider('provideZendToolScripts')]
    public function testZendToolScriptsRefuseWebRequests(string $script, string $query): void
    {
        $binDir = $this->zendToolBinDir();
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        self::assertIsResource($socket);
        $address = (string) stream_socket_get_name($socket, false);
        fclose($socket);

        $server = proc_open(
            [PHP_BINARY, '-d', 'register_argc_argv=1', '-S', $address, '-t', $binDir],
            [0 => ['pipe', 'r'], 1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
            $pipes,
            $binDir,
        );
        self::assertIsResource($server);

        try {
            $response = $this->httpGet('http://' . $address . '/' . $script . '?' . $query);
        } finally {
            proc_terminate($server);
            proc_close($server);
        }

        self::assertNotNull($response, 'The PHP built-in web server did not answer');
        [$status, $body] = $response;
        self::assertSame(403, $status, $body);
        self::assertSame('This script can only be run from the command line.', trim($body));
    }

    /**
     * @return Iterator<string, array{string, string}>
     */
    public static function provideZendToolScripts(): Iterator
    {
        yield 'zf.php' => ['zf.php', 'show+version'];
        yield 'classmap_generator.php' => ['classmap_generator.php', '--help'];
    }

    #[Group('Base')]
    public function testZendToolStillRunsFromTheCommandLine(): void
    {
        $process = proc_open(
            [PHP_BINARY, $this->zendToolBinDir() . '/zf.php', 'show', 'version'],
            [1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        self::assertIsResource($process);
        $stdout = (string) stream_get_contents($pipes[1]);
        fclose($pipes[1]);
        fclose($pipes[2]);

        self::assertSame(0, proc_close($process));
        self::assertStringContainsString('Zend Framework Version', $stdout);
    }

    /**
     * @return array{string, string, string, list<string>} .htaccess content, rule line, pattern and flags
     */
    private function vendorRewriteRule(): array
    {
        $htaccess = (string) file_get_contents(dirname(__DIR__, 3) . '/.htaccess');
        self::assertSame(1, preg_match(
            '/^\s*RewriteRule\s+(\S*vendor\S*)\s+-\s+\[([^\]]+)\]\s*$/m',
            $htaccess,
            $match,
        ), 'The root .htaccess has no rule for vendor/');

        return [$htaccess, trim($match[0]), $match[1], explode(',', $match[2])];
    }

    private function zendToolBinDir(): string
    {
        if (!InstalledVersions::isInstalled(self::ZF1_PACKAGE)) {
            self::markTestSkipped(self::ZF1_PACKAGE . ' is not installed.');
        }

        $binDir = InstalledVersions::getInstallPath(self::ZF1_PACKAGE) . '/bin';
        self::assertDirectoryExists($binDir);

        return (string) realpath($binDir);
    }

    /**
     * @return null|array{int, string} Status code and body, or null if the server never answered
     */
    private function httpGet(string $url): ?array
    {
        $context = stream_context_create(['http' => ['ignore_errors' => true, 'timeout' => 5]]);
        for ($attempt = 0; $attempt < 50; $attempt++) {
            $stream = @fopen($url, 'r', false, $context);
            if ($stream !== false) {
                $headers = (array) (stream_get_meta_data($stream)['wrapper_data'] ?? []);
                $body = (string) stream_get_contents($stream);
                fclose($stream);
                preg_match('#^HTTP/\S+\s+(\d{3})#', (string) ($headers[0] ?? ''), $statusMatch);

                return [(int) ($statusMatch[1] ?? 0), $body];
            }

            usleep(100000);
        }

        return null;
    }
}
