<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RestrictFrontViewableConditionRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RestrictFrontViewableConditionRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RestrictFrontViewableConditionRule>
 */
final class RestrictFrontViewableConditionRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RestrictFrontViewableConditionRule;
    }

    public function test_service配下での公開条件の生成を検知する(): void
    {
        $message = 'FrontViewableCondition はここで生成できません。公開条件はリクエスト密接箇所'
            .'(FormRequest・Controller・Interactor)でのみ生成し、Service や Repository には生成済みの値を渡してください。';

        $this->analyse([
            __DIR__.'/data/app/Services/FixtureFrontViewableViolation.php',
        ], [
            [$message, 21],
            [$message, 29],
        ]);
    }

    public function test_interactor配下での生成を誤検知しない(): void
    {
        $this->analyse([
            __DIR__.'/data/app/Services/FixtureFrontViewableValidInteractor.php',
        ], []);
    }
}
