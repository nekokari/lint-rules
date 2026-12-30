<?php

declare(strict_types=1);

namespace App\Services\AdminCrud\Interactor;

use App\Repositories\AdminCrud\AdminCrudRepositoryQuery;

final class StoreInteractor
{
    public function __construct(
        private readonly AdminCrudRepositoryQuery $repositoryQuery,
    ) {}

    public function handle(string $modelClass, int $id): mixed
    {
        return $this->repositoryQuery->findOrFailWith(
            modelClass: $modelClass,
            id: $id,
            eagerLoads: [],
            hotel: null,
            fixedScope: [],
        );
    }
}
