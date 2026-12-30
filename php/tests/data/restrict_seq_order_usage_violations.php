<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data;

use App\Services\SeqOrder\SeqOrderService;
use App\Services\SeqOrder\SeqOrderService as SeqOrderServiceAlias;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * RestrictSeqOrderUsageRule の違反 fixture 用クラス。
 */
final class RestrictSeqOrderUsageViolations
{
    public function run(SeqOrderService $service, HasMany $hasMany, BelongsToMany $belongsToMany, Builder $query): void
    {
        $service->applyToHasMany($hasMany);
        $service->applyToBelongsToMany($belongsToMany);
        $service->apply($query);
        $direct = new SeqOrderService;
        $aliased = new SeqOrderServiceAlias;
    }
}
