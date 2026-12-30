<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Services;

use App\Services\FrontViewable\FrontViewableCondition;

/**
 * RestrictFrontViewableConditionRule の非検知 fixture 用クラス。
 * Interactor を接尾に持つファイルは生成を許可されることを再現する。
 */
final class FixtureFrontViewableValidInteractor
{
    /**
     * Interactor での生成は許可されることを再現する。
     */
    public function condition(): FrontViewableCondition
    {
        return FrontViewableCondition::current();
    }
}
