<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Services;

final class FixtureNonInteractorCollaborator
{
    public function __construct(
        private FixtureValidInteractor $interactor,
    ) {}

    public function run(): void
    {
        $this->interactor->handle();
    }
}
