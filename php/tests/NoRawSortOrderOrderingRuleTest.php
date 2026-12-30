<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoRawSortOrderOrderingRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoRawSortOrderOrderingRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoRawSortOrderOrderingRule>
 */
final class NoRawSortOrderOrderingRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoRawSortOrderOrderingRule;
    }

    public function test_表示順カラムへのソート直書きを検知する(): void
    {
        $message = 'sort_order のソートは SeqOrderService を経由してください。'
            .'直書きの orderBy や降順の defaultSort は禁止です。';

        $this->analyse([
            __DIR__.'/data/no_raw_sort_order_ordering_violations.php',
        ], [
            [$message, 14],
            [$message, 15],
            [$message, 16],
            [$message, 17],
            [$message, 18],
            [$message, 19],
            [$message, 20],
            [$message, 21],
            [$message, 22],
            [$message, 23],
        ]);
    }

    public function test_表示順以外と正規コードを誤検知しない(): void
    {
        $this->analyse([
            __DIR__.'/data/no_raw_sort_order_ordering_valid.php',
        ], []);
    }
}
