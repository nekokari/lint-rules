<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Services;

use App\Services\FrontViewable\FrontViewableCondition;

/**
 * RestrictFrontViewableConditionRule の違反 fixture 用クラス。
 * Service 層での公開条件の生成を意図的に含むためリポジトリの PHPStan 解析から除外されている
 * (phpstan.neon の excludePaths)。
 */
final class FixtureFrontViewableViolation
{
    /**
     * current() ファクトリの呼び出しを再現する。
     */
    public function condition(): FrontViewableCondition
    {
        return FrontViewableCondition::current();
    }

    /**
     * new での生成を再現する。
     */
    public function customCondition(): FrontViewableCondition
    {
        return new FrontViewableCondition(now: now(), isTest: false);
    }
}
