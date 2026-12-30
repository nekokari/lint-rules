<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireOpenApiOperationIdRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireOpenApiOperationIdRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RequireOpenApiOperationIdRule>
 */
final class RequireOpenApiOperationIdRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RequireOpenApiOperationIdRule;
    }

    public function test_operation_id欠落と非camel_caseを検知する(): void
    {
        $tempDir = sys_get_temp_dir().'/oa-opid-'.uniqid('', true);
        mkdir($tempDir, 0777, true);
        $file = $tempDir.'/OpenApiOperationIdSample.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

use OpenApi\Attributes\Get;
use OpenApi\Attributes\Post;

final class OpenApiOperationIdSample
{
    #[Get(path: '/users')]
    public function missing(): void {}

    #[Post(path: '/users', operationId: 'Create_User')]
    public function snake(): void {}

    #[Get(path: '/users/{id}', operationId: 'getUser')]
    public function valid(): void {}
}
PHP,
        );

        try {
            $missingMsg = 'OpenApi\Attributes\Get に operationId がありません。operationId はクライアント生成時の関数名・型名になるため、'
                .'camelCase の意味ある名前(例: getUser, listUsers)を必ず指定してください。';
            $camelMsg = 'OpenApi\Attributes\Post の operationId "Create_User" が camelCase ではありません。クライアント生成時の関数名・型名に使われるため、'
                .'先頭小文字の英数字のみで指定してください(例: getUser, listUsers)。';

            $this->analyse([$file], [
                [$missingMsg, 10],
                [$camelMsg, 13],
            ]);
        } finally {
            @unlink($file);
            @rmdir($tempDir);
        }
    }
}
