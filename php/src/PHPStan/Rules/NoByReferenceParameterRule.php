<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrowFunction;
use PhpParser\Node\Expr\Closure;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Function_;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Node>
 */
final class NoByReferenceParameterRule implements Rule
{
    private const array NATIVE_BY_REFERENCE_METHODS = ['stream_open'];

    /**
     * @param list<string> $streamWrapperPaths
     */
    public function __construct(
        private string $streamWrapperClassSuffix = 'StreamWrapper',
        private array $streamWrapperPaths = ['/tests/Unit/Utilities/', '\\tests\\Unit\\Utilities\\'],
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
        $isFunctionLike = $node instanceof ClassMethod
            || $node instanceof Function_
            || $node instanceof Closure
            || $node instanceof ArrowFunction;
        if (! $isFunctionLike) {
            return [];
        }
        $isNativeRequired = $this->isNativeRequired($node, $scope);

        $errors = [];
        foreach ($node->params as $param) {
            if (! $param->byRef) {
                continue;
            }
            if ($isNativeRequired) {
                continue;
            }
            $paramName = $this->paramName($param);
            $message = sprintf(
                '仮引数 %s の参照渡し(&)は使用禁止です。戻り値で結果を返す純粋な関数・メソッドとして実装してください。',
                $paramName,
            );
            $line = $param->getStartLine();
            $errors[] = RuleErrorBuilder::message($message)
                ->identifier('byReference.parameter')
                ->line($line)
                ->build();
        }

        return $errors;
    }

    private function isNativeRequired(Node $node, Scope $scope): bool
    {
        $isClassMethod = $node instanceof ClassMethod;
        if (! $isClassMethod) {
            return false;
        }
        $methodName = $node->name->toString();
        $isNativeMethod = in_array($methodName, self::NATIVE_BY_REFERENCE_METHODS, true);
        if (! $isNativeMethod) {
            return false;
        }

        return $this->isStreamWrapperClass($scope);
    }

    private function isStreamWrapperClass(Scope $scope): bool
    {
        $classReflection = $scope->getClassReflection();
        if (! $classReflection instanceof ClassReflection) {
            return false;
        }
        $className = $classReflection->getName();
        $hasStreamWrapperSuffix = $this->streamWrapperClassSuffix !== ''
            && str_ends_with($className, $this->streamWrapperClassSuffix);
        if ($hasStreamWrapperSuffix) {
            return true;
        }
        $file = $scope->getFile();
        foreach ($this->streamWrapperPaths as $streamWrapperPath) {
            $matches = str_contains($file, $streamWrapperPath);
            if ($matches) {
                return true;
            }
        }

        return false;
    }

    private function paramName(Param $param): string
    {
        $isNamedVariable = $param->var instanceof Variable;
        if (! $isNamedVariable) {
            return '$...';
        }
        $variable = $param->var;
        $hasStringName = is_string($variable->name);
        if (! $hasStringName) {
            return '$...';
        }

        return '$'.$variable->name;
    }
}
