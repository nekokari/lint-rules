<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// NoAppContainerInMigrationRule の違反 fixture。アプリコンテナ解決をマイグレーション内で行い、
// そのクラス経由でデータ操作を持ち込む形を再現する。リポジトリの PHPStan 解析から除外されている
// (phpstan.neon の excludePaths)。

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
        make(stdClass::class);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sample_table');
    }
};
