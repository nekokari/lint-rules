<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Stmt\ClassLike;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<ClassLike>
 */
final readonly class RequireDocBlockRule implements Rule
{
    /**
     * @param list<string> $targetNamespaces
     */
    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private array $targetNamespaces = ['App\\'],
        private string $docReference = 'docs/rules/api-conventions.md',
    ) {}

    public function getNodeType(): string
    {
        return ClassLike::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->namespacedName === null) {
            return [];
        }

        $className = $node->namespacedName->toString();
        $isTargetClass = false;
        foreach ($this->targetNamespaces as $targetNamespace) {
            if (str_starts_with($className, $targetNamespace)) {
                $isTargetClass = true;
                break;
            }
        }
        if (! $isTargetClass) {
            return [];
        }
        $hasClass = $this->reflectionProvider->hasClass($className);
        if (! $hasClass) {
            return [];
        }

        $classReflection = $this->reflectionProvider->getClass($className);
        $classDisplayName = $classReflection->getDisplayName();
        $errors = [];

        $hasClassDocComment = $this->hasDocComment($node);
        if (! $hasClassDocComment) {
            $classLine = $node->getStartLine();
            $classMessage = sprintf(
                '%s に説明用の DocBlock がありません。'
                    .'%s の PHPDoc 規約に従い、「何のためのクラスか」を日本語で記述してください。',
                $classDisplayName,
                $this->docReference,
            );
            $errors[] = RuleErrorBuilder::message($classMessage)
                ->identifier('docBlock.missingClass')
                ->line($classLine)
                ->build();
        }

        foreach ($node->stmts as $stmt) {
            if (! $stmt instanceof ClassMethod) {
                continue;
            }
            $isRequired = $this->requiresDocBlock($stmt, $classReflection);
            if (! $isRequired) {
                continue;
            }
            $methodName = $stmt->name->toString();
            $methodLine = $stmt->getStartLine();
            $methodMessage = sprintf(
                '%s::%s() に説明用の DocBlock がありません。'
                    .'%s の PHPDoc 規約に従い、「何のための処理か」を日本語で記述してください。',
                $classDisplayName,
                $methodName,
                $this->docReference,
            );
            $errors[] = RuleErrorBuilder::message($methodMessage)
                ->identifier('docBlock.missingMethod')
                ->line($methodLine)
                ->build();
        }

        return $errors;
    }

    private function hasDocComment(Node $node): bool
    {
        return $node->getDocComment() instanceof Doc;
    }

    private function requiresDocBlock(ClassMethod $stmt, ClassReflection $classReflection): bool
    {
        $hasDocComment = $this->hasDocComment($stmt);
        if ($hasDocComment) {
            return false;
        }

        $methodName = $stmt->name->toString();

        return ! $this->isOverride($classReflection, $methodName);
    }

    /**
     * 親クラスまたはインターフェースで宣言済みのメソッドかどうかを判定する。
     *
     * 親クラスの private メソッドはオーバーライドではないため false を返す。
     */
    private function isOverride(ClassReflection $classReflection, string $methodName): bool
    {
        $parent = $classReflection->getParentClass();
        if ($parent instanceof ClassReflection) {
            $parentHasMethod = $parent->hasNativeMethod($methodName);
            if ($parentHasMethod) {
                $parentMethod = $parent->getNativeMethod($methodName);
                $isPrivate = $parentMethod->isPrivate();

                return ! $isPrivate;
            }
        }

        foreach ($classReflection->getInterfaces() as $interface) {
            $interfaceHasMethod = $interface->hasNativeMethod($methodName);
            if ($interfaceHasMethod) {
                return true;
            }
        }

        return false;
    }
}
