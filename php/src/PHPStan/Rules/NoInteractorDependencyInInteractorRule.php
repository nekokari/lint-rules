<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\ComplexType;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\NullableType;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\Node\Stmt\Property;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Node>
 */
final readonly class NoInteractorDependencyInInteractorRule implements Rule
{
    /**
     * @param list<string> $servicesDirs
     */
    public function __construct(
        private string $interactorSuffix = 'Interactor',
        private array $servicesDirs = ['/app/Services/'],
        private string $docReference = 'docs/rules/api-conventions.md',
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
        $classReflection = $scope->getClassReflection();
        if (! $classReflection instanceof ClassReflection) {
            return [];
        }

        $isInteractorContext = $this->isInteractorContext($classReflection, $scope);
        if (! $isInteractorContext) {
            return [];
        }

        if ($node instanceof ClassMethod) {
            return $this->processParams($node, $scope, $classReflection);
        }

        if ($node instanceof Property) {
            $targetClassName = $this->resolveTypeDeclarationInteractor($node->type, $scope, $classReflection);

            return $this->buildErrors($targetClassName, $node);
        }

        if ($node instanceof New_ || $node instanceof StaticCall || $node instanceof ClassConstFetch) {
            return $this->processClassReference($node, $scope, $classReflection);
        }

        if ($node instanceof MethodCall || $node instanceof NullsafeMethodCall) {
            return $this->processMethodCall($node, $scope, $classReflection);
        }

        return [];
    }

    private function isInteractorContext(ClassReflection $classReflection, Scope $scope): bool
    {
        $className = $classReflection->getName();
        $hasInteractorSuffix = str_ends_with($className, $this->interactorSuffix);
        if (! $hasInteractorSuffix) {
            return false;
        }
        $file = $scope->getFile();
        foreach ($this->servicesDirs as $servicesDir) {
            $isInServicesDir = str_contains($file, $servicesDir);
            if ($isInServicesDir) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function processParams(ClassMethod $node, Scope $scope, ClassReflection $classReflection): array
    {
        $errors = [];
        foreach ($node->params as $param) {
            $targetClassName = $this->resolveTypeDeclarationInteractor($param->type, $scope, $classReflection);
            if ($targetClassName === null) {
                continue;
            }

            $paramErrors = $this->buildErrors($targetClassName, $param);
            $errors = array_merge($errors, $paramErrors);
        }

        return $errors;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function processClassReference(
        New_|StaticCall|ClassConstFetch $node,
        Scope $scope,
        ClassReflection $classReflection,
    ): array {
        $referencedClass = $node->class;
        $hasClassName = $referencedClass instanceof Name;
        if (! $hasClassName) {
            return [];
        }

        $targetClassName = $this->referencedInteractorClassName($referencedClass, $scope, $classReflection);

        return $this->buildErrors($targetClassName, $node);
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function processMethodCall(
        MethodCall|NullsafeMethodCall $node,
        Scope $scope,
        ClassReflection $classReflection,
    ): array {
        $callerType = $scope->getType($node->var);
        $callerClasses = $callerType->getObjectClassReflections();
        foreach ($callerClasses as $callerClass) {
            $callerClassName = $callerClass->getName();
            $isOtherInteractor = $this->isOtherInteractor($callerClassName, $classReflection);
            if ($isOtherInteractor) {
                return $this->buildErrors($callerClassName, $node);
            }
        }

        return [];
    }

    private function resolveTypeDeclarationInteractor(
        Identifier|Name|NullableType|ComplexType|null $type,
        Scope $scope,
        ClassReflection $currentClass,
    ): ?string {
        if ($type instanceof NullableType) {
            $type = $type->type;
        }

        $isClassName = $type instanceof Name;
        if (! $isClassName) {
            return null;
        }

        return $this->referencedInteractorClassName($type, $scope, $currentClass);
    }

    private function referencedInteractorClassName(
        Name $name,
        Scope $scope,
        ClassReflection $currentClass,
    ): ?string {
        $resolvedClassName = $scope->resolveName($name);
        $isOtherInteractor = $this->isOtherInteractor($resolvedClassName, $currentClass);
        if (! $isOtherInteractor) {
            return null;
        }

        return $resolvedClassName;
    }

    private function isOtherInteractor(string $className, ClassReflection $currentClass): bool
    {
        $hasInteractorSuffix = str_ends_with($className, $this->interactorSuffix);
        if (! $hasInteractorSuffix) {
            return false;
        }

        $currentClassName = $currentClass->getName();
        $isCurrentClass = $className === $currentClassName;

        return ! $isCurrentClass;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function buildErrors(?string $targetClassName, Node $node): array
    {
        if ($targetClassName === null) {
            return [];
        }

        $message = sprintf(
            'Interactor から他の Interactor %s への依存(注入・生成・呼び出し)は禁止です。'
                .'Interactor は Controller(Job / Command)から呼ぶエントリーポイントのため、共用処理は'
                .' Interactor 名を持たない協調クラス(Service / Evaluator / Resolver 等)へ切り出してください'
                .'(%s 参照)。',
            $targetClassName,
            $this->docReference,
        );
        $startLine = $node->getStartLine();
        $error = RuleErrorBuilder::message($message)
            ->identifier('interactor.noInteractorDependency')
            ->line($startLine)
            ->build();

        return [$error];
    }
}
