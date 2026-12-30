<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Stmt\Use_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Use_>
 */
final class NoUselessUseRule implements Rule
{
    public function getNodeType(): string
    {
        return Use_::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $namespace = $scope->getNamespace();
        if ($namespace !== null) {
            return [];
        }

        /** @var Use_ $node */
        $errors = [];
        foreach ($node->uses as $useItem) {
            $hasAlias = $useItem->alias !== null;
            if ($hasAlias) {
                continue;
            }
            $importedName = $useItem->name->toString();
            $isCompoundName = str_contains($importedName, '\\');
            if ($isCompoundName) {
                continue;
            }
            $useKeyword = match ($node->type) {
                Use_::TYPE_FUNCTION => 'use function',
                Use_::TYPE_CONSTANT => 'use const',
                default => 'use',
            };
            $message = sprintf(
                '%s %s; は効果がありません(グローバル名前空間では非複合名の use は不要)。use 文を削除してください。',
                $useKeyword,
                $importedName,
            );
            $line = $useItem->getStartLine();
            $errors[] = RuleErrorBuilder::message($message)
                ->identifier('use.uselessNonCompoundName')
                ->line($line)
                ->build();
        }

        return $errors;
    }
}
