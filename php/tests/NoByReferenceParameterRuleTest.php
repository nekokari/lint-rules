<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoByReferenceParameterRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoByReferenceParameterRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoByReferenceParameterRule>
 */
final class NoByReferenceParameterRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoByReferenceParameterRule;
    }

    public function test_参照渡し仮引数を検知しstream_wrapperのstream_openは許容する(): void
    {
        $tempDir = sys_get_temp_dir().'/by-ref-rule-'.uniqid('', true);
        mkdir($tempDir, 0777, true);
        $file = $tempDir.'/SampleByRef.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

function mutateValue(int &$count): void
{
    $count++;
}

final class CustomStreamWrapper
{
    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): bool
    {
        return true;
    }
}
PHP,
        );

        try {
            $message = '仮引数 $count の参照渡し(&)は使用禁止です。戻り値で結果を返す純粋な関数・メソッドとして実装してください。';
            $this->analyse([$file], [[$message, 5]]);
        } finally {
            @unlink($file);
            @rmdir($tempDir);
        }
    }
}
