<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireMergeValidationRulesOnDataWithRulesRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireMergeValidationRulesOnDataWithRulesRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RequireMergeValidationRulesOnDataWithRulesRule>
 */
final class RequireMergeValidationRulesOnDataWithRulesRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RequireMergeValidationRulesOnDataWithRulesRule;
    }

    public function test_rulesを持ち_merge_validation_rules属性の無い_dataを検知する(): void
    {
        $message = 'Tests\\Unit\\PHPStan\\data\\app\\Data\\FixtureMergeValidationRulesMissingData'
            .' は rules() を定義しているため #[MergeValidationRules] の付与が必要です。'
            .'未付与では検証属性や型からの自動ルール推論が破棄され、rules() の戻り値だけが検証に使われます。';

        $this->analyse([
            __DIR__.'/data/app/Data/FixtureMergeValidationRulesMissingData.php',
        ], [
            [$message, 14],
        ]);
    }

    public function test_merge_validation_rules属性付きの_dataを誤検知しない(): void
    {
        $this->analyse([
            __DIR__.'/data/app/Data/FixtureMergeValidationRulesPresentData.php',
        ], []);
    }
}
