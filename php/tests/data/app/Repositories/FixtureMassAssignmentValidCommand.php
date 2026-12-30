<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Repositories;

use App\Models\Order;
use App\Models\OrderDetail;

/**
 * NoMassAssignmentInRepositoryRule の非検知 fixture 用 RepositoryCommand。
 * new + 1 属性ずつの代入 + save() の規約に沿った形を再現する。
 */
final class FixtureMassAssignmentValidCommand
{
    public function createForOrder(Order $order, string $sku): OrderDetail
    {
        $detail = new OrderDetail;
        $detail->order_id = $order->id;
        $detail->sku = $sku;
        $detail->save();

        return $detail;
    }

    public function rename(OrderDetail $detail, string $sku): void
    {
        $detail->sku = $sku;
        $detail->save();
    }
}
