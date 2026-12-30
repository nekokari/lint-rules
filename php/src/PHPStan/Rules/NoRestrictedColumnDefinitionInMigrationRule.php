<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Type;

/**
 * @implements Rule<MethodCall>
 */
final readonly class NoRestrictedColumnDefinitionInMigrationRule implements Rule
{
    private const array DISALLOWED_METHODS = ['enum', 'rawColumn', 'char'];

    private const string BLUEPRINT_CLASS = 'Illuminate\\Database\\Schema\\Blueprint';

    /**
     * @param list<string> $migrationPaths
     */
    public function __construct(
        private array $migrationPaths = ['/database/migrations/'],
    ) {}

    public function getNodeType(): string
    {
        return MethodCall::class;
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

        if (! $node->name instanceof Identifier) {
            return [];
        }

        $methodName = $node->name->toString();
        $isFirstClassCallable = $node->isFirstClassCallable();
        if ($isFirstClassCallable) {
            return [];
        }

        $args = $node->getArgs();
        $argumentCount = count($args);
        $isLengthSpecifiedString = $methodName === 'string' && $argumentCount >= 2;
        $isDisallowed = in_array($methodName, self::DISALLOWED_METHODS, true);
        if (! $isDisallowed && ! $isLengthSpecifiedString) {
            return [];
        }

        $callerType = $scope->getType($node->var);
        $isBlueprint = $this->isBlueprint($callerType);
        if (! $isBlueprint) {
            return [];
        }

        $message = 'マイグレーションの列定義は基本型のみでシンプルに記述すること。'
            .'enum() / rawColumn() / char() と string() の長さ指定は使わない。'
            .'値域はモデルの Enum cast とアプリケーション層で担保してください。';
        $line = $node->getStartLine();

        return [
            RuleErrorBuilder::message($message)
                ->identifier('migration.noRestrictedColumnDefinition')
                ->line($line)
                ->build(),
        ];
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

    private function isBlueprint(Type $type): bool
    {
        foreach ($type->getObjectClassReflections() as $classReflection) {
            $isBlueprint = $classReflection->is(self::BLUEPRINT_CLASS);
            if ($isBlueprint) {
                return true;
            }
        }

        return false;
    }
}
