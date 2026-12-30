<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoDynamicMethodCallRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoDynamicMethodCallRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoDynamicMethodCallRule>
 */
final class NoDynamicMethodCallRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoDynamicMethodCallRule;
    }

    public function test_動的メソッド呼び出しと動的静的メソッド呼び出しを検知する(): void
    {
        $tempDir = sys_get_temp_dir().'/dynamic-call-'.uniqid('', true);
        mkdir($tempDir, 0777, true);
        $file = $tempDir.'/DynamicSample.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

final class DynamicSample
{
    public static function ping(): void {}

    public function run(string $method, callable $fn): void
    {
        $this->{$method}();
        self::{$method}();
        $fn();
    }
}
PHP,
        );

        try {
            $methodMsg = '動的メソッド呼び出し($obj->{$method}() / $obj?->{$method}())は禁止されています。静的なメソッド呼び出しに書き換えてください';
            $staticMsg = '動的静的メソッド呼び出し(Foo::{$method}())は禁止されています。静的なメソッド呼び出しに書き換えてください';

            $this->analyse([$file], [
                [$methodMsg, 11],
                [$staticMsg, 12],
            ]);
        } finally {
            @unlink($file);
            @rmdir($tempDir);
        }
    }
}
