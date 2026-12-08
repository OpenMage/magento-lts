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
use Mage_Core_Model_App;
use Mage_Core_Model_Store;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Ported from the dev:template-hints command of n98-magerun (https://github.com/netz98/n98-magerun)
 *
 * n98-magerun: Copyright (c) netz98 GmbH, MIT license, see lib/OpenMage/Console/LICENSE-n98-magerun.txt
 */
#[AsCommand(name: 'dev:template-hints', description: 'Switch template path hints and block names on or off')]
final class TemplateHintsCommand extends AbstractToggleCommand
{
    #[Override]
    protected function configure(): void
    {
        parent::configure();

        $this->setHelp(<<<'HELP'
            Without <info>--on</info> or <info>--off</info>, switches the template path hints to the opposite of their current state.
            Block names are added to the hints and follow the same state.

            Without a store, the frontend hints of the default scope are changed.
            With a store view, the hints of that store view are changed.
            With the admin store (<info>admin</info> or <info>0</info>), the admin hints are changed.
            The block HTML cache is cleaned, so that cached blocks show or lose their hints.
            HELP);
    }

    #[Override]
    protected function label(): string
    {
        return 'Template hints';
    }

    #[Override]
    protected function paths(?Mage_Core_Model_Store $store): array
    {
        if ($store instanceof Mage_Core_Model_Store && (int) $store->getId() === Mage_Core_Model_App::ADMIN_STORE_ID) {
            return [
                Mage_Core_Block_Template::XML_PATH_DEBUG_TEMPLATE_HINTS_ADMIN,
                Mage_Core_Block_Template::XML_PATH_DEBUG_TEMPLATE_HINTS_BLOCKS_ADMIN,
            ];
        }

        return [
            Mage_Core_Block_Template::XML_PATH_DEBUG_TEMPLATE_HINTS,
            Mage_Core_Block_Template::XML_PATH_DEBUG_TEMPLATE_HINTS_BLOCKS,
        ];
    }

    #[Override]
    protected function cacheTypes(): array
    {
        return ['block_html'];
    }
}
