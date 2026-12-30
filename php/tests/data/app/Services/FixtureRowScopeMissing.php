<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Services;

use App\Repositories\AdminCrud\AdminCrudRepositoryQuery;
use App\Services\AdminCrud\Runtime\RowScope\ListRowScope;

/**
 * RequireRowScopeOnFindOrFailWithRule の違反 fixture 用クラス。
 * rowScope を渡さない findOrFailWith 呼び出しを意図的に含むため
 * リポジトリの PHPStan 解析から除外されている(phpstan.neon の excludePaths)。
 */
final class FixtureRowScopeMissing
{
    public function __construct(
        private readonly AdminCrudRepositoryQuery $repositoryQuery,
    ) {}

    /**
     * rowScope を渡さない呼び出しを再現する。
     *
     * @param  list<string>  $eagerLoads
     */
    public function find(string $modelClass, int $id, array $eagerLoads): mixed
    {
        return $this->repositoryQuery->findOrFailWith(
            modelClass: $modelClass,
            id: $id,
            eagerLoads: $eagerLoads,
            hotel: null,
            fixedScope: [],
        );
    }

    /**
     * リテラル null の rowScope は名前付き引数の代わりにならないことを再現する。
     *
     * @param  list<string>  $eagerLoads
     */
    public function findWithNullRowScope(string $modelClass, int $id, array $eagerLoads): mixed
    {
        return $this->repositoryQuery->findOrFailWith(
            modelClass: $modelClass,
            id: $id,
            eagerLoads: $eagerLoads,
            hotel: null,
            rowScope: null,
            fixedScope: [],
        );
    }

    /**
     * rowScope を変数で渡す呼び出しは通ることを再現する。
     *
     * @param  list<string>  $eagerLoads
     */
    public function findWithRowScope(
        ListRowScope $rowScope,
        string $modelClass,
        int $id,
        array $eagerLoads,
    ): mixed {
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
