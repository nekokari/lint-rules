<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * NoDataManipulationInMigrationRule の fixture 用 Model 継承クラス。
 * ルールが静的書き込みを検出する対象の型を Tests\ 配下の PSR-4 名前空間で提供する。
 * ルール単体テストの RuleTestCase コンテナは larastan を読み込まないため、__callStatic で
 * 転送される make() の戻り型を @method で宣言する(実解析環境では larastan が解決する)。
 * リポジトリの PHPStan 解析から除外されている(phpstan.neon の excludePaths)。
 *
 * @method static static make(array $attributes = [])
 */
final class FixtureSampleModel extends Model {}
