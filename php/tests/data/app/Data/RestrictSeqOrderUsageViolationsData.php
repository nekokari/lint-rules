<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Data;

use App\Services\SeqOrder\SeqOrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * RestrictSeqOrderUsageRule の違反 fixture 用クラス。
 */
final class RestrictSeqOrderUsageViolationsData
{
    public function run(SeqOrderService $service, Builder $query, Collection $items): void
    {
        $service->apply($query);
        $items->sortBy('sort_order');
        $items->sortByDesc('sort_order');
    }
}
