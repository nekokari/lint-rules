<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoCoverageIgnoreRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoCoverageIgnoreRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoCoverageIgnoreRule>
 */
final class NoCoverageIgnoreRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoCoverageIgnoreRule;
    }

    public function test_クラスとメソッドの_doc_blockに書かれた無視アノテーションを検知する(): void
    {
        $message = 'カバレッジ・静的解析の無視アノテーション(coverage 系・phpstan 系の ignore 指示)は禁止です。'
            .'到達しない分岐はテストで到達可能にするか、コードから除去してください。';

        $this->analyse([
            __DIR__.'/data/NoCoverageIgnoreViolations.php',
        ], [
            [$message, 11],
            [$message, 18],
        ]);
    }

    public function test_無視アノテーションの無いクラスを誤検知しない(): void
    {
        $this->analyse([
            __DIR__.'/data/NoCoverageIgnoreValid.php',
        ], []);
    }
}
