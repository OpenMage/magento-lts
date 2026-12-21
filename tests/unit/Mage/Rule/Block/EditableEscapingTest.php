<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Tests
 */

declare(strict_types=1);

namespace OpenMage\Tests\Unit\Mage\Rule\Block;

use Mage_Rule_Block_Editable as Subject;
use OpenMage\Tests\Unit\OpenMageTest;
use Varien_Data_Form;
use Varien_Data_Form_Element_Select;

/**
 * Product and address conditions show their attribute as text with the code in a hidden input. The code is a
 * stored value, so the rule editor must escape it, including codes stored before attributes were validated.
 */
final class EditableEscapingTest extends OpenMageTest
{
    private const PAYLOAD = 'x" onmouseover="alert(1)';

    public function testShowAsTextEscapesValue(): void
    {
        $element = new Varien_Data_Form_Element_Select([
            'name' => 'rule[conditions][1--1][attribute]',
            'value' => self::PAYLOAD,
            'value_name' => 'Subtotal',
            'show_as_text' => true,
        ]);
        $element->setId('conditions__1--1__attribute');
        $element->setForm(new Varien_Data_Form());

        $html = (new Subject())->render($element);

        self::assertStringContainsString('value="x&quot; onmouseover=&quot;alert(1)"', $html);
        self::assertStringNotContainsString(self::PAYLOAD, $html);
        self::assertStringContainsString('name="rule[conditions][1--1][attribute]"', $html);
    }

    public function testParamIdIsEscaped(): void
    {
        $element = new Varien_Data_Form_Element_Select([
            'name' => 'rule[conditions][1--1][operator]',
            'value' => '==',
            'value_name' => 'is',
            'param_id' => self::PAYLOAD,
            'values' => [['value' => '==', 'label' => 'is']],
        ]);
        $element->setId('conditions__1--1__operator');
        $element->setForm(new Varien_Data_Form());

        $html = (new Subject())->render($element);

        self::assertStringContainsString('id="x&quot; onmouseover=&quot;alert(1)"', $html);
        self::assertStringNotContainsString(self::PAYLOAD, $html);
    }
}
