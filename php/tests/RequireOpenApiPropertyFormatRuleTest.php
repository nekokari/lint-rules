<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireOpenApiPropertyFormatRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireOpenApiPropertyFormatRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RequireOpenApiPropertyFormatRule>
 */
final class RequireOpenApiPropertyFormatRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RequireOpenApiPropertyFormatRule(self::createReflectionProvider());
    }

    public function test_format欠落と文字列リテラル指定を検知しenum値参照を許容する(): void
    {
        $tempDir = sys_get_temp_dir().'/oa-format-'.uniqid('', true);
        mkdir($tempDir, 0777, true);
        $file = $tempDir.'/OpenApiFormatSample.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

use Build\OpenApi\OpenApiPropertyFormat;
use OpenApi\Attributes\Property;

#[Property(property: 'missing', type: 'string')]
#[Property(property: 'literal', type: 'string', format: 'uuid')]
#[Property(property: 'valid', type: 'string', format: OpenApiPropertyFormat::Uuid->value)]
final class OpenApiFormatSample {}
PHP,
        );

        try {
            $allowed = 'uuid, longText, text, word, int32, int64, float, boolean, dateTime, date, time, '
                .'startDateTime, endDateTime, imagePath, videoPath, pdfPath, binary, url, email, phone, postCode';
            $missingMsg = 'OpenApi\Attributes\Property のスカラープロパティに format がありません。format は必須です。次の語彙から選んでください: '.$allowed;
            $invalidMsg = 'OpenApi\Attributes\Property の format は `OpenApiPropertyFormat::Case->value` の形式で指定してください。';

            $this->analyse([$file], [
                [$missingMsg, 8],
                [$invalidMsg, 9],
            ]);
        } finally {
            @unlink($file);
            @rmdir($tempDir);
        }
    }
}
