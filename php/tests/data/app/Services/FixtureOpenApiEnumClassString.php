<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Services;

use OpenApi\Attributes\Property;
use OpenApi\Attributes\Schema;

/**
 * RequireOpenApiEnumClassStringRule の fixture 用クラス。
 * ルール違反コードを意図的に含むためリポジトリの PHPStan 解析から除外されている
 * (phpstan.neon の excludePaths)。
 */
final class FixtureOpenApiEnumClassString
{
    /**
     * enum 参照は許可されることを再現する。
     */
    public function validEnumReference(): Schema
    {
        return new Schema(enum: FixtureOpenApiVocabulary::class);
    }

    /**
     * enum でないクラスの class-string 参照を意図的に含む。
     */
    public function nonEnumReference(): Schema
    {
        return new Schema(enum: FixtureOpenApiNonEnumVocabulary::class);
    }

    /**
     * case 値の列挙は許可されることを再現する。
     */
    public function validCaseList(): Property
    {
        return new Property(property: 'kind', enum: [FixtureOpenApiVocabulary::Standard->value]);
    }

    /**
     * 文字列リテラルは既存どおり違反になることを再現する。
     */
    public function literalReference(): Property
    {
        return new Property(property: 'kind', enum: ['standard']);
    }

    /**
     * 位置引数の文字列リテラルは違反になることを再現する。
     */
    public function positionalLiteralProperty(): Property
    {
        return new Property('kind', null, null, null, null, 'standard');
    }

    /**
     * 位置引数の文字列リテラルは違反になることを再現する。
     */
    public function positionalLiteralSchema(): Schema
    {
        return new Schema(null, null, null, null, null, null, 'standard');
    }

    /**
     * 位置引数の enum 参照は許可されることを再現する。
     */
    public function positionalValidSchema(): Schema
    {
        return new Schema(null, null, null, null, null, null, FixtureOpenApiVocabulary::class);
    }
}
