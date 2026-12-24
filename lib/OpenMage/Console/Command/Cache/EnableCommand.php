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

#[AsCommand(name: 'cache:enable', description: 'Enable cache types, all of them when none is given')]
final class EnableCommand extends AbstractCacheStatusCommand
{
    #[Override]
    protected function configure(): void
    {
        parent::configure();

        $this->setHelp('Enables the given cache types, as the "Enable" mass action of the admin cache management does.');
    }

    #[Override]
    protected function getTargetStatus(): int
    {
        return 1;
    }
}
