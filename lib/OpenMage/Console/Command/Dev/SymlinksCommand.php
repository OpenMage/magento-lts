<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Dev;

use Mage_Core_Block_Template;
use Mage_Core_Model_Store;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Ported from the dev:symlinks command of n98-magerun (https://github.com/netz98/n98-magerun)
 *
 * n98-magerun: Copyright (c) netz98 GmbH, MIT license, see lib/OpenMage/Console/LICENSE-n98-magerun.txt
 */
#[AsCommand(name: 'dev:symlinks', description: 'Allow or deny templates reached through symbolic links')]
final class SymlinksCommand extends AbstractToggleCommand
{
    protected bool $usesDeveloperIps = false;

    #[Override]
    protected function configure(): void
    {
        parent::configure();

        $this->setHelp(<<<'HELP'
            Without <info>--on</info> or <info>--off</info>, switches the setting to the opposite of its current state.
            When the setting is off, a template file whose real path is outside app/design is not rendered,
            as happens with modules installed as symbolic links.

            Without a store, the default scope is changed. The admin does not show this setting.
            Allowing symbolic links is not recommended in production.
            HELP);
    }

    #[Override]
    protected function label(): string
    {
        return 'Template symlinks';
    }

    #[Override]
    protected function paths(?Mage_Core_Model_Store $store): array
    {
        return [Mage_Core_Block_Template::XML_PATH_TEMPLATE_ALLOW_SYMLINK];
    }
}
