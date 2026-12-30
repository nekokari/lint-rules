<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Http\Controllers\Admin;

use App\Services\AdminCrud\OpenApi\AdminOpenApiRef;
use OpenApi\Attributes\Get;
use OpenApi\Attributes\Post;

/**
 * RequireOpenApiSecurityRule の非検知 fixture 用コントローラー。
 * security 宣言付きの OpenAPI 操作を再現する。
 */
final class FixtureAdminSecurityValidController
{
    #[Get(security: AdminOpenApiRef::SESSION_SECURITY)]
    public function __invoke(): void {}

    #[Post(security: AdminOpenApiRef::MUTATION_SECURITY)]
    public function store(): void {}
}
