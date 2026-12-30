<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\MaxDocBlockTextLengthRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * MaxDocBlockTextLengthRule の検知・非検知と /build/ 除外・無名クラス DocBlock を検証する。fixture に違反を含むため PHPStan 解析から除外。
 *
 * @extends RuleTestCase<MaxDocBlockTextLengthRule>
 */
final class MaxDocBlockTextLengthRuleTest extends RuleTestCase
{
    /** @var list<string> */
    private array $excludedPaths = ['/build/'];

    private string $docReference = 'docs/rules/quality.md';

    private int $maxLength = 100;

    protected function getRule(): Rule
    {
        return new MaxDocBlockTextLengthRule(
            excludedPaths: $this->excludedPaths,
            docReference: $this->docReference,
            maxLength: $this->maxLength,
        );
    }

    public function test_上限超過の説明文を検知する(): void
    {
        $over = static fn (int $chars): string => "PHPDoc の説明文が $chars 文字あり、上限の 100 文字を超えています。"
            .'説明は要約 1 文とコードからは読めない「なぜ」までに削るか、責務を関数へ分割してください'
            .'(docs/rules/quality.md 参照)。';

        $this->analyse([__DIR__.'/data/docblock_text_length_violations.php'], [
            [$over(101), 5],
            [$over(121), 10],
            [$over(101), 16],
            [$over(150), 20],
            [$over(220), 27],
        ]);
    }

    public function test_上限ちょうどとタグ以降の打ち切りを誤検知しない(): void
    {
        $this->analyse([__DIR__.'/data/docblock_text_length_valid.php'], []);
    }

    public function test_build配下はパス除外される(): void
    {
        $this->analyse([__DIR__.'/data/build/docblock_text_length_excluded.php'], []);
    }

    public function test_カスタム上限を差し替えられる(): void
    {
        $this->maxLength = 250;
        $this->analyse([__DIR__.'/data/docblock_text_length_violations.php'], []);
    }

    public function test_参照ドキュメント名を差し替えられる(): void
    {
        $this->docReference = 'docs/custom.md';
        $this->maxLength = 100;
        $over = static fn (int $chars): string => sprintf(
            'PHPDoc の説明文が %d 文字あり、上限の 100 文字を超えています。'
            .'説明は要約 1 文とコードからは読めない「なぜ」までに削るか、責務を関数へ分割してください'
            .'(docs/custom.md 参照)。',
            $chars,
        );
        $this->analyse([__DIR__.'/data/docblock_text_length_violations.php'], [
            [$over(101), 5],
            [$over(121), 10],
            [$over(101), 16],
            [$over(150), 20],
            [$over(220), 27],
        ]);
    }

    public function test_空の除外パスではbuild配下も検査する(): void
    {
        $this->excludedPaths = [];
        $this->analyse([__DIR__.'/data/build/docblock_text_length_excluded.php'], [
            [
                'PHPDoc の説明文が 150 文字あり、上限の 100 文字を超えています。'
                .'説明は要約 1 文とコードからは読めない「なぜ」までに削るか、責務を関数へ分割してください'
                .'(docs/rules/quality.md 参照)。',
                5,
            ],
        ]);
    }
}
