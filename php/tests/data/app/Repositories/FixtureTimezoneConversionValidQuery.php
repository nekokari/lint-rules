<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Repositories;

use App\Models\Order;
use App\Models\OrderFacilityReservation;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * NoTimezoneConversionInRepositoryRule の正常 fixture 用 Repository。
 * 呼び出し元が UTC に正規化した日時をそのまま比較へ渡す形を意図的に含む。
 */
final class FixtureTimezoneConversionValidQuery
{
    /**
     * @param  Builder<Order>  $query
     */
    public function filterByUsageEnd(Builder $query, CarbonInterface $usageEndUtc): void
    {
        $query->where('usage_end_at', '>', $usageEndUtc);
    }

    public function filterByCreatedWindow(
        CarbonInterface $windowStartUtc,
        CarbonInterface $windowEndUtc,
    ): Collection {
        return OrderFacilityReservation::query()
            ->whereBetween('created_at', [$windowStartUtc, $windowEndUtc])
            ->get();
    }
}
