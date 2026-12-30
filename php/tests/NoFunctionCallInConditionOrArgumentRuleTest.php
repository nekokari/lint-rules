<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoFunctionCallInConditionOrArgumentRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoFunctionCallInConditionOrArgumentRule と AttributeContextVisitor の動作を検証する。
 *
 * @extends RuleTestCase<NoFunctionCallInConditionOrArgumentRule>
 */
final class NoFunctionCallInConditionOrArgumentRuleTest extends RuleTestCase
{
    public static function getAdditionalConfigFiles(): array
    {
        return [
            ...parent::getAdditionalConfigFiles(),
            __DIR__.'/data/stubs/attribute_visitor.neon',
        ];
    }

    protected function getRule(): Rule
    {
        return new NoFunctionCallInConditionOrArgumentRule;
    }

    public function test_条件式と引数内の呼び出しを検知し属性内部とi18n呼び出しは許容する(): void
    {
        $tempDir = sys_get_temp_dir().'/no-call-rule-'.uniqid('', true);
        mkdir($tempDir.'/app/Helpers', 0777, true);
        $targetFile = $tempDir.'/app/SampleService.php';
        $helperFile = $tempDir.'/app/Helpers/helpers.php';

        file_put_contents(
            $targetFile,
            <<<'PHP'
<?php

declare(strict_types=1);

use OpenApi\Attributes\Post;
use OpenApi\Attributes\RequestBody;

#[Post(requestBody: new RequestBody(required: true))]
final class SampleService
{
    public function run(string $text): string
    {
        if (strlen($text) > 0) {
            return trim(strtolower($text));
        }
        $translated = __('messages.hello');

        return $translated;
    }

    public function firstClassCallableCases(string $text): void
    {
        $lengthFunction = strlen(...);
        $trimmed = trim(strlen(...));
        $translated = strtoupper(__(...));
    }
}
PHP,
        );

        file_put_contents(
            $helperFile,
            <<<'PHP'
<?php

declare(strict_types=1);

if (! function_exists('custom_helper')) {
    function custom_helper(): void {}
}
PHP,
        );

        try {
            $condMessage = '条件式の中で関数を直接実行しないでください。事前に変数へ代入してから比較してください(docs/rules/api-conventions.md「禁止事項」参照)。';
            $argMessage = '関数呼び出し・new の引数の中で関数を直接実行しないでください。事前に変数へ代入してから渡してください(docs/rules/api-conventions.md「禁止事項」参照)。';

            $this->analyse([$targetFile], [
                [$condMessage, 13],
                [$argMessage, 14],
                [$argMessage, 24],
            ]);
            $this->analyse([$helperFile], []);
        } finally {
            @unlink($targetFile);
            @unlink($helperFile);
            @rmdir($tempDir.'/app/Helpers');
            @rmdir($tempDir.'/app');
            @rmdir($tempDir);
        }
    }

    public function test_tests配下は除外される(): void
    {
        $this->analyse([__DIR__.'/data/NoCoverageIgnoreValid.php'], []);
    }
}
