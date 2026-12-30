<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

/**
 * RequireDatetimeCastForAtColumnRule の型表記検出 fixture 用 Model 継承クラス。
 * Carbon 型表記の _at 接尾以外の列に cast 宣言が無い状態を意図的に含むため
 * リポジトリの PHPStan 解析から除外されている(phpstan.neon の excludePaths)。
 *
 * @property string $label
 * @property Carbon $starts_on
 * @property Carbon|null $ends_on
 */
final class FixtureDatetimeTypedColumnModel extends Model
{
    /**
     * ends_on は datetime cast 済みで、starts_on は定義漏れを再現する。
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'ends_on' => 'datetime',
        ];
    }
}
