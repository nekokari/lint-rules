<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireNotNullTimestampsInMigrationRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireNotNullTimestampsInMigrationRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RequireNotNullTimestampsInMigrationRule>
 */
final class RequireNotNullTimestampsInMigrationRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RequireNotNullTimestampsInMigrationRule;
    }

    public function test_許可形を満たすcreateを検知しない(): void
    {
        $this->analyse([__DIR__.'/data/database/migrations/2026_12_15_require_not_null_timestamps_valid.php'], []);
    }

    public function test_timestamps呼び出しのcreateを検知する(): void
    {
        $invalid = $this->message();

        $this->analyse([__DIR__.'/data/database/migrations/2026_12_15_require_not_null_timestamps_violations.php'], [
            [$invalid, 19],
        ]);
    }

    private function message(): string
    {
        return 'マイグレーションの created_at と updated_at は直前の空行と直後の空行または callback の末尾で区切られた次の許可形で記述すること。'
            ."\n\n"
            .'            $table->timestamp(\'created_at\')->nullable(false)->comment(\'作成日時\');'."\n"
            .'            $table->timestamp(\'updated_at\')->nullable(false)->comment(\'更新日時\');'."\n"
            ."\n";
    }
}
