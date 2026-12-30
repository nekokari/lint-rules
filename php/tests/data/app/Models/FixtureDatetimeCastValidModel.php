<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * RequireDatetimeCastForAtColumnRule の非違反 fixture 用 Model 継承クラス。
 * $casts プロパティによる datetime 系 cast の定義を再現する。
 * リポジトリの PHPStan 解析から除外されている(phpstan.neon の excludePaths)。
 *
 * @property string $published_at
 * @property string $graded_at
 */
final class FixtureDatetimeCastValidModel extends Model
{
    /**
     * datetime 系(引数なし・immutable)の cast をプロパティ形式で定義する。
     *
     * @var array<string, string>
     */
    protected $casts = [
        'published_at' => 'datetime',
        'graded_at' => 'immutable_datetime',
    ];
}
