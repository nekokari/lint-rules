<?php

declare(strict_types=1);

namespace Nekokari\LintRules\PHPStan\Support;

/**
 * PHP ファイルの内容からコメントトークンを列挙する共用ヘルパーである。
 *
 * トークン列挙により宣言ノードに付かないコメントも取得できる。
 */
final class CommentLines
{
    /**
     * @var list<string>
     */
    public const array DEFAULT_EXCLUDED_PATHS = ['/build/'];

    /**
     * @var array<int, true>
     */
    private const array COMMENT_TOKEN_IDS = [
        T_COMMENT => true,
        T_DOC_COMMENT => true,
    ];

    /**
     * @param list<string> $excludedPaths
     */
    public static function isExcludedPath(string $file, array $excludedPaths = self::DEFAULT_EXCLUDED_PATHS): bool
    {
        foreach ($excludedPaths as $excludedPath) {
            if (str_contains($file, $excludedPath)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param string $contents PHP ファイルの内容
     * @return list<array{line: int, text: string, isDoc: bool}>
     */
    public static function collect(string $contents): array
    {
        $tokens = token_get_all($contents);
        $entries = [];
        foreach ($tokens as $token) {
            $tokenIsComment = is_array($token) && (self::COMMENT_TOKEN_IDS[$token[0]] ?? null) === true;
            if (! $tokenIsComment) {
                continue;
            }
            $entries[] = [
                'line' => $token[2],
                'text' => $token[1],
                'isDoc' => $token[0] === T_DOC_COMMENT,
            ];
        }

        return $entries;
    }

    /**
     * 最初のタグ行で打ち切る。
     *
     * @param string $docText DocBlock トークン全体のテキスト
     * @return list<array{line: int, text: string}>
     */
    public static function descriptionLines(string $docText): array
    {
        $descriptionLines = [];
        foreach (explode("\n", $docText) as $offset => $line) {
            $trimmedLine = trim($line);
            $isOpeningMarker = str_starts_with($trimmedLine, '/**');
            $isClosingMarker = str_ends_with($trimmedLine, '*/');
            if ($isOpeningMarker) {
                $withoutOpening = substr($trimmedLine, 3);
                $trimmedLine = trim($withoutOpening);
            }
            if ($isClosingMarker) {
                $withoutClosing = substr($trimmedLine, 0, -2);
                $trimmedLine = trim($withoutClosing);
            }
            if ($trimmedLine === '') {
                continue;
            }

            // 行頭の装飾を剥がす。
            $decorationRemoved = preg_replace('/^\*\s?/', '', $trimmedLine);
            $stripped = trim((string) $decorationRemoved);
            if ($stripped === '') {
                continue;
            }
            $isTagLine = str_starts_with($stripped, '@');
            if ($isTagLine) {
                break;
            }
            $descriptionLines[] = [
                'line' => $offset + 1,
                'text' => $stripped,
            ];
        }

        return $descriptionLines;
    }
}
