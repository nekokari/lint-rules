<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoUselessUseRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoUselessUseRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoUselessUseRule>
 */
final class NoUselessUseRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoUselessUseRule;
    }

    public function test_グローバル名前空間での非複合名useを検知し別名付きと複合名は許容する(): void
    {
        $tempDir = sys_get_temp_dir().'/useless-use-'.uniqid('', true);
        mkdir($tempDir, 0777, true);
        $file = $tempDir.'/GlobalUseSample.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

use LogicException;
use function strlen;
use const PHP_INT_MAX;
use RuntimeException as RE;
use App\Models\Order;
PHP,
        );

        try {
            $this->analyse([$file], [
                ['use LogicException; は効果がありません(グローバル名前空間では非複合名の use は不要)。use 文を削除してください。', 5],
                ['use function strlen; は効果がありません(グローバル名前空間では非複合名の use は不要)。use 文を削除してください。', 6],
                ['use const PHP_INT_MAX; は効果がありません(グローバル名前空間では非複合名の use は不要)。use 文を削除してください。', 7],
            ]);
        } finally {
            @unlink($file);
            @rmdir($tempDir);
        }
    }
}
