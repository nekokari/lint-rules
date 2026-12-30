<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoUnnecessaryInterpolationBracesRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoUnnecessaryInterpolationBracesRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoUnnecessaryInterpolationBracesRule>
 */
final class NoUnnecessaryInterpolationBracesRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoUnnecessaryInterpolationBracesRule;
    }

    public function test_不要な波括弧を検知し意味のある波括弧は許容する(): void
    {
        $tempDir = sys_get_temp_dir().'/interp-braces-'.uniqid('', true);
        mkdir($tempDir, 0777, true);
        $file = $tempDir.'/InterpolationSample.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

function sampleInterpolation(string $name, object $obj): string
{
    $bad = "Hello {$name}!";
    $good1 = "Hello $name!";
    $good2 = "{$name}_suffix";
    $good3 = "{$obj->prop}";

    return $bad.$good1.$good2.$good3;
}
PHP,
        );

        try {
            $this->analyse([$file], [
                ['文字列補間の波括弧は不要です。{$name} を $name にしてください。', 7],
            ]);
        } finally {
            @unlink($file);
            @rmdir($tempDir);
        }
    }
}
