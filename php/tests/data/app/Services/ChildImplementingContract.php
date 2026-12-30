<?php

declare(strict_types=1);

namespace App\Services;

/**
 * 子クラスの説明である。
 */
final class ChildImplementingContract extends ParentWithPrivateRun implements RunContract
{
    public function run(): void
    {
    }
}
