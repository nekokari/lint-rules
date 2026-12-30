<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Repositories;

use App\Models\Order;

/**
 * NoGenericArrayParameterInRepositoryRule の違反 fixture 用 RepositoryCommand。
 * 値型未確定の配列引数を意図的に含むためリポジトリの PHPStan 解析から除外されている
 * (phpstan.neon の excludePaths)。
 */
final class FixtureGenericArrayViolationsCommand
{
    public function storeByAttributes(array $attributes): Order
    {
        $order = new Order;
        $order->name = (string) ($attributes['name'] ?? '');

        return $order;
    }

    /**
     * 入れ子の mixed 配列も検出対象であることを再現する。
     *
     * @param  array<string, mixed>  $payload
     */
    public function importPayload(array $payload): void {}
}
