<?php

declare(strict_types=1);

namespace App\Models {

    use App\Services\SeqOrder\SeqOrderService;
    use Illuminate\Database\Eloquent\Relations\BelongsToMany;
    use Illuminate\Database\Eloquent\Relations\HasMany;

    /**
     * RestrictSeqOrderUsageRule の非検知 fixture 用クラス。モデル定義内はリレーション適用を許す。
     */
    final class RestrictSeqOrderUsageValidModel
    {
        public function run(SeqOrderService $service, HasMany $hasMany, BelongsToMany $belongsToMany): void
        {
            $service->applyToHasMany($hasMany);
            $service->applyToBelongsToMany($belongsToMany);
        }
    }
}

namespace App\Repositories\Sample {

    use App\Services\SeqOrder\SeqOrderService;
    use Illuminate\Database\Eloquent\Builder;

    /**
     * RestrictSeqOrderUsageRule の非検知 fixture 用クラス。ルートクエリへの適用は許す。
     */
    final class RestrictSeqOrderUsageValidQuery
    {
        public function run(SeqOrderService $service, Builder $query): void
        {
            $service->apply($query);
        }
    }
}

namespace App\Services\Sample {

    /**
     * RestrictSeqOrderUsageRule の非検知 fixture 用クラス。SeqOrderService 以外の生成は許す。
     */
    final class RestrictSeqOrderUsageValidNew
    {
        public function runNew(string $dynamicClassName): void
        {
            $anonymous = new class {};
            $dynamic = new $dynamicClassName;
            $other = new \stdClass;
        }
    }
}
