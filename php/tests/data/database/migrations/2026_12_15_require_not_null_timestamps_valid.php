<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// RequireNotNullTimestampsInMigrationRule の非違反 fixture。2026_12_04 以降の create で
// 前後の空行で区切られた許可形の created_at / updated_at を定義している。

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sample_table', function (Blueprint $table): void {
            $table->id();

            $table->timestamp('created_at')->nullable(false)->comment('作成日時');
            $table->timestamp('updated_at')->nullable(false)->comment('更新日時');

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
