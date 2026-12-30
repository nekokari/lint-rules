<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Repositories;

use App\Models\OrderFacilityReservation;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon as IlluminateCarbon;

/**
 * NoTimezoneConversionInRepositoryRule の違反 fixture 用 Repository。
 * Repository 内の UTC 変換・日時パースの違反形を意図的に含むため
 * リポジトリの PHPStan 解析から除外されている (phpstan.neon の excludePaths)。
 */
final class FixtureTimezoneConversionViolationsQuery
{
    public function convertStoredTime(OrderFacilityReservation $row): string
    {
        return $row->usage_start_at->copy()->setTimezone('UTC')->format('Y-m-d H:i:s');
    }

    public function shiftToLocal(string $value, string $timezone): Carbon
    {
        return Carbon::parse($value)->shiftTimezone($timezone);
    }

    public function parseOffsetInstant(): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('Y-m-d\TH:i:sP', '2026-11-10T10:00:00+09:00');
    }

    public function convertBoundary(IlluminateCarbon $boundary): IlluminateCarbon
    {
        return $boundary->copy()->utc();
    }

    public function convertNullable(?IlluminateCarbon $boundary): ?IlluminateCarbon
    {
        return $boundary?->setTimezone('UTC');
    }
}
