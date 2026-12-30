<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireRowScopeOnFindOrFailWithRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireRowScopeOnFindOrFailWithRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RequireRowScopeOnFindOrFailWithRule>
 */
final class RequireRowScopeOnFindOrFailWithRuleTest extends RuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        require_once __DIR__.'/data/app/Services/FixtureRowScopeAllowedInteractor.php';
    }

    protected function getRule(): Rule
    {
        return new RequireRowScopeOnFindOrFailWithRule;
    }

    public function test_row_scopeのない呼び出しとリテラルnullを検知する(): void
    {
        $this->analyse([
            __DIR__.'/data/app/Services/FixtureRowScopeMissing.php',
        ], [
            [RequireRowScopeOnFindOrFailWithRule::MESSAGE, 28],
            [RequireRowScopeOnFindOrFailWithRule::MESSAGE, 44],
        ]);
    }

    public function test_row_scopeを名前付き引数の変数で渡す呼び出しを誤検知しない(): void
    {
        $this->analyse([
            __DIR__.'/data/app/Services/FixtureRowScopeValid.php',
        ], []);
    }

    public function test_許可リストの呼び出し元クラスを誤検知しない(): void
    {
        $this->analyse([
            __DIR__.'/data/app/Services/FixtureRowScopeAllowedInteractor.php',
        ], []);
    }
}
