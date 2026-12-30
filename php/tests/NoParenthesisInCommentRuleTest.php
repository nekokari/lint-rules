<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoParenthesisInCommentRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoParenthesisInCommentRule の検知・非検知と @method 行の除外を検証する。fixture に違反を含むため PHPStan 解析から除外。
 *
 * @extends RuleTestCase<NoParenthesisInCommentRule>
 */
final class NoParenthesisInCommentRuleTest extends RuleTestCase
{
    /** @var list<string> */
    private array $excludedPaths = ['/build/'];

    private string $docReference = 'docs/rules/quality.md';

    protected function getRule(): Rule
    {
        return new NoParenthesisInCommentRule(
            excludedPaths: $this->excludedPaths,
            docReference: $this->docReference,
        );
    }

    public function test_カッコを含まないコメントを誤検知しない(): void
    {
        $this->analyse([__DIR__.'/data/no_parenthesis_in_comment_valid.php'], []);
    }

    public function test_doc_blockとインラインコメントとタグ行のカッコを検知する(): void
    {
        $message = 'コメント内にカッコの文字は書けません。補足はカッコを使わず本文に統合するか、文を分割してください'
            .'(docs/rules/quality.md 参照)。';

        $this->analyse([__DIR__.'/data/no_parenthesis_in_comment_violations.php'], [
            [$message, 6],
            [$message, 7],
            [$message, 15],
            [$message, 17],
            [$message, 23],
            [$message, 31],
            [$message, 37],
            [$message, 43],
        ]);
    }

    public function test_build配下はパス除外される(): void
    {
        $this->analyse([__DIR__.'/data/build/no_parenthesis_in_comment_excluded.php'], []);
    }

    public function test_参照ドキュメント名を差し替えられる(): void
    {
        $this->docReference = 'docs/custom.md';
        $message = 'コメント内にカッコの文字は書けません。補足はカッコを使わず本文に統合するか、文を分割してください'
            .'(docs/custom.md 参照)。';
        $this->analyse([__DIR__.'/data/no_parenthesis_in_comment_violations.php'], [
            [$message, 6],
            [$message, 7],
            [$message, 15],
            [$message, 17],
            [$message, 23],
            [$message, 31],
            [$message, 37],
            [$message, 43],
        ]);

    }

    public function test_空の除外パスではbuild配下も検査する(): void
    {
        $this->excludedPaths = [];
        $this->analyse([__DIR__.'/data/build/no_parenthesis_in_comment_excluded.php'], [
            [
                'コメント内にカッコの文字は書けません。補足はカッコを使わず本文に統合するか、文を分割してください'
                .'(docs/rules/quality.md 参照)。',
                5,
            ],
        ]);
    }
}
