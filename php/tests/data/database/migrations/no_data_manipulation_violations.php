<?php

declare(strict_types=1);

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\Unit\PHPStan\data\app\Models\FixtureSampleModel;
use Tests\Unit\PHPStan\data\app\Services\FixtureSampleBackfill;

// NoDataManipulationInMigrationRule の違反 fixture。マイグレーション内の許可リスト外の
// DB 層操作を 1 行 1 エラーで再現する(連鎖呼び出しの行のみ同一行 2 エラー)。
// 基底 Illuminate\Database\Eloquent\Model 自身の静的呼び出し・インスタンス化も継承クラスと同じく検知対象。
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
        $query = DB::table('sample_table');
        $query->insert(['name' => 'sample']);
        $query->get();
        DB::insert('insert into sample_table (name) values (?)', ['sample']);
        DB::transaction(function (): void {});
        DB::unprepared('delete from sample_table');
        DB::getPdo();
        FixtureSampleModel::make(['name' => 'sample'])->saveOrFail();
        FixtureSampleModel::create(['name' => 'sample']);
        FixtureSampleModel::find(1);
        $builder = FixtureSampleModel::query();
        $builder->get();
        $fixtureModel = new FixtureSampleModel;
        $fixtureModel->save();
        $fixtureModel->touch();
        Model::query();
        new Model;
        $conn = DB::connection();
        $conn->table('stays');
        $conn->insert(['name' => 'sample']);
        $conn->getConfig('name');
        $conn->select('select * from stays');
        (new FixtureSampleBackfill)->run();
        FixtureSampleBackfill::runAll();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sample_table');
        (new FixtureSampleBackfill)->restore();
    }
};
