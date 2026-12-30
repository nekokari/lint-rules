<?php

declare(strict_types=1);

// この行は文末記号で終わっていない
// この行は読点で終わっている、
// この行は句点で終わっている。

final class LineCommentSentenceEndViolations
{
    // 単独の行コメントは折り返そうがないため対象外
    public string $single = '';

    /* ブロックコメントは対象外 */
    public string $block = '';

    // 空行を挟むと別の run になる

    // この行は単独の run のため対象外
    public string $separatedByBlankLine = '';

    // この行は文の途中で折り返されている
    // この行も文の途中で折り返されている
    public function handle(): void
    {
        // コード行を挟むと別の run になる
        $value = 1;
        // この行は単独の run のため対象外
        $value += 1;
    }

    //
    // 本文が空の行コメントは判定しないが、同じ run の次の行は判定する
    // この行は文末記号で終わっていない
    public function emptyFirstLine(): void {}
}
