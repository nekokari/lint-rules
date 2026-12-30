<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Expr>
 */
final readonly class NoMassAssignmentInRepositoryRule implements Rule
{
    private const string MODEL_CLASS = 'Illuminate\\Database\\Eloquent\\Model';

    private const string ELOQUENT_BUILDER_CLASS = 'Illuminate\\Database\\Eloquent\\Builder';

    private const string RELATION_CLASS = 'Illuminate\\Database\\Eloquent\\Relations\\Relation';

    private const array DISALLOWED_STATIC_MODEL_METHODS = [
        'create',
        'forceCreate',
        'firstOrCreate',
        'firstOrNew',
        'updateOrInsert',
        'updateOrCreate',
        'upsert',
    ];

    private const array CONDITIONAL_STATIC_MODEL_METHODS = [
        'make',
        'update',
    ];

    private const array DISALLOWED_MODEL_INSTANCE_METHODS = [
        'fill',
        'forceFill',
    ];

    private const array CONDITIONAL_MODEL_INSTANCE_METHODS = [
        'update',
        'updateOrFail',
        'updateQuietly',
    ];

    private const array DISALLOWED_BUILDER_METHODS = [
        'create',
        'createMany',
        'forceCreate',
        'firstOrCreate',
        'update',
        'updateOrInsert',
        'updateOrCreate',
        'upsert',
    ];

    private const array CONDITIONAL_BUILDER_METHODS = [
        'firstOrNew',
        'make',
    ];

    /**
     * @param list<string> $repositoryDirs
     */
    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private array $repositoryDirs = ['/app/Repositories/'],
        private string $docReference = 'docs/rules/api-conventions.md',
    ) {}

    public function getNodeType(): string
    {
        return Expr::class;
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

        if ($node instanceof StaticCall) {
            return $this->processStaticCall($node, $scope);
        }

        if ($node instanceof MethodCall) {
            return $this->processMethodCall($node, $scope);
        }

        return [];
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

    /**
     * @return list<IdentifierRuleError>
     */
    private function processStaticCall(StaticCall $node, Scope $scope): array
    {
        if (! $node->class instanceof Name) {
            return [];
        }

        $className = $scope->resolveName($node->class);
        $hasClass = $this->reflectionProvider->hasClass($className);
        if (! $hasClass) {
            return [];
        }

        $classReflection = $this->reflectionProvider->getClass($className);
        $isModelSubclass = $classReflection->getName() !== self::MODEL_CLASS
            && $classReflection->is(self::MODEL_CLASS);
        if (! $isModelSubclass) {
            return [];
        }

        $methodName = $node->name instanceof Identifier ? $node->name->toString() : '';
        $isFirstClassCallable = $node->isFirstClassCallable();
        if ($isFirstClassCallable) {
            return [];
        }

        $args = $node->getArgs();
        $argumentCount = count($args);
        $isDisallowed = in_array($methodName, self::DISALLOWED_STATIC_MODEL_METHODS, true);
        $isConditionalMethod = in_array($methodName, self::CONDITIONAL_STATIC_MODEL_METHODS, true);
        $isConditional = $isConditionalMethod && $argumentCount >= 1;
        if (! $isDisallowed && ! $isConditional) {
            return [];
        }

        $error = $this->buildError($className, $methodName, $node);

        return [$error];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function processMethodCall(MethodCall $node, Scope $scope): array
    {
        if (! $node->name instanceof Identifier) {
            return [];
        }

        $methodName = $node->name->toString();
        $isFirstClassCallable = $node->isFirstClassCallable();
        if ($isFirstClassCallable) {
            return [];
        }

        $args = $node->getArgs();
        $hasArguments = count($args) >= 1;
        $isCandidate = in_array($methodName, [
            ...self::DISALLOWED_MODEL_INSTANCE_METHODS,
            ...self::CONDITIONAL_MODEL_INSTANCE_METHODS,
            ...self::DISALLOWED_BUILDER_METHODS,
            ...self::CONDITIONAL_BUILDER_METHODS,
        ], true);
        if (! $isCandidate) {
            return [];
        }

        $callerType = $scope->getType($node->var);
        foreach ($callerType->getObjectClassReflections() as $classReflection) {
            $isModel = $classReflection->is(self::MODEL_CLASS);
            if ($isModel) {
                $isDisallowed = in_array($methodName, [
                    ...self::DISALLOWED_STATIC_MODEL_METHODS,
                    ...self::DISALLOWED_MODEL_INSTANCE_METHODS,
                ], true);
                $isConditionalMethod = in_array($methodName, [
                    ...self::CONDITIONAL_STATIC_MODEL_METHODS,
                    ...self::CONDITIONAL_MODEL_INSTANCE_METHODS,
                ], true);
                $shouldReport = $isDisallowed || ($isConditionalMethod && $hasArguments);
                if ($shouldReport) {
                    $callerClassName = $classReflection->getName();
                    $error = $this->buildError($callerClassName, $methodName, $node);

                    return [$error];
                }

                continue;
            }

            $isRelationSubclass = $classReflection->getName() !== self::RELATION_CLASS
                && $classReflection->is(self::RELATION_CLASS);
            $isBuilder = $classReflection->is(self::ELOQUENT_BUILDER_CLASS) || $isRelationSubclass;
            if ($isBuilder) {
                $isDisallowed = in_array($methodName, self::DISALLOWED_BUILDER_METHODS, true);
                $isConditionalMethod = in_array($methodName, self::CONDITIONAL_BUILDER_METHODS, true);
                $shouldReport = $isDisallowed || ($isConditionalMethod && $hasArguments);
                if ($shouldReport) {
                    $callerClassName = $classReflection->getName();
                    $error = $this->buildError($callerClassName, $methodName, $node);

                    return [$error];
                }
            }
        }

        return [];
    }

    private function buildError(string $className, string $methodName, Expr $node): IdentifierRuleError
    {
        $message = sprintf(
            'Repository 内での %s::%s() による mass assignment は禁止されています。'
                .'new でインスタンス化して属性を 1 つずつ設定し、save() で保存してください。'
                .'JSON カラムの一括登録など正当な一括書き込みの場合は phpstan.neon の ignoreErrors に理由を明記して除外してください。'
                .'詳細は %s「レイヤードアーキテクチャ規約」参照。',
            $className,
            $methodName,
            $this->docReference,
        );

        $startLine = $node->getStartLine();

        return RuleErrorBuilder::message($message)
            ->identifier('repository.massAssignment')
            ->line($startLine)
            ->build();
    }
}
