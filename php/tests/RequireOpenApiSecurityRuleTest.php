<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireOpenApiSecurityRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireOpenApiSecurityRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RequireOpenApiSecurityRule>
 */
final class RequireOpenApiSecurityRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RequireOpenApiSecurityRule;
    }

    public function test_security宣言の無いadmin操作を検知する(): void
    {
        $message = 'OpenApi\Attributes\Get 操作に security の宣言がありません。GET 系は AdminOpenApiRef::SESSION_SECURITY、'
            .'POST / PUT / PATCH / DELETE 系は AdminOpenApiRef::MUTATION_SECURITY を指定してください。'
            .'認証不要な操作は AdminOpenApiRef::CSRF_SECURITY で明示してください。'
            .'未指定では生成 spec 上で公開エンドポイントとして出力されます';

        $this->analyse([
            __DIR__.'/data/app/Http/Controllers/Admin/FixtureAdminSecurityViolationsController.php',
        ], [
            [$message, 17],
        ]);
    }

    public function test_security宣言付きのadmin操作を誤検知しない(): void
    {
        $this->analyse([
            __DIR__.'/data/app/Http/Controllers/Admin/FixtureAdminSecurityValidController.php',
        ], []);
    }
}
