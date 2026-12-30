<?php

declare(strict_types=1);

// NoAppContainerInMigrationRule の非違反 fixture(migrations 配下以外)。マイグレーション
// 配下以外のファイルではコンテナ解決が許可されるため誤検知しないことの確認用。
// リポジトリの PHPStan 解析から除外されている(phpstan.neon の excludePaths)。

$sample = make(stdClass::class);
$app = app();
