<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Rector
 */

declare(strict_types=1);

namespace OpenMage\Rector\Migration\Varien\Object;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\ObjectType;
use Rector\Rector\AbstractRector;
use Varien_Object;

final class RenameGetDataToGetDataByKeyRector extends AbstractRector
{
    private const TARGET_CLASS = Varien_Object::class;
    private const OLD_METHOD = 'getData';
    private const NEW_METHOD = 'getDataByKey';

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [MethodCall::class];
    }

    /**
     * @param MethodCall $node
     */
    public function refactor(Node $node): ?Node
    {
        // 1. Check the caller is App\TargetClass or a subtype
        if (!$this->isObjectType($node->var, new ObjectType(self::TARGET_CLASS))) {
            return null;
        }

        // 2. Check the old method name
        if (!$this->isName($node->name, self::OLD_METHOD)) {
            return null;
        }

        // 3. Ensure the method is NOT overridden by a child class
        if ($this->isOverriddenInChildClass($node)) {
            return null;
        }

        // 4. Ensure exactly one standard argument (not unpacked/variadic) is passed
        $args = $node->getArgs();
        if (count($args) !== 1 || !$args[0] instanceof Arg || $args[0]->unpack) {
            return null;
        }

        // 5. Verify the argument is a hardcoded literal string without '/'
        $argValue = $args[0]->value;
        if (!$argValue instanceof String_ || $argValue->value === '' || str_contains($argValue->value, '/')) {
            return null;
        }

        // 5. Verify the argument evaluates to a string via PHPStan
        #$argType = $this->getType($args[0]->value);
        #if (!$argType->isString()->yes()) {
        #    return null;
        #}

        // 6. Rename the method
        $node->name = new Identifier(self::NEW_METHOD);

        return $node;
    }

    private function isOverriddenInChildClass(MethodCall $node): bool
    {
        $callerType = $this->getType($node->var);
        $classReflections = $callerType->getObjectClassReflections();

        if ($classReflections === []) {
            return true;
        }

        foreach ($classReflections as $classReflection) {
            if (! $this->isDeclaredDirectlyOnTargetClass($classReflection)) {
                return true;
            }
        }

        return false;
    }

    private function isDeclaredDirectlyOnTargetClass(ClassReflection $classReflection): bool
    {
        if (! $classReflection->hasNativeMethod(self::OLD_METHOD)) {
            return false;
        }

        $methodReflection = $classReflection->getNativeMethod(self::OLD_METHOD);

        return $methodReflection->getDeclaringClass()->getName() === self::TARGET_CLASS;
    }
}
