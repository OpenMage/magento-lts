<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Dataflow\Model;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\DataProvider;
use Mage;
use Mage_Core_Exception;
use Mage_Dataflow_Model_Profile as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Dataflow\Model\ProfileTrait;
use ReflectionMethod;
use SimpleXMLElement;

final class ProfileTest extends OpenMageTest
{
    use ProfileTrait;

    /**
     * Values typed into the profile wizard reach the generated actions XML as data:
     * they can neither close their element or CDATA section nor add actions.
     *
     * @param array<string, mixed>  $profileData
     * @param array<string, string> $expectedVars var name => value of the first such var
     * @param array<string, string> $expectedMaps map name => mapped field
     */
    #[Group('Model')]
    #[DataProvider('provideParseGuiDataData')]
    public function testParseGuiDataEscapesWizardValues(array $profileData, int $expectedActions, array $expectedVars, array $expectedMaps): void
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('dataflow/profile');
        $subject->setData($profileData);

        $subject->_parseGuiData();

        $xml = new SimpleXMLElement('<profile>' . $subject->getActionsXml() . '</profile>');
        self::assertCount($expectedActions, $xml->action);
        foreach ($expectedVars as $name => $value) {
            $vars = $xml->xpath('//var[@name=' . $this->xpathLiteral($name) . ']');
            self::assertIsArray($vars);
            self::assertNotCount(0, $vars, "var $name missing");
            self::assertSame($value, (string) $vars[0]);
        }

        $maps = [];
        foreach ($xml->xpath('//map') ?? [] as $map) {
            $maps[(string) $map['name']] = (string) $map;
        }

        self::assertSame($expectedMaps, $maps);
    }

    /**
     * @param array<string, mixed> $profileData
     */
    #[Group('Model')]
    #[DataProvider('provideParseGuiDataInvalidData')]
    public function testParseGuiDataRejectsValuesTheWizardDoesNotOffer(array $profileData): void
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('dataflow/profile');
        $subject->setData($profileData);

        $this->expectException(Mage_Core_Exception::class);
        $subject->_parseGuiData();
    }

    /**
     * The wizard file name ends up in the Io adapter, so the same rules apply on save (GHSA-gc76-8qvx-h92g)
     */
    #[Group('Model')]
    public function testBeforeSaveRefusesWizardFileNameOutsidePath(): void
    {
        /** @var Subject $subject */
        $subject = Mage::getModel('dataflow/profile');
        $subject->setData([
            'entity_type' => 'product',
            'direction' => 'export',
            'gui_data' => [
                'file' => ['type' => 'file', 'path' => 'var/export', 'filename' => 'file:///tmp/export.csv'],
                'parse' => ['type' => 'csv'],
            ],
        ]);

        $this->expectException(Mage_Core_Exception::class);
        $this->expectExceptionMessage('must be a relative name below the configured path');

        $method = new ReflectionMethod(Subject::class, '_beforeSave');
        $method->invoke($subject);
    }

    private function xpathLiteral(string $value): string
    {
        return str_contains($value, "'") ? '"' . $value . '"' : "'" . $value . "'";
    }
}
