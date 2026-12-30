<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\NoHardcodedUrlInTestRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * NoHardcodedUrlInTestRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<NoHardcodedUrlInTestRule>
 */
final class NoHardcodedUrlInTestRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new NoHardcodedUrlInTestRule;
    }

    public function test_tests配下のURLリテラルを検知しrouteヘルパーを許容する(): void
    {
        $tempDir = sys_get_temp_dir().'/url-rule-'.uniqid('', true);
        mkdir($tempDir.'/tests/Feature', 0777, true);
        $file = $tempDir.'/tests/Feature/SampleApiTest.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

final class SampleApiTest
{
    public function getJson(string $uri): void {}

    public function postJson(string $uri): void {}

    public function run(int $id): void
    {
        $this->getJson('/api/v1/orders');
        $this->postJson("/api/v1/orders/$id");
        $this->getJson(route('api.v1.orders.index'));
    }
}
PHP,
        );

        try {
            $message = 'テストで HTTP リクエストの URL に文字列リテラルを直接指定することは禁止されています。'
                .'route() ヘルパーを使用してください（例: $this->getJson(route(\'api.v1.foo.index\'))）。';

            $this->analyse([$file], [
                [$message, 13],
                [$message, 14],
            ]);
        } finally {
            @unlink($file);
            @rmdir($tempDir.'/tests/Feature');
            @rmdir($tempDir.'/tests');
            @rmdir($tempDir);
        }
    }
}
