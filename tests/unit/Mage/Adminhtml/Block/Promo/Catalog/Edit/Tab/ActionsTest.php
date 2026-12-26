<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Adminhtml\Block\Promo\Catalog\Edit\Tab;

use PHPUnit\Framework\Attributes\Group;
use Mage;
use Mage_Adminhtml_Block_Promo_Catalog_Edit_Tab_Actions as Subject;
use Mage_CatalogRule_Model_Rule;
use OpenMage\Tests\Unit\OpenMageTest;
use OpenMage\Tests\Unit\Traits\DataProvider\Mage\Adminhtml\Block\Promo\Catalog\Edit\Tab\ActionsTrait;
use ReflectionMethod;
use Varien_Data_Form_Element_Select;

final class ActionsTest extends OpenMageTest
{
    use ActionsTrait;

    private const REGISTRY_KEY = 'current_promo_catalog_rule';

    protected function tearDown(): void
    {
        Mage::unregister(self::REGISTRY_KEY);
        parent::tearDown();
    }

    /**
     * Both Apply selects offer exactly the price actions the rule model accepts
     */
    #[Group('Block')]
    public function testPriceActionOptionsComeFromTheRuleModel(): void
    {
        $operators = ['by_percent' => 'By Percentage', 'by_half' => 'By Half'];
        $rule = $this->getMockBuilder(Mage_CatalogRule_Model_Rule::class)
            ->onlyMethods(['getActionOperators'])
            ->getMock();
        $rule->method('getActionOperators')->willReturn($operators);
        Mage::unregister(self::REGISTRY_KEY);
        Mage::register(self::REGISTRY_KEY, $rule);

        $subject = new Subject();
        (new ReflectionMethod($subject, '_prepareForm'))->invoke($subject);

        foreach (['simple_action', 'sub_simple_action'] as $field) {
            $element = $subject->getForm()->getElement($field);
            self::assertInstanceOf(Varien_Data_Form_Element_Select::class, $element);
            self::assertSame($operators, $element->getOptions(), $field);
        }
    }
}
