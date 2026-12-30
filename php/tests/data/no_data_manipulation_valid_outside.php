<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

// NoDataManipulationInMigrationRule の非違反 fixture(migrations 配下以外)。
// マイグレーション配下以外のファイルでは Builder 経由データ操作が許可されるため
// 誤検知しないことの確認用。リポジトリの PHPStan 解析から除外されている
// (phpstan.neon の excludePaths)。

DB::table('sample_table')->insert(['name' => 'sample']);
