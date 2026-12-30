<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data;

/**
 * NoDefaultArmInEnumMatchRule の違反 fixture 用 match 式。
 * ルール違反コードを意図的に含むためリポジトリの PHPStan 解析から除外されている
 * (phpstan.neon の excludePaths)。
 */
function fixtureDefaultArmLabel(FixtureDefaultArmStatus $status): string
{
    return match ($status) {
        FixtureDefaultArmStatus::Active => '有効',
        default => '終了',
    };
}

function fixtureNoDefaultArmLabel(FixtureDefaultArmStatus $status): string
{
    return match ($status) {
        FixtureDefaultArmStatus::Active => '有効',
        FixtureDefaultArmStatus::Closed => '終了',
    };
}
