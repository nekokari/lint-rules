<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * RequireDatetimeCastForAtColumnRule の違反 fixture 用 Model 継承クラス。
 * _at 接尾プロパティに cast 宣言が無い状態を再現する。
 * ルール違反コードを意図的に含むためリポジトリの PHPStan 解析から除外されている
 * (phpstan.neon の excludePaths)。
 *
 * @property string $name
 * @property string $published_at
 */
final class FixtureAtColumnWithoutCastModel extends Model {}
