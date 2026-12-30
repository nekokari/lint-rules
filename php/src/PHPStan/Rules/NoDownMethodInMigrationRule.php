<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<ClassMethod>
 */
final class NoDownMethodInMigrationRule implements Rule
{
    /**
     * @param list<string> $migrationPaths
     */
    public function __construct(
        private array $migrationPaths = ['/database/migrations/'],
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
        $isMigration = false;
        foreach ($this->migrationPaths as $migrationPath) {
            if (str_contains($file, $migrationPath)) {
                $isMigration = true;
                break;
            }
        }
        if (! $isMigration) {
            return [];
        }

        $methodName = $node->name->toLowerString();
        if ($methodName !== 'down') {
            return [];
        }

        $message = 'マイグレーションに down() を定義することはできません。'
            .'マイグレーションは前進のみで適用し、元に戻す変更は新しいマイグレーションとして作成してください。';
        $line = $node->getStartLine();

        return [
            RuleErrorBuilder::message($message)
                ->identifier('migration.noDownMethod')
                ->line($line)
                ->build(),
        ];
    }
}
