<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data;

/**
 * NoDefaultArmInEnumMatchRule の fixture 用 enum。PSR-4 で ReflectionProvider から解決できるように独立ファイルにする。
 */
enum FixtureDefaultArmStatus: string
{
    case Active = 'active';
    case Closed = 'closed';
}
