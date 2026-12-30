<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoDateTimePublishedAtRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoDateTimePublishedAtRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoDateTimePublishedAtRule>
 */
final class NoDateTimePublishedAtRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoDateTimePublishedAtRule;
    }

    public function test_published_atへのdate_time呼び出しを検知する(): void
    {
        $message = 'published_at に dateTime() は使用禁止です。'
            .'公開状態として Projection::published(\'published_at\', ...) / '
            .'RecordView::published(\'published_at\') を使用してください。';

        $this->analyse([__DIR__.'/data/no_datetime_published_at_violations.php'], [
            [$message, 9],
            [$message, 10],
            [$message, 12],
        ]);
    }

    public function test_publishedや他の日時列への呼び出しを誤検知しない(): void
    {
        $this->analyse([__DIR__.'/data/no_datetime_published_at_valid.php'], []);
    }
}
