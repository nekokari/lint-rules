<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireOpenApiRequestBodyRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireOpenApiRequestBodyRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RequireOpenApiRequestBodyRule>
 */
final class RequireOpenApiRequestBodyRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RequireOpenApiRequestBodyRule;
    }

    public function test_postとputとpatchのrequest_body欠落を検知する(): void
    {
        $tempDir = sys_get_temp_dir().'/oa-reqbody-'.uniqid('', true);
        mkdir($tempDir, 0777, true);
        $file = $tempDir.'/OpenApiRequestBodySample.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

use OpenApi\Attributes\Get;
use OpenApi\Attributes\Post;
use OpenApi\Attributes\RequestBody;

final class OpenApiRequestBodySample
{
    #[Post(path: '/orders')]
    public function missing(): void {}

    #[Post(path: '/orders', requestBody: new RequestBody)]
    public function validPost(): void {}

    #[Get(path: '/orders')]
    public function validGet(): void {}
}
PHP,
        );

        try {
            $message = 'OpenApi\Attributes\Post に requestBody がありません。リクエストボディの契約を new OA\RequestBody(...) で必ず指定してください。'
                .'body を受け付けない操作は、通常 API は App\Documentation\OpenApi\Request\DummyJsonRequestBody、'
                .'管理 API は App\Documentation\OpenApi\Request\EmptyJsonRequestBody を指定してください。';

            $this->analyse([$file], [
                [$message, 11],
            ]);
        } finally {
            @unlink($file);
            @rmdir($tempDir);
        }
    }
}
