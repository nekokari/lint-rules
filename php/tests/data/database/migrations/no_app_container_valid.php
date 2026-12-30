<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// NoAppContainerInMigrationRule の非違反 fixture。コンテナ解決を含まないスキーマ変更のみの
// マイグレーションと、migrations 配下以外のファイルでのコンテナ解決は誤検知しない。
// リポジトリの PHPStan 解析から除外されている(phpstan.neon の excludePaths)。

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sample_table', function (Blueprint $table): void {
            $table->comment('サンプル');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sample_table');
    }
};
