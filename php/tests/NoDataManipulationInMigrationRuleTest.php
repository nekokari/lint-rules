<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoDataManipulationInMigrationRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoDataManipulationInMigrationRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoDataManipulationInMigrationRule>
 */
final class NoDataManipulationInMigrationRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoDataManipulationInMigrationRule;
    }

    public function test_マイグレーション内の許可リスト外の呼び出しを検知する(): void
    {
        $message = static fn (string $call): string => 'マイグレーション内で '.$call
            .' は許可されていません。migration はスキーマ操作のみです。'
            .'既存データへの値投入・変換は人間の指示がある場合に限り OneTime コマンドで行ってください。';

        $this->analyse([__DIR__.'/data/database/migrations/no_data_manipulation_violations.php'], [
            [$message('DB::table()'), 28],
            [$message('->insert()'), 29],
            [$message('->get()'), 30],
            [$message('DB::insert()'), 31],
            [$message('DB::transaction()'), 32],
            [$message('DB::unprepared()'), 33],
            [$message('DB::getPdo()'), 34],
            [$message('FixtureSampleModel::make()'), 35],
            [$message('->saveOrFail()'), 35],
            [$message('FixtureSampleModel::create()'), 36],
            [$message('FixtureSampleModel::find()'), 37],
            [$message('FixtureSampleModel::query()'), 38],
            [$message('->get()'), 39],
            [$message('new FixtureSampleModel()'), 40],
            [$message('->save()'), 41],
            [$message('->touch()'), 42],
            [$message('Model::query()'), 43],
            [$message('new Model()'), 44],
            [$message('DB::connection()->table()'), 46],
            [$message('DB::connection()->insert()'), 47],
            [$message('DB::connection()->getConfig()'), 48],
            [$message('DB::connection()->select()'), 49],
            [$message('new FixtureSampleBackfill()'), 50],
            [$message('->run()'), 50],
            [$message('FixtureSampleBackfill::runAll()'), 51],
            [$message('new FixtureSampleBackfill()'), 60],
            [$message('->restore()'), 60],
        ]);
    }

    public function test_許可リスト内の操作と対象外パスを誤検知しない(): void
    {
        $this->analyse([__DIR__.'/data/database/migrations/no_data_manipulation_valid.php'], []);
        $this->analyse([__DIR__.'/data/no_data_manipulation_valid_outside.php'], []);
    }
}
