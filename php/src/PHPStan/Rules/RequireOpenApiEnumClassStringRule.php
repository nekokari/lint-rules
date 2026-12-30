<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Node>
 */
final readonly class RequireOpenApiEnumClassStringRule implements Rule
{
    private const string PROPERTY_CLASS = 'OpenApi\\Attributes\\Property';

    private const string SCHEMA_CLASS = 'OpenApi\\Attributes\\Schema';

    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {}

    public function getNodeType(): string
    {
        return Node::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $target = $this->resolveTarget($node, $scope);
        if ($target === null) {
            return [];
        }

        [$className, $args, $line] = $target;

        $enumArg = $this->findEnumArgument($args, $className);
        if (! $enumArg instanceof Arg) {
            return [];
        }

        $isClassString = $this->isClassStringFetch($enumArg->value);
        if ($isClassString) {
            $violation = $this->validateClassStringTarget($enumArg->value, $scope, $className);
            if ($violation instanceof IdentifierRuleError) {
                return [$violation];
            }

            return [];
        }

        $isAllowed = $this->isAllowedEnum($enumArg->value);
        if ($isAllowed) {
            return [];
        }

        $message = sprintf(
            '%s の enum には BackedEnum を参照する形式を指定してください。'
            .'`SomeEnum::class` または `[SomeEnum::Case->value]` の形式を使用し、文字列リテラルや変数は使わないでください。',
            $className,
        );

        return [
            RuleErrorBuilder::message($message)
                ->identifier('openApi.enumMustBeClassString')
                ->line($line)
                ->build(),
        ];
    }

    /**
     * @return array{string, list<Arg>, int}|null
     */
    private function resolveTarget(Node $node, Scope $scope): ?array
    {
        if ($node instanceof New_) {
            $classNode = $node->class;
            if (! $classNode instanceof Name) {
                return null;
            }
            $className = $scope->resolveName($classNode);
            $isTarget = $this->isTargetClass($className);
            if (! $isTarget) {
                return null;
            }
            $rawArgs = $node->getArgs();
            $args = array_values($rawArgs);
            $line = $node->getStartLine();

            return [$className, $args, $line];
        }

        if ($node instanceof Attribute) {
            $className = $scope->resolveName($node->name);
            $isTarget = $this->isTargetClass($className);
            if (! $isTarget) {
                return null;
            }
            $line = $node->getStartLine();

            return [$className, $node->args, $line];
        }

        return null;
    }

    private function isTargetClass(string $className): bool
    {
        return $className === self::PROPERTY_CLASS
            || $className === self::SCHEMA_CLASS;
    }

    private function validateClassStringTarget(Expr $expr, Scope $scope, string $className): ?IdentifierRuleError
    {
        if (! $expr instanceof ClassConstFetch) {
            return null;
        }

        $classNode = $expr->class;
        if (! $classNode instanceof Name) {
            return null;
        }

        $targetClassName = $scope->resolveName($classNode);
        $hasClass = $this->reflectionProvider->hasClass($targetClassName);
        if (! $hasClass) {
            return null;
        }

        $targetReflection = $this->reflectionProvider->getClass($targetClassName);
        $isEnum = $targetReflection->isEnum();
        if ($isEnum) {
            return null;
        }

        $message = sprintf(
            '%s の enum の class-string 参照先(%s)は enum である必要があります。'
                .'enum でないクラスは参照できないため、enum 定義を参照してください。',
            $className,
            $targetClassName,
        );
        $line = $expr->getStartLine();

        return RuleErrorBuilder::message($message)
            ->identifier('openApi.enumClassStringMustReferenceEnum')
            ->line($line)
            ->build();
    }

    /**
     * @param list<Arg> $args
     */
    private function findEnumArgument(array $args, string $className): ?Arg
    {
        $positionalNames = null;
        foreach ($args as $index => $arg) {
            $argName = $arg->name?->toString();
            if ($argName === null) {
                $positionalNames ??= $this->resolveConstructorParameterNames($className);
                $argName = $positionalNames[$index] ?? null;
            }
            if ($argName === 'enum') {
                return $arg;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    private function resolveConstructorParameterNames(string $className): array
    {
        $hasClass = $this->reflectionProvider->hasClass($className);
        if (! $hasClass) {
            return [];
        }

        $classReflection = $this->reflectionProvider->getClass($className);
        $hasConstructor = $classReflection->hasConstructor();
        if (! $hasConstructor) {
            return [];
        }

        $constructor = $classReflection->getConstructor();
        $variants = $constructor->getVariants();

        $names = [];
        foreach ($variants[0]->getParameters() as $parameter) {
            $names[] = $parameter->getName();
        }

        return $names;
    }

    private function isClassStringFetch(Expr $expr): bool
    {
        if (! $expr instanceof ClassConstFetch) {
            return false;
        }

        $name = $expr->name;
        if (! $name instanceof Identifier) {
            return false;
        }

        $nameValue = $name->toString();

        return $nameValue === 'class';
    }

    private function isAllowedEnum(Expr $expr): bool
    {
        $isClassString = $this->isClassStringFetch($expr);
        if ($isClassString) {
            return true;
        }
        if (! $expr instanceof Array_) {
            return false;
        }
        $items = $expr->items;
        if ($items === []) {
            return false;
        }
        foreach ($items as $item) {
            $isCaseValue = $this->isEnumCaseValueFetch($item->value);
            if (! $isCaseValue) {
                return false;
            }
        }

        return true;
    }

    private function isEnumCaseValueFetch(Expr $expr): bool
    {
        if (! $expr instanceof PropertyFetch) {
            return false;
        }

        $name = $expr->name;
        if (! $name instanceof Identifier) {
            return false;
        }
        $nameValue = $name->toString();
        if ($nameValue !== 'value') {
            return false;
        }

        $var = $expr->var;
        if (! $var instanceof ClassConstFetch) {
            return false;
        }

        $caseName = $var->name;
        if (! $caseName instanceof Identifier) {
            return false;
        }
        $caseNameValue = $caseName->toString();

        return $caseNameValue !== 'class';
    }
}
