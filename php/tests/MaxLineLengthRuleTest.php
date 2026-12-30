<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\MaxLineLengthRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * MaxLineLengthRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<MaxLineLengthRule>
 */
final class MaxLineLengthRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new MaxLineLengthRule(maxLength: 30);
    }

    public function test_行長の上限超過を検知しseederでは文字列リテラル長を差し引く(): void
    {
        $tempDir = sys_get_temp_dir().'/max-line-len-'.uniqid('', true);
        mkdir($tempDir.'/database/seeders', 0777, true);
        $exceededFile = $tempDir.'/Sample.php';
        $seederFile = $tempDir.'/database/seeders/SampleSeeder.php';

        file_put_contents(
            $exceededFile,
            "<?php\n\$short = 1;\n\$veryLongVariableName = '1234567890';\n",
        );
        file_put_contents(
            $seederFile,
            "<?php\n\$msg = '1234567890123456789012345678901234567890';\n",
        );

        try {
            $message = '行が 37 文字あり、上限の 30 文字を超えています。複数行に分解してください。';
            $this->analyse([$exceededFile], [[$message, 3]]);
            $this->analyse([$seederFile], []);
        } finally {
            @unlink($exceededFile);
            @unlink($seederFile);
            @rmdir($tempDir.'/database/seeders');
            @rmdir($tempDir.'/database');
            @rmdir($tempDir);
        }
    }
}
