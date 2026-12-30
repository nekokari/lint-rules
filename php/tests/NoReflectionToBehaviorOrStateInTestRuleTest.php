<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoReflectionToBehaviorOrStateInTestRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoReflectionToBehaviorOrStateInTestRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoReflectionToBehaviorOrStateInTestRule>
 */
final class NoReflectionToBehaviorOrStateInTestRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoReflectionToBehaviorOrStateInTestRule;
    }

    public function test_tests配下での非公開メンバー到達reflectionとclosure_bindを検知する(): void
    {
        $tempDir = sys_get_temp_dir().'/reflection-rule-'.uniqid('', true);
        mkdir($tempDir.'/tests/Unit', 0777, true);
        $file = $tempDir.'/tests/Unit/ReflectionViolationTest.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

final class ReflectionViolationTest
{
    public function run(object $target): void
    {
        $rm = new \ReflectionMethod($target, 'secret');
        $rm->invoke($target);
        \Closure::bind(static fn () => null, $target, $target);
        $rc = new \ReflectionClass($target);
        $rc->getName();
    }
}
PHP,
        );

        try {
            $msg = static fn (string $reason): string => $reason
                .'は禁止されています。tests/ で Reflection により非公開メンバー・振る舞いに到達するテストは'
                .'責務分離の失敗です。テストは public API 経由で書き、ロジックはテスト可能なクラスへ切り出してください'
                .'(AGENTS.md「テスト規約」参照)。';

            $this->analyse([$file], [
                [$msg('ReflectionMethod の使用'), 9],
                [$msg('ReflectionMethod::invoke() の使用'), 10],
                [$msg('Closure::bind() の使用'), 11],
            ]);
        } finally {
            @unlink($file);
            @rmdir($tempDir.'/tests/Unit');
            @rmdir($tempDir.'/tests');
            @rmdir($tempDir);
        }
    }
}
