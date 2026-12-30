<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\MaxFileLinesRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * MaxFileLinesRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<MaxFileLinesRule>
 */
final class MaxFileLinesRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new MaxFileLinesRule(maxLines: 5);
    }

    public function test_上限行数の超過を検知し除外パスは許容する(): void
    {
        $tempDir = sys_get_temp_dir().'/max-file-lines-'.uniqid('', true);
        mkdir($tempDir.'/lang', 0777, true);
        $exceededFile = $tempDir.'/Exceeded.php';
        $validFile = $tempDir.'/Valid.php';
        $excludedFile = $tempDir.'/lang/ja.php';

        file_put_contents($exceededFile, "<?php\n// 2\n// 3\n// 4\n// 5\n// 6\n");
        file_put_contents($validFile, "<?php\n// 2\n// 3\n// 4\n// 5\n");
        file_put_contents($excludedFile, "<?php\n// 2\n// 3\n// 4\n// 5\n// 6\n");

        try {
            $message = 'ファイルが 6 行あり、上限の 5 行を超えています。責務ごとにファイルを分割してください。';
            $this->analyse([$exceededFile], [[$message, 1]]);
            $this->analyse([$validFile, $excludedFile], []);
        } finally {
            @unlink($exceededFile);
            @unlink($validFile);
            @unlink($excludedFile);
            @rmdir($tempDir.'/lang');
            @rmdir($tempDir);
        }
    }
}
