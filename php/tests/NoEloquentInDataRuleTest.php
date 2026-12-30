<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoEloquentInDataRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoEloquentInDataRule の検知を検証する。
 *
 * @extends RuleTestCase<NoEloquentInDataRule>
 */
final class NoEloquentInDataRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoEloquentInDataRule(self::createReflectionProvider());
    }

    public function test_data配下のeloquentへの直接dbアクセスを検知する(): void
    {
        $message = static fn (string $reason): string => $reason
            .'は禁止されています。Data クラスからの DB アクセスは行わず、'
            .'Model からの変換は fromModel() 等の presenter メソッドでプロパティ読み取りのみにとどめてください'
            .'(docs/rules/api-conventions.md「禁止事項」参照)。';
        $fixtureModelClass = 'Tests\\Unit\\PHPStan\\data\\app\\Models\\FixtureSampleModel';

        $this->analyse([__DIR__.'/data/app/Data/NoEloquentViolationsData.php'], [
            [$message("Eloquent モデル $fixtureModelClass への静的呼び出し"), 20],
            [$message('Eloquent モデル Illuminate\Database\Eloquent\Model への静的呼び出し'), 21],
            [$message('DB ファサードの直接使用'), 22],
            [$message('Builder/Relation 経由の get() 呼び出し'), 23],
            [$message('Eloquent モデルへの save() 呼び出し'), 25],
        ]);
    }
}
