<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoDownMethodInMigrationRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoDownMethodInMigrationRule の検知・非検知を検証する。fixture に違反コードを含むため PHPStan 解析から excludePaths で除外。
 *
 * @extends RuleTestCase<NoDownMethodInMigrationRule>
 */
final class NoDownMethodInMigrationRuleTest extends RuleTestCase
{
    /** @var list<string> */
    private array $migrationPaths = ['/database/migrations/'];

    protected function getRule(): Rule
    {
        return new NoDownMethodInMigrationRule(
            migrationPaths: $this->migrationPaths,
        );
    }

    public function test_マイグレーション内のdown定義を検知する(): void
    {
        $message = 'マイグレーションに down() を定義することはできません。'
            .'マイグレーションは前進のみで適用し、元に戻す変更は新しいマイグレーションとして作成してください。';

        $this->analyse([__DIR__.'/data/database/migrations/no_down_method_violations.php'], [
            [$message, 14],
            [$message, 27],
        ]);
    }

    public function test_down定義なしと対象外パスを誤検知しない(): void
    {
        $this->analyse([__DIR__.'/data/database/migrations/no_down_method_valid.php'], []);
        $this->analyse([__DIR__.'/data/no_down_method_outside.php'], []);
    }

    public function test_カスタムマイグレーションパスを差し替えられる(): void
    {
        $this->migrationPaths = ['/custom/migrations/'];
        $message = 'マイグレーションに down() を定義することはできません。'
            .'マイグレーションは前進のみで適用し、元に戻す変更は新しいマイグレーションとして作成してください。';
        $this->analyse([__DIR__.'/data/custom/migrations/no_down_method_custom.php'], [
            [$message, 14],
            [$message, 27],
        ]);
        $this->analyse([__DIR__.'/data/database/migrations/no_down_method_violations.php'], []);
    }
}
