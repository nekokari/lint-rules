<?php

declare(strict_types=1);

namespace App\Services;

/**
 * 子クラスの説明である。
 */
final class ChildService extends ParentService
{
    #[\Override]
    public function run(): void
    {
    }
}
