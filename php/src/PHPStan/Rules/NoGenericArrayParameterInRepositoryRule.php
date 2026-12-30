<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\MixedType;
use PHPStan\Type\Type;

/**
 * @implements Rule<ClassMethod>
 */
final readonly class NoGenericArrayParameterInRepositoryRule implements Rule
{
    /**
     * @param list<string> $repositoryDirs
     */
    public function __construct(
        private array $repositoryDirs = ['/app/Repositories/'],
        private string $docReference = 'docs/rules/api-conventions.md',
    ) {}

    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $file = $scope->getFile();
        $isTarget = $this->isRepositoryFile($file);
        if (! $isTarget) {
            return [];
        }

        $methodName = $node->name->toString();
        $isMagicMethod = str_starts_with($methodName, '__');
        if ($isMagicMethod) {
            return [];
        }

        $classReflection = $scope->getClassReflection();
        if (! $classReflection instanceof ClassReflection) {
            return [];
        }

        $methodReflection = $classReflection->getMethod($methodName, $scope);

        $errors = [];
        foreach ($methodReflection->getVariants() as $variant) {
            foreach ($variant->getParameters() as $parameter) {
                $parameterName = $parameter->getName();
                $parameterType = $parameter->getType();
                $isGeneric = $this->isGenericIterable($parameterType);
                if (! $isGeneric) {
                    continue;
                }

                $errors[] = $this->buildError($parameterName, $node);
            }
        }

        return $errors;
    }

    private function isRepositoryFile(string $file): bool
    {
        foreach ($this->repositoryDirs as $repositoryDir) {
            $matches = str_contains($file, $repositoryDir);
            if ($matches) {
                return true;
            }
        }

        return false;
    }

    private function isGenericIterable(Type $type): bool
    {
        $isNonArrayIterable = $type->isIterable()->yes() && ! $type->isArray()->yes();
        if ($isNonArrayIterable) {
            $valueType = $type->getIterableValueType();

            return $this->containsGenericValue($valueType);
        }

        foreach ($type->getArrays() as $arrayType) {
            $isShape = $arrayType->isConstantArray()->yes();
            if ($isShape) {
                continue;
            }

            $valueType = $arrayType->getIterableValueType();
            $containsGeneric = $this->containsGenericValue($valueType);
            if ($containsGeneric) {
                return true;
            }
        }

        return false;
    }

    private function containsGenericValue(Type $valueType): bool
    {
        $isMixed = $valueType instanceof MixedType;
        if ($isMixed) {
            return true;
        }

        return $this->isGenericIterable($valueType);
    }

    private function buildError(string $parameterName, ClassMethod $node): IdentifierRuleError
    {
        $message = sprintf(
            'Repository のメソッドは値の型が確定していない配列・iterable を引数に取れません($%s)。'
                .'属性配列ではなく個別の型付き引数で受け、属性はメソッド内で 1 つずつ設定してください。'
                .'JSON カラム値のような正当な単一属性値の場合は phpstan.neon の ignoreErrors に理由を明記して除外してください。'
                .'詳細は %s「レイヤードアーキテクチャ規約」参照。',
            $parameterName,
            $this->docReference,
        );
        $line = $node->getStartLine();

        return RuleErrorBuilder::message($message)
            ->identifier('repository.genericArrayParameter')
            ->line($line)
            ->build();
    }
}
