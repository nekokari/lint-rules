<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Repositories;

use App\Models\Order;

/**
 * NoCrudVerbMethodInRepositoryRule の違反 fixture 用 RepositoryCommand。
 * CRUD 動詞そのままのメソッド名を意図的に含むためリポジトリの PHPStan 解析から除外されている
 * (phpstan.neon の excludePaths)。
 */
final class FixtureCrudVerbViolationsCommand
{
    public function create(Order $order): void {}

    public function update(Order $order): void {}

    public function delete(Order $order): void {}
}
