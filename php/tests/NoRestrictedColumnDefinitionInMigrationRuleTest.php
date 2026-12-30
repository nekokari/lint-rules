<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoRestrictedColumnDefinitionInMigrationRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoRestrictedColumnDefinitionInMigrationRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoRestrictedColumnDefinitionInMigrationRule>
 */
final class NoRestrictedColumnDefinitionInMigrationRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoRestrictedColumnDefinitionInMigrationRule;
    }

    public function test_制限された列定義メソッドと長さ付きstringを検知する(): void
    {
        $tempDir = sys_get_temp_dir().'/restricted-col-'.uniqid('', true);
        mkdir($tempDir.'/database/migrations', 0777, true);
        $file = $tempDir.'/database/migrations/2026_12_20_create_items.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

Schema::create('items', function (Blueprint $table): void {
    $table->string('name');
    $table->string('code', 64);
    $table->enum('status', ['open', 'closed']);
    $table->char('flag', 1);
    $table->rawColumn('raw_col', 'varchar(10)');
});
PHP,
        );

        try {
            $message = 'マイグレーションの列定義は基本型のみでシンプルに記述すること。'
                .'enum() / rawColumn() / char() と string() の長さ指定は使わない。'
                .'値域はモデルの Enum cast とアプリケーション層で担保してください。';

            $this->analyse([$file], [
                [$message, 10],
                [$message, 11],
                [$message, 12],
                [$message, 13],
            ]);
        } finally {
            @unlink($file);
            @rmdir($tempDir.'/database/migrations');
            @rmdir($tempDir.'/database');
            @rmdir($tempDir);
        }
    }
}
