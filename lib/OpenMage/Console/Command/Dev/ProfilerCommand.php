<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Dev;

use Mage_Core_Model_Store;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Ported from the dev:profiler command of n98-magerun (https://github.com/netz98/n98-magerun)
 *
 * n98-magerun: Copyright (c) netz98 GmbH, MIT license, see lib/OpenMage/Console/LICENSE-n98-magerun.txt
 */
#[AsCommand(name: 'dev:profiler', description: 'Switch the profiler output on or off')]
final class ProfilerCommand extends AbstractToggleCommand
{
    public const XML_PATH_PROFILER = 'dev/debug/profiler';

    #[Override]
    protected function configure(): void
    {
        parent::configure();

        $this->setHelp(<<<'HELP'
            Without <info>--on</info> or <info>--off</info>, switches the setting to the opposite of its current state.
            The setting shows the profiler block in the pages. Without a store, the default scope is changed.
            Its timers are only filled when Varien_Profiler::enable() runs, see index.php.
            HELP);
    }

    #[Override]
    protected function label(): string
    {
        return 'Profiler';
    }

    #[Override]
    protected function paths(?Mage_Core_Model_Store $store): array
    {
        return [self::XML_PATH_PROFILER];
    }

    #[Override]
    protected function enabledNotice(?Mage_Core_Model_Store $store): string
    {
        return '<comment>The timers stay empty until Varien_Profiler::enable() runs, see index.php.</comment>';
    }
}
