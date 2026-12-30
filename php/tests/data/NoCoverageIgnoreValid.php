<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data;

/**
 * NoCoverageIgnoreRule の非検知 fixture 用クラス。無視アノテーションを含まない。
 */
final class NoCoverageIgnoreValid
{
    /**
     * 無視アノテーションの無い通常メソッド。
     */
    public function run(): void {}
}
