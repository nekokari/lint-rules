<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data;

/**
 * NoCoverageIgnoreRule の違反 fixture 用クラス。無視アノテーションを意図的に含むため
 * リポジトリの PHPStan 解析から除外されている(phpstan.neon の excludePaths)。
 *
 * @codeCoverageIgnore
 */
final class NoCoverageIgnoreViolations
{
    /**
     * メソッドの DocBlock に無視アノテーションを書いた状態を再現する。
     *
     * @codeCoverageIgnore
     */
    public function run(): void {}
}
