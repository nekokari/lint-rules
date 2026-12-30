<?php

declare(strict_types=1);

namespace App\Services\SeqOrder;

/**
 * NoRawSortOrderOrderingRule の非検知 fixture 用クラス。適用先クラス内は直書きを許す。
 */
final class SeqOrderService
{
    public function run(object $query): void
    {
        $query->orderBy('sort_order');
    }
}

/**
 * 表示順以外と昇順の既定ソートの fixture 用クラス。
 */
final class NoRawSortOrderOrderingValidOther
{
    public function run(object $query, object $list): void
    {
        $query->orderBy('name');
        $list->defaultSort('sort_order');
        $list->defaultSort('sort_order', 'asc');
        $list->defaultSort('name', 'desc');
        $query->orderBy(...);
    }
}
