<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// NoDataManipulationInMigrationRule の非違反 fixture。マイグレーションで行ってよい DB 層操作は
// 許可リスト(テーブル定義の Schema 操作と $table-> の列・索引定義、DDL の門の DB::statement() と
// DB::connection()->statement()、driver 判定の門の DB::connection()->getDriverName())に限るため、
// Connection 経由の DDL の門と driver 判定の門の許可形状を、この許可リスト内だけで再現し、誤検知しないことを確認する。
// リポジトリの PHPStan 解析から除外されている(phpstan.neon の excludePaths)。

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::dropIfExists('sample_table');

        Schema::create('sample_table', function (Blueprint $table): void {
            $table->comment('サンプル');
            $table->id();
            $table->string('name');
            $table->foreignId('hotel_id')
                ->nullable()
                ->constrained('hotels')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->unique(['hotel_id', 'name']);
        });

        Schema::table('sample_table', function (Blueprint $table): void {
            $table->unique('name');
        });
        Schema::enableForeignKeyConstraints();
        Schema::disableForeignKeyConstraints();
        // 部分 UNIQUE 索引の DDL(docs/rules/migration.md「制約・索引の DDL パターン」節)
        DB::statement('create unique index uq_sample_table_hotel on sample_table (hotel_id) where hotel_id is not null');
        // Connection 経由の DDL もファサードの statement と同じ DDL の門で許可される
        DB::connection()->statement('create index i_sample_table_hotel on sample_table (hotel_id)');
        // driver 判定
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        if ($isSqlite) {
            DB::statement('create index i_sample_table_name on sample_table (name)');
            $this->runSampleDdl();
        }
        $hasNameColumn = Schema::hasColumn('sample_table', 'name');
        if ($hasNameColumn) {
            Schema::table('sample_table', function (Blueprint $table): void {
                $table->comment('サンプル');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sample_table');
    }

    private function runSampleDdl(): void
    {
        DB::statement('create index i_sample_table_name2 on sample_table (name)');
    }
};
