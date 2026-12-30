<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Services;

use App\Repositories\AdminCrud\AdminCrudRepositoryQuery;
use App\Services\AdminCrud\Runtime\RowScope\ListRowScope;

/**
 * RequireRowScopeOnFindOrFailWithRule の非検知 fixture 用クラス。
 * rowScope を名前付き引数の変数で渡す呼び出しを再現する。
 */
final class FixtureRowScopeValid
{
    public function __construct(
        private readonly AdminCrudRepositoryQuery $repositoryQuery,
    ) {}

    /**
     * rowScope を変数で渡す呼び出しは行スコープ未実装リソースの null を含めて通る。
     *
     * @param  list<string>  $eagerLoads
     */
    public function findWithRowScope(ListRowScope $rowScope, string $modelClass, int $id, array $eagerLoads): mixed
    {
        return $this->repositoryQuery->findOrFailWith(
            modelClass: $modelClass,
            id: $id,
            eagerLoads: $eagerLoads,
            hotel: null,
            rowScope: $rowScope,
            fixedScope: [],
        );
    }
}
