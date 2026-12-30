<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireDatetimeCastForAtColumnRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireDatetimeCastForAtColumnRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RequireDatetimeCastForAtColumnRule>
 */
final class RequireDatetimeCastForAtColumnRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RequireDatetimeCastForAtColumnRule(self::createReflectionProvider());
    }

    public function test_datetime系castの無い_at接尾プロパティを検知する(): void
    {
        $message = static fn (string $class, string $column): string => $class
            .'::$'.$column.' に datetime 系 cast が定義されていません。casts() に \''
            .$column.'\' => \'datetime\' を追加してください(時刻列は Carbon として取得できる必要があります)。';

        $this->analyse([
            __DIR__.'/data/app/Models/FixtureAtColumnWithDateCastModel.php',
            __DIR__.'/data/app/Models/FixtureAtColumnWithoutCastModel.php',
            __DIR__.'/data/require_datetime_cast_base_model_violations.php',
        ], [
            [$message('Tests\\Unit\\PHPStan\\data\\app\\Models\\FixtureAtColumnWithDateCastModel', 'archived_at'), 9],
            [$message('Tests\\Unit\\PHPStan\\data\\app\\Models\\FixtureAtColumnWithoutCastModel', 'published_at'), 9],
            [$message('Illuminate\\Database\\Eloquent\\Model', 'published_at'), 7],
        ]);
    }

    public function test_datetime系cast定義済みと自動cast対象列とmodel以外を誤検知しない(): void
    {
        $this->analyse([
            __DIR__.'/data/app/Models/FixtureDatetimeCastValidModel.php',
            __DIR__.'/data/app/Models/FixtureCastsMethodValidModel.php',
            __DIR__.'/data/app/Models/FixtureAutoDatetimeColumnsModel.php',
            __DIR__.'/data/app/Services/FixtureNonModelWithAtColumn.php',
        ], []);
    }

    public function test_carbon型表記の_at接尾以外の列のcast定義漏れを検知する(): void
    {
        $message = 'Tests\\Unit\\PHPStan\\data\\app\\Models\\FixtureDatetimeTypedColumnModel'
            .'::$starts_on に datetime 系 cast が定義されていません。casts() に \'starts_on\' => \'datetime\' を'
            .'追加してください(時刻列は Carbon として取得できる必要があります)。';

        $this->analyse([
            __DIR__.'/data/app/Models/FixtureDatetimeTypedColumnModel.php',
        ], [
            [$message, 10],
        ]);
    }
}
