<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * RequireDatetimeCastForAtColumnRule の非違反 fixture 用 Model 継承クラス。
 * Laravel 本体が自動で datetime cast を適用する列(created_at / updated_at / deleted_at)と、
 * リレーション等を示す property-read タグが検査対象外であることを再現する。
 * リポジトリの PHPStan 解析から除外されている(phpstan.neon の excludePaths)。
 *
 * @property string $created_at
 * @property string $updated_at
 * @property string $deleted_at
 * @property-read FixtureAtColumnWithoutCastModel $reviewer_published_at
 */
final class FixtureAutoDatetimeColumnsModel extends Model {}
