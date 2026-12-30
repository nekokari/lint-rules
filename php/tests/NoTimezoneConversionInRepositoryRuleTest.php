<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoTimezoneConversionInRepositoryRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoTimezoneConversionInRepositoryRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoTimezoneConversionInRepositoryRule>
 */
final class NoTimezoneConversionInRepositoryRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoTimezoneConversionInRepositoryRule;
    }

    public function test_repository内のタイムゾーン変換と日時パースを検知する(): void
    {
        $message = static fn (string $call): string => 'Repository 内での '.$call
            .' による日時のタイムゾーン変換・日時文字列のパースは禁止されています。'
            .'Application / Domain Service で UTC に揃えてから Repository へ渡してください。';

        $this->analyse([__DIR__.'/data/app/Repositories/FixtureTimezoneConversionViolationsQuery.php'], [
            [$message('->setTimezone()'), 21],
            [$message('Carbon::parse()'), 26],
            [$message('->shiftTimezone()'), 26],
            [$message('Carbon::createFromFormat()'), 31],
            [$message('->utc()'), 36],
            [$message('->setTimezone()'), 41],
        ]);
    }

    public function test_repository内の_ut_c値の直接比較を誤検知しない(): void
    {
        $this->analyse([__DIR__.'/data/app/Repositories/FixtureTimezoneConversionValidQuery.php'], []);
    }

    public function test_repository外の同じ変換を誤検知しない(): void
    {
        $this->analyse([__DIR__.'/data/app/Services/FixtureTimezoneConversionValidInteractor.php'], []);
    }
}
