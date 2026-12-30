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
final readonly class NoEloquentInDataRule implements Rule
{
    private const string DB_FACADE_CLASS = 'Illuminate\\Support\\Facades\\DB';

    private const string DATABASE_MANAGER_CLASS = 'Illuminate\\Database\\DatabaseManager';

    private const string MODEL_CLASS = 'Illuminate\\Database\\Eloquent\\Model';

    private const string ELOQUENT_BUILDER_CLASS = 'Illuminate\\Database\\Eloquent\\Builder';

    private const string QUERY_BUILDER_CLASS = 'Illuminate\\Database\\Query\\Builder';

    private const string RELATION_CLASS = 'Illuminate\\Database\\Eloquent\\Relations\\Relation';

    /**
     * @param list<string> $dataDirs
     */
    public function __construct(
        private ReflectionProvider $reflectionProvider,
        private array $dataDirs = ['/app/Data/'],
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
        $isTarget = $this->isDataFile($file);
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

    private function isDataFile(string $file): bool
    {
        foreach ($this->dataDirs as $dataDir) {
            $contains = str_contains($file, $dataDir);
            if ($contains) {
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
        $isDbFacade = $className === self::DB_FACADE_CLASS
            || $className === self::DATABASE_MANAGER_CLASS;
        if ($isDbFacade) {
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
        $callerType = $scope->getType($node->var);

        foreach ($callerType->getObjectClassReflections() as $classReflection) {
            $isModel = $classReflection->is(self::MODEL_CLASS);
            if ($isModel) {
                $reason = "Eloquent モデルへの $methodName() 呼び出し";
                $error = $this->buildError($reason, $node);

                return [$error];
            }

            $isBuilder = $classReflection->is(self::ELOQUENT_BUILDER_CLASS)
                || $classReflection->is(self::QUERY_BUILDER_CLASS)
                || $classReflection->is(self::RELATION_CLASS);
            if ($isBuilder) {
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
            '%sは禁止されています。Data クラスからの DB アクセスは行わず、'
                .'Model からの変換は fromModel() 等の presenter メソッドでプロパティ読み取りのみにとどめてください'
                .'(%s「禁止事項」参照)。',
            $reason,
            $this->docReference,
        );

        $startLine = $node->getStartLine();

        return RuleErrorBuilder::message($message)
            ->identifier('data.noDirectDbAccess')
            ->line($startLine)
            ->build();
    }
}
