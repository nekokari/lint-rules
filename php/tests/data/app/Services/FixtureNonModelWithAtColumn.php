<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Services;

/**
 * RequireDatetimeCastForAtColumnRule の非違反 fixture 用の Model 以外のクラス。
 * _at 接尾プロパティを持っていても Model 継承クラス・基底クラスでなければ
 * 検査対象外であることを再現する。
 * リポジトリの PHPStan 解析から除外されている(phpstan.neon の excludePaths)。
 *
 * @property string $published_at
 */
final class FixtureNonModelWithAtColumn {}
