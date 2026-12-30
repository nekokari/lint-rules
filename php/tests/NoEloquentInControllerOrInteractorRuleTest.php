<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoEloquentInControllerOrInteractorRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoEloquentInControllerOrInteractorRule の検知を検証する。
 *
 * @extends RuleTestCase<NoEloquentInControllerOrInteractorRule>
 */
final class NoEloquentInControllerOrInteractorRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoEloquentInControllerOrInteractorRule(self::createReflectionProvider());
    }

    public function test_controller配下のeloquentへの直接dbアクセスを検知する(): void
    {
        $message = static fn (string $reason): string => $reason
            .'は禁止されています。Controller/Interactor からの Eloquent モデル操作は'
            .' Repository(Query/Command) に委譲してください(docs/rules/api-conventions.md「レイヤードアーキテクチャ規約」参照)。';
        $fixtureModelClass = 'Tests\\Unit\\PHPStan\\data\\app\\Models\\FixtureSampleModel';

        $this->analyse([__DIR__.'/data/app/Http/Controllers/NoEloquentViolationsController.php'], [
            [$message("Eloquent モデル $fixtureModelClass への静的呼び出し"), 20],
            [$message('Eloquent モデル Illuminate\Database\Eloquent\Model への静的呼び出し'), 21],
            [$message('DB ファサードの直接使用'), 22],
            [$message('Builder/Relation 経由の get() 呼び出し'), 23],
            [$message('Eloquent モデルへの save() 呼び出し'), 25],
        ]);
    }
}
