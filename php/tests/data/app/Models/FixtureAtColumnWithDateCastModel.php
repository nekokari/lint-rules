<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * RequireDatetimeCastForAtColumnRule の違反 fixture 用 Model 継承クラス。
 * _at 接尾プロパティに時刻を保持しない date 系 cast を定義した状態を再現する。
 * ルール違反コードを意図的に含むためリポジトリの PHPStan 解析から除外されている
 * (phpstan.neon の excludePaths)。
 *
 * @property string $archived_at
 */
final class FixtureAtColumnWithDateCastModel extends Model
{
    /**
     * date 系 cast は取得時に時刻が 00:00:00 になるため datetime 系 cast の要件を満たさない。
     *
     * @var array<string, string>
     */
    protected $casts = [
        'archived_at' => 'date',
    ];
}
