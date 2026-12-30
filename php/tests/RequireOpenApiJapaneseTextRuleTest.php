<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Rules\RequireOpenApiJapaneseTextRule;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;

/**
 * RequireOpenApiJapaneseTextRule の検知と非検知を検証する。
 *
 * @extends RuleTestCase<RequireOpenApiJapaneseTextRule>
 */
final class RequireOpenApiJapaneseTextRuleTest extends RuleTestCase
{
    protected function getRule(): Rule
    {
        return new RequireOpenApiJapaneseTextRule(self::createReflectionProvider());
    }

    public function test_英語のみのsummaryと非ASCIIのtagsを検知する(): void
    {
        $tempDir = sys_get_temp_dir().'/oa-japanese-'.uniqid('', true);
        mkdir($tempDir, 0777, true);
        $file = $tempDir.'/OpenApiJapaneseSample.php';

        file_put_contents(
            $file,
            <<<'PHP'
<?php

declare(strict_types=1);

use OpenApi\Attributes\Get;

final class OpenApiJapaneseSample
{
    #[Get(summary: 'Get user', tags: ['ユーザー'])]
    public function bad(): void {}

    #[Get(summary: 'ユーザーを取得する', tags: ['Users'])]
    public function good(): void {}
}
PHP,
        );

        try {
            $summaryMsg = 'OpenApi\Attributes\Get の summary は日本語で記述してください(現在の値: "Get user")。';
            $tagMsg = 'OpenApi\Attributes\Get の tags は ASCII 印字可能文字のみで記述してください。'
                .'生成クライアントの API クラス名がタグ由来のため、非 ASCII 文字はクラス名から除去されます(現在の値: "ユーザー")。';

            $this->analyse([$file], [
                [$summaryMsg, 9],
                [$tagMsg, 9],
            ]);
        } finally {
            @unlink($file);
            @rmdir($tempDir);
        }
    }
}
