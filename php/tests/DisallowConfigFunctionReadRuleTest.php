<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\DisallowConfigFunctionReadRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * DisallowConfigFunctionReadRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<DisallowConfigFunctionReadRule>
 */
final class DisallowConfigFunctionReadRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new DisallowConfigFunctionReadRule;
    }

    public function test_config読み取りを検知し書き込みと型付き取得を許容する(): void
    {
        $tempDir = sys_get_temp_dir().'/config-read-rule-'.uniqid('', true);
        mkdir($tempDir.'/app', 0777, true);
        $targetFile = $tempDir.'/app/ConfigSample.php';

        file_put_contents(
            $targetFile,
            <<<'PHP'
<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Config;

$a = config('app.name');
$b = config()->get('app.name');
$c = Config::get('app.name');
config(['app.name' => 'test']);
$d = Config::string('app.name');
$repo = config();
PHP,
        );

        try {
            $message = 'config() / Config::get() による読み取りは禁止されています。'
                .'Config::string() / integer() / boolean() / float() / array() / collection() を使用してください。';

            $this->analyse([$targetFile], [
                [$message, 7],
                [$message, 8],
                [$message, 9],
            ]);
        } finally {
            @unlink($targetFile);
            @rmdir($tempDir.'/app');
            @rmdir($tempDir);
        }
    }
}
