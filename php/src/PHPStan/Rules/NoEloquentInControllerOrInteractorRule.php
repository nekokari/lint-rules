<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use Nekokari\LintRules\PHPStan\Support\CommentLines;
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
final readonly class NoEloquentInControllerOrInteractorRule implements Rule
{
    private const string DB_FACADE_CLASS = 'Illuminate\\Support\\Facades\\DB';

    private const string DATABASE_MANAGER_CLASS = 'Illuminate\\Database\\DatabaseManager';

    private const string MODEL_CLASS = 'Illuminate\\Database\\Eloquent\\Model';

    private const string ELOQUENT_BUILDER_CLASS = 'Illuminate\\Database\\Eloquent\\Builder';

    private const string QUERY_BUILDER_CLASS = 'Illuminate\\Database\\Query\\Builder';

    private const string RELATION_CLASS = 'Illuminate\\Database\\Eloquent\\Relations\\Relation';

    private const array ALLOWED_DB_METHODS_IN_SERVICES = [
        'transaction',
        'beginTransaction',
        'commit',
        'rollBack',
        'afterCommit',
        'transactionLevel',
    ];

    private const array DISALLOWED_MODEL_METHODS = [
        'save',
        'saveOrFail',
        'update',
        'delete',
        'deleteOrFail',
        'forceDelete',
        'restore',
        'push',
        'touch',
        'fill',
        'load',
        'loadMissing',
        'refresh',
        'fresh',
    ];

    private const array DISALLOWED_BUILDER_METHODS = [
        'create',
        'createMany',
        'firstOrCreate',
        'updateOrCreate',
        'save',
        'update',
        'updateOrInsert',
        'insert',
        'insertOrIgnore',
        'insertGetId',
        'insertUsing',
        'upsert',
        'delete',
        'forceDelete',
        'truncate',
        'increment',
        'decrement',
        'attach',
        'detach',
        'sync',
        'syncWithoutDetaching',
        'updateExistingPivot',
        'get',
        'first',
        'firstOrFail',
        'firstWhere',
        'find',
        'findOrFail',
        'sole',
        'value',
        'pluck',
        'exists',
        'doesntExist',
        'count',
        'min',
        'max',
        'sum',
        'avg',
        'aggregate',
        'cursor',
        'lazy',
        'paginate',
        'simplePaginate',
        'cursorPaginate',
    ];

    /**
     * @param list<string> $targetDirs
     * @param list<string> $servicesDirs
     */
    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private array $targetDirs = [
            '/app/Http/Controllers/',
            '/app/Services/',
        ],
        private array $servicesDirs = ['/app/Services/'],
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
        $isTarget = CommentLines::isExcludedPath($file, $this->targetDirs);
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

    /**
     * @return list<IdentifierRuleError>
     */
    private function processStaticCall(StaticCall $node, Scope $scope): array
    {
        if (! $node->class instanceof Name) {
            return [];
        }

        $className = $scope->resolveName($node->class);
        $isDbFacade = $className === self::DB_FACADE_CLASS
            || $className === self::DATABASE_MANAGER_CLASS;
        if ($isDbFacade) {
            $methodName = $node->name instanceof Identifier ? $node->name->toString() : '';
            $file = $scope->getFile();
            $isServices = CommentLines::isExcludedPath($file, $this->servicesDirs);
            $isAllowedTransaction = $isServices
                && in_array($methodName, self::ALLOWED_DB_METHODS_IN_SERVICES, true);
            if ($isAllowedTransaction) {
                return [];
            }

            $error = $this->buildError('DB ファサードの直接使用', $node);

            return [$error];
        }

        $hasClass = $this->reflectionProvider->hasClass($className);
        if (! $hasClass) {
            return [];
        }
        $classReflection = $this->reflectionProvider->getClass($className);
        $isModel = $classReflection->is(self::MODEL_CLASS);
        if (! $isModel) {
            return [];
        }

        $reason = "Eloquent モデル $className への静的呼び出し";
        $error = $this->buildError($reason, $node);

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
        $isDisallowedModel = in_array($methodName, self::DISALLOWED_MODEL_METHODS, true);
        $isDisallowedBuilder = in_array($methodName, self::DISALLOWED_BUILDER_METHODS, true);
        if (! $isDisallowedModel && ! $isDisallowedBuilder) {
            return [];
        }

        $callerType = $scope->getType($node->var);
        foreach ($callerType->getObjectClassReflections() as $classReflection) {
            $isModel = $classReflection->is(self::MODEL_CLASS);
            if ($isDisallowedModel && $isModel) {
                $reason = "Eloquent モデルへの $methodName() 呼び出し";
                $error = $this->buildError($reason, $node);

                return [$error];
            }

            $isBuilder = $classReflection->is(self::ELOQUENT_BUILDER_CLASS)
                || $classReflection->is(self::QUERY_BUILDER_CLASS)
                || $classReflection->is(self::RELATION_CLASS);
            if ($isDisallowedBuilder && $isBuilder) {
                $reason = "Builder/Relation 経由の $methodName() 呼び出し";
                $error = $this->buildError($reason, $node);

                return [$error];
            }
        }

        return [];
    }

    private function buildError(string $reason, Expr $node): IdentifierRuleError
    {
        $message = sprintf(
            '%sは禁止されています。Controller/Interactor からの Eloquent モデル操作は'
                .' Repository(Query/Command) に委譲してください(%s「レイヤードアーキテクチャ規約」参照)。',
            $reason,
            $this->docReference,
        );

        $startLine = $node->getStartLine();

        return RuleErrorBuilder::message($message)
            ->identifier('layered.noDirectDbAccess')
            ->line($startLine)
            ->build();
    }
}
