<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoGenericArrayParameterInRepositoryRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoGenericArrayParameterInRepositoryRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoGenericArrayParameterInRepositoryRule>
 */
final class NoGenericArrayParameterInRepositoryRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoGenericArrayParameterInRepositoryRule;
    }

    public function test_値型未確定の配列引数を検知する(): void
    {
        $message = static fn (string $parameter): string => 'Repository のメソッドは値の型が確定していない'
            .'配列・iterable を引数に取れません($'.$parameter.')。'
            .'属性配列ではなく個別の型付き引数で受け、属性はメソッド内で 1 つずつ設定してください。'
            .'JSON カラム値のような正当な単一属性値の場合は phpstan.neon の ignoreErrors に理由を明記して除外してください。'
            .'詳細は docs/rules/api-conventions.md「レイヤードアーキテクチャ規約」参照。';

        $this->analyse([
            __DIR__.'/data/app/Repositories/FixtureGenericArrayViolationsCommand.php',
        ], [
            [$message('attributes'), 16],
            [$message('payload'), 29],
        ]);
    }

    public function test_値型の確定した配列引数を誤検知しない(): void
    {
        $this->analyse([
            __DIR__.'/data/app/Repositories/FixtureGenericArrayValidCommand.php',
        ], []);
    }
}
