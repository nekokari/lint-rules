<?php

declare(strict_types=1);

namespace App\Services;

/**
 * 実行契約の説明である。
 */
interface RunContract
{
    /**
     * 実行処理の説明である。
     */
    public function run(): void;
}
