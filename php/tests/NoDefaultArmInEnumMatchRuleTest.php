<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoDefaultArmInEnumMatchRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoDefaultArmInEnumMatchRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoDefaultArmInEnumMatchRule>
 */
final class NoDefaultArmInEnumMatchRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoDefaultArmInEnumMatchRule;
    }

    public function test_enum判別式のmatchに書かれたdefaultアームを検知する(): void
    {
        $message = 'enum を判別式に取る match に default アームは書けません。全 case を列挙してください。'
            .'default があると enum に語彙を追加した際に未対応箇所が暗黙のフォールバックへ流れ、'
            .'PHPStan 本体の未処理 case 検出(match.expr.unhandled)が行われなくなります';

        $this->analyse([
            __DIR__.'/data/no_default_arm_violations.php',
        ], [
            [$message, 16],
        ]);
    }
}
