<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Repositories;

use App\Models\Order;

/**
 * NoCrudVerbMethodInRepositoryRule の非検知 fixture 用 RepositoryCommand。目的別メソッド名のみを持つ。
 */
final class FixtureCrudVerbValidCommand
{
    public function createPublished(Order $order): void {}

    public function updateName(Order $order): void {}

    public function deleteForResource(Order $order): void {}
}
