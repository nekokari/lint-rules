<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireDocBlockSentenceEndRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireDocBlockSentenceEndRule の検知・非検知と /build/ 除外を検証する。fixture に違反を含むため PHPStan 解析から除外。
 *
 * @extends RuleTestCase<RequireDocBlockSentenceEndRule>
 */
final class RequireDocBlockSentenceEndRuleTest extends RuleTestCase
{
    /** @var list<string> */
    private array $excludedPaths = ['/build/'];

    private string $docReference = 'docs/rules/quality.md';

    protected function getRule(): Rule
    {
        return new RequireDocBlockSentenceEndRule(
            excludedPaths: $this->excludedPaths,
            docReference: $this->docReference,
        );
    }

    public function test_文末記号で終わらない説明文行を個別に検知する(): void
    {
        $message = 'PHPDoc の説明文の行が文末記号(「。」または「.」)で終わっていません。'
            .'複数行の説明文では文の途中で折り返さず、1 文を 1 行で書いてください'
            .'(docs/rules/quality.md 参照)。';

        $this->analyse([__DIR__.'/data/docblock_sentence_end_violations.php'], [
            [$message, 6],
            [$message, 7],
            [$message, 14],
            [$message, 20],
            [$message, 31],
            [$message, 40],
            [$message, 47],
            [$message, 54],
            [$message, 55],
        ]);
    }

    public function test_文末記号済みと単一行説明文を誤検知しない(): void
    {
        $this->analyse([__DIR__.'/data/docblock_sentence_end_passed.php'], []);
    }

    public function test_build配下はパス除外される(): void
    {
        $this->analyse([__DIR__.'/data/build/docblock_sentence_end_excluded.php'], []);
    }

    public function test_参照ドキュメント名を差し替えられる(): void
    {
        $this->docReference = 'docs/custom.md';
        $message = 'PHPDoc の説明文の行が文末記号(「。」または「.」)で終わっていません。'
            .'複数行の説明文では文の途中で折り返さず、1 文を 1 行で書いてください'
            .'(docs/custom.md 参照)。';
        $this->analyse([__DIR__.'/data/docblock_sentence_end_violations.php'], [
            [$message, 6],
            [$message, 7],
            [$message, 14],
            [$message, 20],
            [$message, 31],
            [$message, 40],
            [$message, 47],
            [$message, 54],
            [$message, 55],
        ]);
    }
}
