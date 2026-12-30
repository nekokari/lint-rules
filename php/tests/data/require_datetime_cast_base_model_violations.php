<?php

declare(strict_types=1);

namespace Illuminate\Database\Eloquent;

/**
 * RequireDatetimeCastForAtColumnRule の違反 fixture 用の基底 Model 宣言。
 * ルールの Model 判定はクラス名一致を含むため、基底 Illuminate\Database\Eloquent\Model
 * 自身の宣言も検査対象になり、cast 宣言が無い _at 接尾プロパティが検出される。
 * ルール違反コードを意図的に含むためリポジトリの PHPStan 解析から除外されている
 * (phpstan.neon の excludePaths)。
 *
 * @property string $published_at
 */
abstract class Model {}
