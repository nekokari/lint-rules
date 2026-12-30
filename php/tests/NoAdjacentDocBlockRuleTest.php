<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoAdjacentDocBlockRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoAdjacentDocBlockRule の検知と非検知と参照ドキュメント名の差し替えを検証する。
 *
 * @extends RuleTestCase<NoAdjacentDocBlockRule>
 */
final class NoAdjacentDocBlockRuleTest extends RuleTestCase
{
    private string $docReference = 'docs/rules/api-conventions.md';

    protected function getRule(): Rule
    {
        return new NoAdjacentDocBlockRule(
            docReference: $this->docReference,
        );
    }

    public function test_連続するDocBlockを検知する(): void
    {
        $message = '複数の PHPDoc ブロックが連続しています。PHP は最後の PHPDoc のみを宣言に紐付けるため、'
            .'前のブロックの説明文は無視されます。説明文と @ タグを 1 つの PHPDoc ブロックに統合してください'
            .'(docs/rules/api-conventions.md「禁止事項」参照)。';

        $this->analyse([__DIR__.'/data/adjacent_docblocks_violations.php'], [
            [$message, 7],
            [$message, 11],
        ]);
    }

    public function test_単一のDocBlockを誤検知しない(): void
    {
        $this->analyse([__DIR__.'/data/adjacent_docblocks_valid.php'], []);
    }

    public function test_参照ドキュメント名を差し替えられる(): void
    {
        $this->docReference = 'docs/custom.md';
        $message = '複数の PHPDoc ブロックが連続しています。PHP は最後の PHPDoc のみを宣言に紐付けるため、'
            .'前のブロックの説明文は無視されます。説明文と @ タグを 1 つの PHPDoc ブロックに統合してください'
            .'(docs/custom.md「禁止事項」参照)。';

        $this->analyse([__DIR__.'/data/adjacent_docblocks_violations.php'], [
            [$message, 7],
            [$message, 11],
        ]);
    }
}
