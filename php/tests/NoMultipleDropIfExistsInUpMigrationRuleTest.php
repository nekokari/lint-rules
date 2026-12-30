<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoMultipleDropIfExistsInUpMigrationRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoMultipleDropIfExistsInUpMigrationRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoMultipleDropIfExistsInUpMigrationRule>
 */
final class NoMultipleDropIfExistsInUpMigrationRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoMultipleDropIfExistsInUpMigrationRule;
    }

    public function test_up内の複数drop_if_existsを検知する(): void
    {
        $message = 'up() 内で dropIfExists を複数回呼び出すことは禁止されています。'
            .'1 マイグレーションにつき 1 テーブルとし、dropIfExists は Schema::create の直前に 1 回のみ置いてください(docs/rules/migration.md 参照)。';

        $this->analyse([__DIR__.'/data/database/migrations/no_multiple_drop_if_exists_violations.php'], [
            [$message, 12],
            [$message, 13],
        ]);
    }

    public function test_単数回とdown内と対象外パスを誤検知しない(): void
    {
        $this->analyse([__DIR__.'/data/database/migrations/no_multiple_drop_if_exists_valid.php'], []);
        $this->analyse([__DIR__.'/data/no_multiple_drop_if_exists_valid_outside.php'], []);
    }
}
