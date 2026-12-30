<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoHardcodedTableNameInValidationRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoHardcodedTableNameInValidationRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoHardcodedTableNameInValidationRule>
 */
final class NoHardcodedTableNameInValidationRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoHardcodedTableNameInValidationRule(self::createReflectionProvider());
    }

    public function test_テーブル名文字列リテラルを検知しモデルクラス文字列を許容する(): void
    {
        $tempDir = sys_get_temp_dir().'/validation-table-'.uniqid('', true);
        mkdir($tempDir, 0777, true);
        $file = $tempDir.'/ValidationSample.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

use App\Models\Order;
use Illuminate\Validation\Rule;

Rule::exists('orders', 'id');
Rule::unique(table: 'orders', column: 'id');
Rule::exists(Order::class, 'id');
Rule::unique(Order::class, 'id');
Rule::exists(...);
PHP,
        );

        try {
            $existsMsg = 'Rule::exists() の第一引数には Eloquent モデルのクラス文字列(Model::class)を使用してください。'
                .'テーブル名をベタ書きするとテーブル名変更時の追従漏れやタイポのリスクがあります。';
            $uniqueMsg = 'Rule::unique() の第一引数には Eloquent モデルのクラス文字列(Model::class)を使用してください。'
                .'テーブル名をベタ書きするとテーブル名変更時の追従漏れやタイポのリスクがあります。';

            $this->analyse([$file], [
                [$existsMsg, 8],
                [$uniqueMsg, 9],
            ]);
        } finally {
            @unlink($file);
            @rmdir($tempDir);
        }
    }
}
