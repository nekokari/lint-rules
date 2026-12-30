<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Services;

final class FixtureValidInteractor
{
    public function __construct(
        private FixtureDependentService $service,
    ) {}

    public function handle(?FixtureDependentService $optional = null): void
    {
        $this->service->assist();
        $this->assist();
        $service = new FixtureDependentService;
        FixtureDependentService::class;
    }

    private function assist(): void {}
}
