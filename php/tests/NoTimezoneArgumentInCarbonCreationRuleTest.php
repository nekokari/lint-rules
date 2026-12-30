<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoTimezoneArgumentInCarbonCreationRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoTimezoneArgumentInCarbonCreationRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoTimezoneArgumentInCarbonCreationRule>
 */
final class NoTimezoneArgumentInCarbonCreationRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoTimezoneArgumentInCarbonCreationRule;
    }

    public function test_carbon生成呼び出しのタイムゾーン引数を検知する(): void
    {
        $message = 'Carbon::parse() / new Carbon にタイムゾーン引数を渡さないでください。'
            .'naive な日時文字列をタイムゾーン付きで解釈するときは ->shiftTimezone() を使ってください';

        $this->analyse([__DIR__.'/data/no_timezone_argument_violations.php'], [
            [$message, 9],
            [$message, 10],
            [$message, 11],
            [$message, 12],
            [$message, 13],
            [$message, 14],
        ]);
    }

    public function test_タイムゾーン引数のない呼び出しを誤検知しない(): void
    {
        $this->analyse([__DIR__.'/data/no_timezone_argument_valid.php'], []);
    }
}
