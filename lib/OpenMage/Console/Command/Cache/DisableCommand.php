<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Cache;

use Override;
use Symfony\Component\Console\Attribute\AsCommand;

#[AsCommand(name: 'cache:disable', description: 'Disable cache types, all of them when none is given')]
final class DisableCommand extends AbstractCacheStatusCommand
{
    #[Override]
    protected function configure(): void
    {
        parent::configure();

        $this->setHelp('Disables the given cache types and cleans their entries,'
            . ' as the "Disable" mass action of the admin cache management does.');
    }

    #[Override]
    protected function getTargetStatus(): int
    {
        return 0;
    }
}
