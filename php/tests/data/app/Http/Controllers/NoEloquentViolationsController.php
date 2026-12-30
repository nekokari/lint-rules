<?php

declare(strict_types=1);

namespace Tests\Unit\PHPStan\data\app\Http\Controllers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Tests\Unit\PHPStan\data\app\Models\FixtureSampleModel;

// NoEloquentInControllerOrInteractorRule の違反 fixture。Controller 配下の Eloquent への直接
// DB アクセスを 1 行 1 エラーで再現する。基底 Illuminate\Database\Eloquent\Model 自身の
// 静的呼び出しも継承クラスと同じく検知対象。
// リポジトリの PHPStan 解析から除外されている(phpstan.neon の excludePaths)。

final class NoEloquentViolationsController
{
    public function index(): void
    {
        FixtureSampleModel::query();
        Model::query();
        $query = DB::table('sample_table');
        $query->get();
        $fixtureModel = new FixtureSampleModel;
        $fixtureModel->save();
    }
}
