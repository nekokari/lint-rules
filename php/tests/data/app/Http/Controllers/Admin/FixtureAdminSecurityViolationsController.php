<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Http\Controllers\Admin;

use OpenApi\Attributes\Get;
use OpenApi\Attributes\Post;

/**
 * RequireOpenApiSecurityRule の違反 fixture 用コントローラー。
 * security 宣言の無い OpenAPI 操作を意図的に含むためリポジトリの PHPStan 解析から除外されている
 * (phpstan.neon の excludePaths)。
 */
final class FixtureAdminSecurityViolationsController
{
    #[Get]
    public function __invoke(): void {}

    #[Post]
    public function store(): void {}
}
