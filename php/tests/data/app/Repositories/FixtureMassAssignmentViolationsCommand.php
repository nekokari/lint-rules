<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Repositories;

use App\Models\Order;
use App\Models\OrderDetail;

/**
 * NoMassAssignmentInRepositoryRule の違反 fixture 用 RepositoryCommand。
 * mass assignment 系 API の呼び出しを意図的に含むためリポジトリの PHPStan 解析から除外されている
 * (phpstan.neon の excludePaths)。
 */
final class FixtureMassAssignmentViolationsCommand
{
    public function store(array $attributes): Order
    {
        return Order::create($attributes);
    }

    public function fillExisting(Order $order): Order
    {
        $order->fill(['name' => 'fixture']);

        return $order;
    }

    public function firstOrCreateBySku(string $sku): OrderDetail
    {
        return OrderDetail::query()->firstOrCreate(['sku' => $sku]);
    }

    public function updateViaBuilder(Order $order): int
    {
        return OrderDetail::query()->update(['name' => 'fixture']);
    }
}
