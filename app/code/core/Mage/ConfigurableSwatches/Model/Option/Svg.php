<?php

declare(strict_types=1);

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    Mage_ConfigurableSwatches
 */

class Mage_ConfigurableSwatches_Model_Option_Svg
{
    private const NS = 'http://www.w3.org/2000/svg';
    private const MAX_ELEMENTS = 1024;
    private const SHAPES = [
        'svg' => 'viewBox width height',
        'g' => '',
        'path' => 'd',
        'rect' => 'x y width height rx ry',
        'circle' => 'cx cy r',
        'ellipse' => 'cx cy rx ry',
        'line' => 'x1 y1 x2 y2',
        'polyline' => 'points',
        'polygon' => 'points',
    ];
    private const PRESENTATION = 'fill stroke fill-opacity stroke-opacity opacity stroke-width stroke-linecap stroke-linejoin fill-rule transform';

    /**
     * Rebuild a static SVG using only supported drawing elements and attribute values.
     * Malformed XML is handled below without exposing libxml warnings.
     *
     * @SuppressWarnings("PHPMD.ErrorControlOperator")
     */
    public function sanitize(string $input): string
    {
        $source = new DOMDocument();
        if ($input === '' || str_contains($input, "\0") || stripos($input, '<!DOCTYPE') !== false
            || !@$source->loadXML($input, LIBXML_NONET) || $source->doctype instanceof DOMDocumentType
            || $source->documentElement?->localName !== 'svg'
        ) {
            $this->invalidSvg();
        }

        $output = new DOMDocument('1.0', 'UTF-8');
        $count = 0;
        $output->appendChild($this->copyElement($source->documentElement, $output, $count, 0));
        $svg = $output->saveXML($output->documentElement);
        if ($svg === false) {
            $this->invalidSvg();
        }
        return $svg;
    }

    private function copyElement(DOMElement $element, DOMDocument $output, int &$count, int $depth): DOMElement
    {
        $name = $element->localName;
        if ($name === null || $element->namespaceURI !== self::NS || !isset(self::SHAPES[$name]) || ++$count > self::MAX_ELEMENTS
            || $depth > 32 || ($name === 'svg' && $depth > 0)
        ) {
            $this->invalidSvg();
        }

        $copy = $output->createElementNS(self::NS, $name);
        $allowed = explode(' ', trim(self::SHAPES[$name] . ' ' . self::PRESENTATION));
        foreach ($element->attributes as $attribute) {
            $value = trim($attribute->value);
            if ($attribute->namespaceURI !== null || !in_array($attribute->name, $allowed, true)
                || !$this->isValidValue($attribute->name, $value)
            ) {
                $this->invalidSvg();
            }
            if ($name === 'svg' && in_array($attribute->name, ['width', 'height'], true)) {
                $limit = str_ends_with($value, '%') ? 100 : Mage_ConfigurableSwatches_Model_Option_Image::MAX_SIDE;
                if ((float) $value <= 0 || (float) $value > $limit) {
                    $this->invalidSvg();
                }
            }
            $copy->setAttribute($attribute->name, $value);
        }

        foreach ($element->childNodes as $child) {
            if ($child instanceof DOMElement) {
                if ($name !== 'svg' && $name !== 'g') {
                    $this->invalidSvg();
                }
                $copy->appendChild($this->copyElement($child, $output, $count, $depth + 1));
            } elseif (!($child instanceof DOMComment) && !($child instanceof DOMText && trim($child->textContent) === '')) {
                $this->invalidSvg();
            }
        }
        return $copy;
    }

    private function isValidValue(string $name, string $value): bool
    {
        $pattern = match ($name) {
            'fill', 'stroke' => '/^(?:#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})|[a-z]+)$/iD',
            'd' => '/^[MmZzLlHhVvCcSsQqTtAa0-9+.,eE\s-]+$/D',
            'transform' => '/^(?:(?:matrix|translate|scale|rotate|skewX|skewY)\([0-9+.,eE\s-]+\)\s*)+$/D',
            'stroke-linecap' => '/^(?:butt|round|square)$/D',
            'stroke-linejoin' => '/^(?:miter|round|bevel)$/D',
            'fill-rule' => '/^(?:evenodd|nonzero)$/D',
            'viewBox', 'points' => '/^[0-9+.,eE\s-]+$/D',
            default => '/^[+-]?(?:\d+(?:\.\d*)?|\.\d+)(?:px|%)?$/D',
        };
        return preg_match($pattern, $value) === 1;
    }

    private function invalidSvg(): never
    {
        Mage::throwException(
            Mage::helper('configurableswatches')->__('Use a static SVG made of simple shapes and paths with inline drawing attributes.'),
        );
    }
}
