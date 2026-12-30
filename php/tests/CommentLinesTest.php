<?php

declare(strict_types=1);

namespace Nekokari\LintRules\Tests;

use Nekokari\LintRules\PHPStan\Support\CommentLines;
use PHPUnit\Framework\TestCase;

/**
 * CommentLines のパス除外とトークン列挙と説明文抽出を検証する。
 */
final class CommentLinesTest extends TestCase
{
    public function test_既定のbuild配下を除外する(): void
    {
        self::assertTrue(CommentLines::isExcludedPath('/repo/build/Rules/Example.php'));
        self::assertFalse(CommentLines::isExcludedPath('/repo/app/Services/Example.php'));
        self::assertFalse(CommentLines::isExcludedPath('/repo/builds/Example.php'));
    }

    public function test_カスタム除外パスと空配列を扱う(): void
    {
        self::assertTrue(CommentLines::isExcludedPath('/repo/generated/Example.php', ['/generated/', '/build/']));
        self::assertFalse(CommentLines::isExcludedPath('/repo/build/Example.php', []));
        self::assertFalse(CommentLines::isExcludedPath('/repo/build/Example.php', ['/generated/']));
    }

    public function test_コメントトークンを種別付きで列挙する(): void
    {
        $contents = "<?php\n\n// 行コメントである。\n/** DocBlock である。 */\n\$value = 1;\n";
        $collected = CommentLines::collect($contents);

        self::assertCount(2, $collected);
        self::assertSame(['line' => 3, 'text' => '// 行コメントである。', 'isDoc' => false], $collected[0]);
        self::assertSame(['line' => 4, 'text' => '/** DocBlock である。 */', 'isDoc' => true], $collected[1]);
    }

    public function test_DocBlockの説明文をタグ行で打ち切る(): void
    {
        $docText = "/**\n * 説明文の行である。\n * 続きの行である。\n * @param string \$value 値である\n * タグ以降の行である\n */";
        $lines = CommentLines::descriptionLines($docText);

        self::assertSame(
            [
                ['line' => 2, 'text' => '説明文の行である。'],
                ['line' => 3, 'text' => '続きの行である。'],
            ],
            $lines,
        );
    }
}
