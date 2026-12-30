<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoAppContainerInMigrationRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoAppContainerInMigrationRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoAppContainerInMigrationRule>
 */
final class NoAppContainerInMigrationRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoAppContainerInMigrationRule;
    }

    public function test_マイグレーション内のコンテナ解決を検知する(): void
    {
        $message = 'マイグレーション内でアプリコンテナ(make / app / resolve)は使用できません。'
            .'マイグレーションはスキーマ変更のみを行います。データ移行・データ修正の要否は'
            .'人間が判断する事項であり、エージェントが判断して用意してはいけません。'
            .'人間から指示があった場合のみ app/Console/Commands/OneTime/ 配下に作成してください。';

        $this->analyse([__DIR__.'/data/database/migrations/no_app_container_violations.php'], [
            [$message, 23],
        ]);
    }

    public function test_コンテナ解決なしと対象外パスを誤検知しない(): void
    {
        $this->analyse([__DIR__.'/data/database/migrations/no_app_container_valid.php'], []);
        $this->analyse([__DIR__.'/data/no_app_container_valid_outside.php'], []);
    }
}
