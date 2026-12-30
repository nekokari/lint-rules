<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data;

/**
 * NoRawSortOrderOrderingRule の違反 fixture 用クラス。
 */
final class NoRawSortOrderOrderingViolations
{
    public function run(object $query, object $list): void
    {
        $query->orderBy('sort_order');
        $query->orderByDesc('products.sort_order');
        $query->reorder('sort_order', 'desc');
        $query->orderByPivot('sort_order');
        $query->sortBy('sort_order');
        $list->defaultSort('sort_order', 'desc');
        self::orderBy('sort_order');
        $query->orderBy(direction: 'desc', column: 'sort_order');
        $list->defaultSort(direction: 'desc', field: 'sort_order');
        $query->orderBy(direction: 'desc', column: 'seq');
    }
}
