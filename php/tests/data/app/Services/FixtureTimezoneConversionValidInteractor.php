<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Services;

use Carbon\Carbon;

/**
 * NoTimezoneConversionInRepositoryRule の Repository 外の正常 fixture 用 Interactor。
 * 同じタイムゾーン変換・日時パースが Repository 外では許可されることを示す。
 */
final class FixtureTimezoneConversionValidInteractor
{
    public function resolveUtcWindow(string $monthText, string $timezone): array
    {
        $monthStartLocal = Carbon::parse($monthText.'-01')->shiftTimezone($timezone)->startOfDay();
        $monthEndUtc = $monthStartLocal->copy()->addMonth()->setTimezone('UTC');

        return [$monthStartLocal->setTimezone('UTC'), $monthEndUtc];
    }
}
