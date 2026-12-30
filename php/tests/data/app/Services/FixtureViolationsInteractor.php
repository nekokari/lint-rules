<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Services;

final class FixtureViolationsInteractor
{
    public function __construct(
        private FixtureDependentInteractor $dependent,
        private FixtureAnotherInteractor $another,
    ) {}

    public function handle(?FixtureDependentInteractor $nullable = null): void
    {
        $this->dependent->handle();
        $interactor = new FixtureDependentInteractor;
        FixtureDependentInteractor::ping();
        FixtureDependentInteractor::class;
        $this->loop();
        self::ping();
    }

    private function loop(): void {}
}
