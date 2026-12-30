<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;

/**
 * @implements Rule<StaticCall>
 */
final readonly class NoHardcodedTableNameInValidationRule implements Rule
{
    private const string VALIDATION_RULE_CLASS = 'Illuminate\\Validation\\Rule';

    private const string MODEL_BASE_CLASS = 'Illuminate\\Database\\Eloquent\\Model';

    private const string TARGET_METHOD_EXISTS = 'exists';

    private const string TARGET_METHOD_UNIQUE = 'unique';

    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {}

    public function getNodeType(): string
    {
        return StaticCall::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->class instanceof Name || ! $node->name instanceof Identifier) {
            return [];
        }

        $className = $scope->resolveName($node->class);
        if ($className !== self::VALIDATION_RULE_CLASS) {
            return [];
        }

        $methodName = $node->name->toString();
        $isExists = $methodName === self::TARGET_METHOD_EXISTS;
        $isUnique = $methodName === self::TARGET_METHOD_UNIQUE;
        if (! $isExists && ! $isUnique) {
            return [];
        }

        $isFirstClassCallable = $node->isFirstClassCallable();
        if ($isFirstClassCallable) {
            return [];
        }

        $tableArg = $this->findTableArgument($node);
        if (! $tableArg instanceof Arg) {
            return [];
        }

        $classConstFetch = $this->extractClassConstFetch($tableArg->value);
        if ($classConstFetch instanceof ClassConstFetch) {
            $isModelClassString = $this->isEloquentModelClassString($classConstFetch, $scope);
            if ($isModelClassString) {
                return [];
            }
        }

        $line = $node->getStartLine();
        $message = sprintf(
            'Rule::%s() の第一引数には Eloquent モデルのクラス文字列(Model::class)を使用してください。'
            .'テーブル名をベタ書きするとテーブル名変更時の追従漏れやタイポのリスクがあります。',
            $methodName,
        );

        return [
            RuleErrorBuilder::message($message)
                ->identifier('validation.noHardcodedTableName')
                ->line($line)
                ->build(),
        ];
    }

    private function findTableArgument(StaticCall $node): ?Arg
    {
        $args = $node->getArgs();
        foreach ($args as $arg) {
            $argName = $arg->name;
            if ($argName === null) {
                continue;
            }

            $argNameString = $argName->toString();
            if ($argNameString === 'table') {
                return $arg;
            }
        }

        $firstArg = $args[0] ?? null;
        if (! $firstArg instanceof Arg || $firstArg->name instanceof Identifier) {
            return null;
        }

        return $firstArg;
    }

    private function extractClassConstFetch(Node $expr): ?ClassConstFetch
    {
        if (! $expr instanceof ClassConstFetch) {
            return null;
        }

        $name = $expr->name;
        if (! $name instanceof Identifier) {
            return null;
        }

        $nameValue = $name->toString();
        if ($nameValue !== 'class') {
            return null;
        }

        return $expr;
    }

    private function isEloquentModelClassString(ClassConstFetch $expr, Scope $scope): bool
    {
        $type = $scope->getType($expr);
        $className = $this->resolveClassNameFromType($type);
        if ($className !== null) {
            return $this->isEloquentModelClass($className);
        }

        if (! $expr->class instanceof Name) {
            return false;
        }

        $resolvedName = $scope->resolveName($expr->class);

        return $this->isEloquentModelClass($resolvedName);
    }

    private function resolveClassNameFromType(Type $type): ?string
    {
        $constantStrings = $type->getConstantStrings();
        foreach ($constantStrings as $constantString) {
            $value = $constantString->getValue();
            if ($value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function isEloquentModelClass(string $className): bool
    {
        $hasClass = $this->reflectionProvider->hasClass($className);
        if (! $hasClass) {
            return false;
        }

        $classReflection = $this->reflectionProvider->getClass($className);

        return $classReflection->is(self::MODEL_BASE_CLASS);
    }
}
