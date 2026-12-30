<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Repositories;

use App\Models\Order;

/**
 * NoGenericArrayParameterInRepositoryRule の非検知 fixture 用 RepositoryCommand。
 * 値型の確定した配列引数と型付き引数のみを含む。
 */
final class FixtureGenericArrayValidCommand
{
    /**
     * 値型の確定した配列引数は許容される。
     *
     * @param  list<string>  $skus
     */
    public function attachSkus(Order $order, array $skus): void {}

    /**
     * キーと値の型が確定した配列引数は許容される。
     *
     * @param  array<string, int>  $quantities
     */
    public function applyQuantities(Order $order, array $quantities): void {}
}
