<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Traits;

use PHPUnit\Framework\Attributes\After;

/**
 * For test classes with tests that run in a separate process and call Mage::app() there
 */
trait SeparateProcessErrorHandlerTrait
{
    /**
     * In a separate process Mage::app() puts its error handler above PHPUnit's: take it off so PHPUnit restores its
     * own. Only there: in the main process the handler belongs to the whole run, and removing it lets the PHP
     * warnings that it logs fail later tests.
     */
    #[After]
    protected function removeMageErrorHandlerInSeparateProcess(): void
    {
        // PHPUnit defines this function in the script that runs a test in a separate process, and nowhere else
        if (!function_exists('__phpunit_run_isolated_test')) {
            return;
        }

        $handler = set_error_handler(static fn(): bool => false);
        restore_error_handler();
        if ($handler === 'mageCoreErrorHandler') {
            restore_error_handler();
        }
    }
}
