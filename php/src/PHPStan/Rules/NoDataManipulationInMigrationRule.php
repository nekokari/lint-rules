<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;

/**
 * @implements Rule<CallLike>
 */
final readonly class NoDataManipulationInMigrationRule implements Rule
{
    private const string DB_FACADE_CLASS = 'Illuminate\\Support\\Facades\\DB';

    private const string SCHEMA_FACADE_CLASS = 'Illuminate\\Support\\Facades\\Schema';

    private const string CONNECTION_CLASS = 'Illuminate\\Database\\Connection';

    private const array ALLOWED_RECEIVER_CLASSES = [
        'Illuminate\\Database\\Schema\\Blueprint',
        'Illuminate\\Database\\Schema\\ColumnDefinition',
        'Illuminate\\Database\\Schema\\ForeignKeyDefinition',
        'Illuminate\\Database\\Schema\\IndexDefinition',
    ];

    private const array ALLOWED_DB_FACADE_METHODS = ['statement', 'connection'];

    private const array ALLOWED_CONNECTION_METHODS = ['statement', 'getDriverName'];

    /**
     * @param list<string> $migrationPaths
     */
    public function __construct(
        private array $migrationPaths = ['/database/migrations/'],
    ) {}

    public function getNodeType(): string
    {
        return CallLike::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $file = $scope->getFile();
        $isMigration = $this->isMigrationFile($file);
        if (! $isMigration) {
            return [];
        }

        if ($node instanceof StaticCall) {
            return $this->processStaticCall($node, $scope);
        }

        if ($node instanceof MethodCall) {
            return $this->processMethodCall($node, $scope);
        }

        if ($node instanceof New_) {
            return $this->processNew($node);
        }

        return [];
    }

    private function isMigrationFile(string $file): bool
    {
        foreach ($this->migrationPaths as $migrationPath) {
            $matches = str_contains($file, $migrationPath);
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
        $methodName = $node->name instanceof Identifier ? $node->name->toString() : '';
        $className = $node->class instanceof Name ? $scope->resolveName($node->class) : '';
        $isDbAllowed = $className === self::DB_FACADE_CLASS
            && in_array($methodName, self::ALLOWED_DB_FACADE_METHODS, true);
        $isSchemaAllowed = $className === self::SCHEMA_FACADE_CLASS;
        if ($isDbAllowed || $isSchemaAllowed) {
            return [];
        }

        $classLabel = $node->class instanceof Name ? $node->class->getLast() : '動的クラス名';
        $error = $this->buildError("$classLabel::$methodName()", $node);

        return [$error];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function processMethodCall(MethodCall $node, Scope $scope): array
    {
        $methodName = $node->name instanceof Identifier ? $node->name->toString() : '';
        $isThis = $node->var instanceof Variable && $node->var->name === 'this';
        if ($isThis) {
            return [];
        }

        $callerType = $scope->getType($node->var);
        $isConnection = $this->isConnection($callerType);
        if ($isConnection) {
            $isAllowed = in_array($methodName, self::ALLOWED_CONNECTION_METHODS, true);
            if ($isAllowed) {
                return [];
            }

            $error = $this->buildError("DB::connection()->$methodName()", $node);

            return [$error];
        }

        $isSchemaDefinitionReceiver = $this->isSchemaDefinitionReceiver($callerType);
        if ($isSchemaDefinitionReceiver) {
            return [];
        }

        $error = $this->buildError("->$methodName()", $node);

        return [$error];
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private function processNew(New_ $node): array
    {
        if ($node->class instanceof Class_) {
            return [];
        }

        $classLabel = $node->class instanceof Name ? $node->class->getLast() : '動的クラス名';
        $error = $this->buildError("new $classLabel()", $node);

        return [$error];
    }

    private function isConnection(Type $type): bool
    {
        foreach ($type->getObjectClassReflections() as $classReflection) {
            $isConnection = $classReflection->is(self::CONNECTION_CLASS);
            if ($isConnection) {
                return true;
            }
        }

        return false;
    }

    private function isSchemaDefinitionReceiver(Type $type): bool
    {
        foreach ($type->getObjectClassReflections() as $allowedReflection) {
            foreach (self::ALLOWED_RECEIVER_CLASSES as $allowedClass) {
                $isAllowedReceiver = $allowedReflection->is($allowedClass);
                if ($isAllowedReceiver) {
                    return true;
                }
            }
        }

        return false;
    }

    private function buildError(string $call, Expr $node): IdentifierRuleError
    {
        $message = sprintf(
            'マイグレーション内で %s は許可されていません。migration はスキーマ操作のみです。'
                .'既存データへの値投入・変換は人間の指示がある場合に限り OneTime コマンドで行ってください。',
            $call,
        );
        $line = $node->getStartLine();

        return RuleErrorBuilder::message($message)
            ->identifier('migration.noDataManipulation')
            ->line($line)
            ->build();
    }
}
