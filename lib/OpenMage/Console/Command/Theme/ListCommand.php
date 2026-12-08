<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Console
 */

declare(strict_types=1);

namespace OpenMage\Console\Command\Theme;

use InvalidArgumentException;
use Mage;
use Mage_Core_Model_App_Area;
use OpenMage\Console\Command\AbstractCommand;
use OpenMage\Console\Output\TableRenderer;
use Override;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Ported from the dev:theme:list command of n98-magerun (https://github.com/netz98/n98-magerun)
 *
 * n98-magerun: Copyright (c) netz98 GmbH, MIT license, see lib/OpenMage/Console/LICENSE-n98-magerun.txt
 */
#[AsCommand(name: 'theme:list', description: 'List the design packages and themes of app/design')]
final class ListCommand extends AbstractCommand
{
    public const AREAS = [Mage_Core_Model_App_Area::AREA_FRONTEND, Mage_Core_Model_App_Area::AREA_ADMINHTML];

    protected bool $requiresInstall = false;

    #[Override]
    protected function configure(): void
    {
        $this
            ->addOption('area', null, InputOption::VALUE_REQUIRED, 'Only list the themes of an area: ' . implode(', ', self::AREAS))
            ->addOption('format', null, InputOption::VALUE_REQUIRED, TableRenderer::OPTION_DESCRIPTION, 'table')
            ->setHelp('Lists the theme directories found under app/design/<area>/<package>, sorted by area, package and theme.');
    }

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $format = TableRenderer::checkFormat($input->getOption('format'));
        $areas = self::AREAS;
        $area = $input->getOption('area');
        if ($area !== null) {
            if (!in_array($area, self::AREAS, true)) {
                throw new InvalidArgumentException(sprintf(
                    'Unknown area "%s", expected one of: %s.',
                    is_scalar($area) ? (string) $area : get_debug_type($area),
                    implode(', ', self::AREAS),
                ));
            }

            $areas = [$area];
        }

        $rows = [];
        $designDir = Mage::getBaseDir('design');
        foreach ($areas as $areaCode) {
            foreach ($this->subdirectories($designDir . DS . $areaCode) as $package) {
                foreach ($this->subdirectories($designDir . DS . $areaCode . DS . $package) as $theme) {
                    $rows[] = [$areaCode, $package, $theme];
                }
            }
        }

        (new TableRenderer())->render($output, ['area', 'package', 'theme'], $rows, $format);

        return Command::SUCCESS;
    }

    /**
     * @return list<string>
     */
    private function subdirectories(string $directory): array
    {
        $names = [];
        $entries = is_dir($directory) ? scandir($directory) : false;
        foreach ($entries === false ? [] : $entries as $name) {
            if ($name[0] !== '.' && is_dir($directory . DS . $name)) {
                $names[] = $name;
            }
        }

        sort($names);

        return $names;
    }
}
