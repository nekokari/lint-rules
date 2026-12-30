<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireOpenApiExampleRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireOpenApiExampleRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RequireOpenApiExampleRule>
 */
final class RequireOpenApiExampleRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RequireOpenApiExampleRule;
    }

    public function test_スカラープロパティのexample欠落を検知しobjectとrefは許容する(): void
    {
        $tempDir = sys_get_temp_dir().'/oa-example-'.uniqid('', true);
        mkdir($tempDir, 0777, true);
        $file = $tempDir.'/OpenApiExampleSample.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

use OpenApi\Attributes\Property;
use OpenApi\Attributes\Schema;

#[Property(property: 'name', type: 'string')]
#[Property(property: 'id', type: 'integer', example: 1)]
#[Property(property: 'items', type: 'array')]
#[Schema(ref: '#/components/schemas/Item')]
final class OpenApiExampleSample {}
PHP,
        );

        try {
            $this->analyse([$file], [
                ['OpenApi\Attributes\Property のスカラープロパティに example がありません。example は必須です。', 8],
            ]);
        } finally {
            @unlink($file);
            @rmdir($tempDir);
        }
    }
}
