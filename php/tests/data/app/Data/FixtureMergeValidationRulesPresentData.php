<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Data;

use Spatie\LaravelData\Attributes\MergeValidationRules;
use Spatie\LaravelData\Data;

/**
 * RequireMergeValidationRulesOnDataWithRulesRule の非検知 fixture 用 Data クラス。
 * rules() に MergeValidationRules 属性が付与された状態を再現する。
 */
#[MergeValidationRules]
final class FixtureMergeValidationRulesPresentData extends Data
{
    public function __construct(
        public readonly string $name,
    ) {}

    /**
     * MergeValidationRules 属性付きの rules() 定義を再現する。
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['name' => ['required']];
    }
}
