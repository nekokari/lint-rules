<?php

declare(strict_types=1);

// 連続する行コメントの各行は句点で終わる。
// The consecutive line comment ends with a period.
// この行は単独の run の先頭である。

final class LineCommentSentenceEndPassed
{
    // 単独の行コメントは対象外
    public string $single = '';

    /* ブロックコメントは対象外 */
    public string $block = '';

    public function handle(): void
    {
        // コード行を挟むと別の run になる。
        $value = 1;
        // この行も別の run として句点で終わる。
        unset($value);
    }
}
