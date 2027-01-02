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
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Type\ObjectType;
use PHPStan\Type\TypeWithClassName;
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
        // 1. Check the old method name first (cheap AST check before type inference)
        if (!$this->isName($node->name, self::OLD_METHOD)) {
            return null;
        }

        // 2. Check the caller is Varien_Object or a subtype
        if (!$this->isObjectType($node->var, new ObjectType(self::TARGET_CLASS))) {
            return null;
        }

        // 3. Ensure the runtime implementation cannot be overridden by a subclass
        if ($this->isPotentiallyOverridden($node)) {
            return null;
        }

        // 4. Ensure exactly one standard argument (not unpacked/variadic) is passed
        $args = $node->getRawArgs();
        if (count($args) !== 1
            || !$args[0] instanceof Arg
            || $args[0]->unpack
            || ($args[0]->name instanceof Identifier && $args[0]->name->toString() !== 'key')
        ) {
            return null;
        }

        // 5. Verify the argument is a hardcoded literal string without '/'
        $argValue = $args[0]->value;
        if (!$argValue instanceof String_ || $argValue->value === '' || str_contains($argValue->value, '/')) {
            return null;
        }

        // 6. Rename the method
        $node->name = new Identifier(self::NEW_METHOD);

        return $node;
    }

    private function isPotentiallyOverridden(MethodCall $node): bool
    {
        $callerType = $this->getType($node->var);

        if (!$callerType instanceof TypeWithClassName) {
            return true;
        }

        $classReflection = $callerType->getClassReflection();
        if (!$classReflection instanceof ClassReflection) {
            return true;
        }

        // Only safe if the exact runtime class is guaranteed (direct `new` or `final` class)
        $isExactRuntimeClass = ($node->var instanceof New_ && $node->var->class instanceof Name)
            || $classReflection->isFinal();

        if (!$isExactRuntimeClass) {
            return true;
        }

        return !$this->isDeclaredDirectlyOnTargetClass($classReflection);
    }

    private function isDeclaredDirectlyOnTargetClass(ClassReflection $classReflection): bool
    {
        if (!$classReflection->hasNativeMethod(self::OLD_METHOD)) {
            return false;
        }

        $methodReflection = $classReflection->getNativeMethod(self::OLD_METHOD);

        return $methodReflection->getDeclaringClass()->getName() === self::TARGET_CLASS;
    }
}
