<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Data;

use Spatie\LaravelData\Data;

/**
 * RequireMergeValidationRulesOnDataWithRulesRule の違反 fixture 用 Data クラス。
 * rules() を持ち MergeValidationRules 属性を持たない状態を意図的に含むため
 * リポジトリの PHPStan 解析から除外されている(phpstan.neon の excludePaths)。
 */
final class FixtureMergeValidationRulesMissingData extends Data
{
    public function __construct(
        public readonly string $name,
    ) {}

    /**
     * 属性ルールの推論を破棄する rules() 定義を意図的に持つ。
     *
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return ['name' => ['required']];
    }
}
