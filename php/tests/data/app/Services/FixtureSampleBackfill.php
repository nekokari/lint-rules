<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Services;

/**
 * NoDataManipulationInMigrationRule の fixture 用に、migration から委譲される任意クラスを再現する。
 * リポジトリの PHPStan 解析から除外されている(phpstan.neon の excludePaths)。
 */
final class FixtureSampleBackfill
{
    public function run(): void {}

    public function restore(): void {}

    public static function runAll(): void {}
}
