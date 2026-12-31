<?php

/**
 * @copyright  For copyright and license information, read the COPYING.txt file.
 * @link       /COPYING.txt
 * @license    Open Software License (OSL 3.0)
 * @package    OpenMage_Rector
 */

declare(strict_types=1);

namespace OpenMage\Rector\Migration\Varien\Object;

use Rector\BetterPhpDocParser\PhpDocInfo\PhpDocInfo;
use PhpParser\Comment\Doc;
use PhpParser\Modifiers;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Return_;
use PHPStan\PhpDocParser\Ast\PhpDoc\MethodTagValueNode;
use PHPStan\PhpDocParser\Ast\PhpDoc\PhpDocTagNode;
use PHPStan\PhpDocParser\Ast\Type\TypeNode;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Type\ObjectType;
use Rector\BetterPhpDocParser\PhpDocInfo\PhpDocInfoFactory;
use Rector\Comments\NodeDocBlock\DocBlockUpdater;
use Rector\Rector\AbstractRector;

final class MethodAnnotationToGetterRector extends AbstractRector
{
    private const EXCLUDED_METHODS = [
        'getCollection',
        'getResource',
    ];

    public function __construct(
        private readonly PhpDocInfoFactory $phpDocInfoFactory,
        private readonly DocBlockUpdater $docBlockUpdater,
        private readonly ReflectionProvider $reflectionProvider,
    ) {}

    /**
     * @return array<class-string<Node>>
     */
    public function getNodeTypes(): array
    {
        return [Class_::class];
    }

    /**
     * @param Class_ $node
     */
    public function refactor(Node $node): ?Node
    {
        // 1. Only process classes extending Varien_Object
        if (! $this->isObjectType($node, new ObjectType('Varien_Object'))) {
            return null;
        }

        $classReflection = $this->resolveClassReflection($node);
        if (!$classReflection instanceof ClassReflection) {
            return null;
        }

        // 2. Skip if getData() is overridden on this class or any intermediate parent class
        if ($this->isGetDataOverridden($node, $classReflection)) {
            return null;
        }

        $phpDocInfo = $this->phpDocInfoFactory->createFromNode($node);
        if (!$phpDocInfo instanceof PhpDocInfo) {
            return null;
        }

        $methodTagValueNodes = $phpDocInfo->getTagsByName('method');
        if ($methodTagValueNodes === []) {
            return null;
        }

        $hasChanged = false;

        foreach ($methodTagValueNodes as $phpDocTagNode) {
            $valueNode = $phpDocTagNode->value;
            if (! $valueNode instanceof MethodTagValueNode) {
                continue;
            }

            // 3. Only process non-static getters with no parameters (e.g. getMyVar())
            if ($valueNode->isStatic || $valueNode->parameters !== [] || ! str_starts_with($valueNode->methodName, 'get')) {
                continue;
            }

            $methodName = $valueNode->methodName;

            // 4. Skip excluded Magento methods
            if (in_array($methodName, self::EXCLUDED_METHODS, true)) {
                continue;
            }

            $rawKey = substr($methodName, 3);
            if ($rawKey === '') {
                continue;
            }

            // 5. Skip if the method already exists on this class or any parent class/trait
            if ($node->getMethod($methodName) !== null || $classReflection->hasNativeMethod($methodName)) {
                continue;
            }

            // 6. Convert CamelCase ("MyVar") -> snake_case ("my_var")
            $dataKey = $this->camelCaseToSnakeCase($rawKey);

            // 7. Build method with nullable @return docblock and no native type hint
            $classMethod = $this->createGetterMethod($methodName, $dataKey, $valueNode);
            $node->stmts[] = $classMethod;

            // 8. Remove the processed @method tag from the class docblock
            $this->removeTagFromPhpDoc($phpDocInfo->getPhpDocNode()->children, $phpDocTagNode);
            $hasChanged = true;
        }

        if (! $hasChanged) {
            return null;
        }

        $this->docBlockUpdater->updateRefactoredNodeWithPhpDocInfo($node);

        return $node;
    }

    private function resolveClassReflection(Class_ $node): ?ClassReflection
    {
        $className = (string) $this->getName($node);
        if ($className === '' || ! $this->reflectionProvider->hasClass($className)) {
            return null;
        }

        return $this->reflectionProvider->getClass($className);
    }

    private function isGetDataOverridden(Class_ $node, ClassReflection $classReflection): bool
    {
        // Fast check on the AST node itself
        if ($node->getMethod('getData') instanceof ClassMethod) {
            return true;
        }

        if (! $classReflection->hasNativeMethod('getData')) {
            return true;
        }

        // Ensure getData() comes directly from Varien_Object (not an intermediate parent class)
        $declaringClass = $classReflection->getNativeMethod('getData')->getDeclaringClass()->getName();

        return $declaringClass !== 'Varien_Object';
    }

    private function camelCaseToSnakeCase(string $input): string
    {
        return strtolower((string) preg_replace('/(?<!^)[A-Z]/', '_$0', $input));
    }

    private function createGetterMethod(string $methodName, string $dataKey, MethodTagValueNode $valueNode): ClassMethod
    {
        $methodCall = new MethodCall(
            new Variable('this'),
            new Identifier('getDataByKey'),
            [new Arg(new String_($dataKey))],
        );

        $classMethod = new ClassMethod(new Identifier($methodName));
        $classMethod->flags = Modifiers::PUBLIC;
        $classMethod->stmts = [new Return_($methodCall)];

        $returnTypeString = $this->resolveNullableDocReturnType($valueNode->returnType);
        $docBlock = "/**\n * @return {$returnTypeString}\n */";
        $classMethod->setDocComment(new Doc($docBlock));

        return $classMethod;
    }

    private function resolveNullableDocReturnType(?TypeNode $returnType): string
    {
        if (!$returnType instanceof TypeNode) {
            return 'mixed|null';
        }

        $typeString = trim((string) $returnType);
        if ($typeString === '') {
            return 'mixed|null';
        }

        // Convert shorthand "?string" to "string|null"
        if (str_starts_with($typeString, '?')) {
            return substr($typeString, 1) . '|null';
        }

        // Keep as-is only if "null" is already explicitly present
        if (preg_match('/(^|\|)null(\||$)/i', $typeString) === 1) {
            return $typeString;
        }

        return $typeString . '|null';
    }

    /**
     * @param array<int, Node> $children
     */
    private function removeTagFromPhpDoc(array &$children, PhpDocTagNode $targetTag): void
    {
        foreach ($children as $key => $child) {
            if ($child === $targetTag) {
                unset($children[$key]);
                break;
            }
        }
    }
}
