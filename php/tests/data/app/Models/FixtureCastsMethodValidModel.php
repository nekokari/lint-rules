<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Models;

use Illuminate\Database\Eloquent\Model;
use Override;

/**
 * RequireDatetimeCastForAtColumnRule の非違反 fixture 用 Model 継承クラス。
 * casts() メソッドによる datetime 系 cast の定義を再現する。
 * リポジトリの PHPStan 解析から除外されている(phpstan.neon の excludePaths)。
 *
 * @property string $published_at
 * @property string $archived_at
 */
final class FixtureCastsMethodValidModel extends Model
{
    /**
     * datetime 系(引数付き・custom)の cast をメソッド形式で定義する。
     *
     * @return array<string, string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime:Y-m-d H:i:s',
            'archived_at' => 'custom_datetime',
        ];
    }
}
