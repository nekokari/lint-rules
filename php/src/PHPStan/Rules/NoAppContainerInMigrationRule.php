<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<FuncCall>
 */
final readonly class NoAppContainerInMigrationRule implements Rule
{
    private const array DISALLOWED_FUNCTIONS = ['make', 'app', 'resolve'];

    /**
     * @param list<string> $migrationPaths
     */
    public function __construct(
        private array $migrationPaths = ['/database/migrations/'],
        private string $oneTimeCommandDir = 'app/Console/Commands/OneTime/',
    ) {}

    public function getNodeType(): string
    {
        return FuncCall::class;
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

        $name = $node->name;
        $isNamedFunction = $name instanceof Name;
        if (! $isNamedFunction) {
            return [];
        }

        $functionName = $name->toString();
        $isDisallowed = in_array($functionName, self::DISALLOWED_FUNCTIONS, true);
        if (! $isDisallowed) {
            return [];
        }

        $message = sprintf(
            'マイグレーション内でアプリコンテナ(make / app / resolve)は使用できません。'
                .'マイグレーションはスキーマ変更のみを行います。データ移行・データ修正の要否は'
                .'人間が判断する事項であり、エージェントが判断して用意してはいけません。'
                .'人間から指示があった場合のみ %s 配下に作成してください。',
            $this->oneTimeCommandDir,
        );
        $line = $node->getStartLine();

        return [
            RuleErrorBuilder::message($message)
                ->identifier('migration.noAppContainer')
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
}
