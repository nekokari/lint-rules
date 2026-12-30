<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireMakeForContainerResolutionRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireMakeForContainerResolutionRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RequireMakeForContainerResolutionRule>
 */
final class RequireMakeForContainerResolutionRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RequireMakeForContainerResolutionRule;
    }

    public function test_引数付きコンテナ解決を検知し引数なしとhelpersは許容する(): void
    {
        $tempDir = sys_get_temp_dir().'/make-container-'.uniqid('', true);
        mkdir($tempDir.'/app/Helpers', 0777, true);
        $file = $tempDir.'/app/ContainerSample.php';
        $helperFile = $tempDir.'/app/Helpers/helpers.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

use Illuminate\Support\Facades\App;

app(\stdClass::class);
resolve(\stdClass::class);
App::make(\stdClass::class);
app();
make(\stdClass::class);
PHP,
        );
        file_put_contents(
            $helperFile,
            "<?php\napp(\\stdClass::class);\n",
        );

        try {
            $message = 'コンテナからの型解決に app() / resolve() / App::make() の引数付き呼び出しは使用できません。'
                .'make(Class::class) を使ってください(docs/rules/api-conventions.md 参照)。';

            $this->analyse([$file], [
                [$message, 7],
                [$message, 8],
                [$message, 9],
            ]);
            $this->analyse([$helperFile], []);
        } finally {
            @unlink($file);
            @unlink($helperFile);
            @rmdir($tempDir.'/app/Helpers');
            @rmdir($tempDir.'/app');
            @rmdir($tempDir);
        }
    }
}
