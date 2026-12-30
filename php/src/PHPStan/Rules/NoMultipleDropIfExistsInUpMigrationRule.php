<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\NullsafeMethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<ClassMethod>
 */
final readonly class NoMultipleDropIfExistsInUpMigrationRule implements Rule
{
    /**
     * @param list<string> $migrationPaths
     */
    public function __construct(
        private array $migrationPaths = ['/database/migrations/'],
        private string $docReference = 'docs/rules/migration.md',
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
        $isMigration = $this->isMigrationFile($file);
        if (! $isMigration) {
            return [];
        }

        $methodName = $node->name->toString();
        if ($methodName !== 'up') {
            return [];
        }

        $stmts = $node->stmts;
        if ($stmts === null) {
            return [];
        }

        $nodeFinder = new NodeFinder;
        $dropCalls = $nodeFinder->find(
            $stmts,
            fn (Node $subNode): bool => $this->isDropIfExistsCall($subNode),
        );
        $count = count($dropCalls);
        if ($count <= 1) {
            return [];
        }

        $message = sprintf(
            'up() 内で dropIfExists を複数回呼び出すことは禁止されています。'
                .'1 マイグレーションにつき 1 テーブルとし、dropIfExists は Schema::create の直前に 1 回のみ置いてください(%s 参照)。',
            $this->docReference,
        );

        $errors = [];
        for ($i = 1; $i < $count; $i++) {
            $call = $dropCalls[$i];
            $line = $call->getStartLine();
            $errors[] = RuleErrorBuilder::message($message)
                ->identifier('migration.noMultipleDropIfExistsInUp')
                ->line($line)
                ->build();
        }

        return $errors;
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

    private function isDropIfExistsCall(Node $node): bool
    {
        $isCall = $node instanceof MethodCall
            || $node instanceof NullsafeMethodCall
            || $node instanceof StaticCall;
        if (! $isCall) {
            return false;
        }

        if (! $node->name instanceof Identifier) {
            return false;
        }

        $name = $node->name->toString();

        return $name === 'dropIfExists';
    }
}
