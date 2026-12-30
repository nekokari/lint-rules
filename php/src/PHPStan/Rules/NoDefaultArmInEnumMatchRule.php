<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Rules;

use PhpParser\Node;
use PhpParser\Node\Expr\Match_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<Match_>
 */
final readonly class NoDefaultArmInEnumMatchRule implements Rule
{
    public function getNodeType(): string
    {
        return Match_::class;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    public function processNode(Node $node, Scope $scope): array
    {
        $isEnumScrutinee = $scope->getType($node->cond)->isEnum()->yes();
        if (! $isEnumScrutinee) {
            return [];
        }

        $errors = [];
        foreach ($node->arms as $arm) {
            $isDefaultArm = $arm->conds === null;
            if (! $isDefaultArm) {
                continue;
            }

            $message = 'enum を判別式に取る match に default アームは書けません。全 case を列挙してください。'
                .'default があると enum に語彙を追加した際に未対応箇所が暗黙のフォールバックへ流れ、'
                .'PHPStan 本体の未処理 case 検出(match.expr.unhandled)が行われなくなります';
            $line = $arm->getStartLine();

            $errors[] = RuleErrorBuilder::message($message)
                ->identifier('enum.matchDefaultArm')
                ->line($line)
                ->build();
        }

        return $errors;
    }
}
