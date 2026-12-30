<?php

declare(strict_types=1);

/**
 * この行は文末記号で終わっていないため違反になる
 * この行は読点で終わっているため違反になる、
 * この行は句点で終わっているため適合する。
 */
final class DocblockSentenceEndViolations
{
    /**
     * プロパティの説明文も複数行なら対象になる。この行は句点で終わる。
     * この行は文の途中で折り返されている
     */
    public string $property = '';

    /**
     * メソッド説明の最初の行は句点で終わる。
     * メソッド説明の次の行は文の途中で折り返されている
     *
     * @param  string  $value  タグ行以降は説明文でないため検査しない
     */
    public function handle(string $value): void {}
}

interface DocblockSentenceEndViolationsContract
{
    /**
     * interface メソッドの最初の行は句点で終わる。
     * この行は文の途中で折り返されている
     */
    public function process(string $value): void;
}

enum DocblockSentenceEndViolationsKind: string
{
    /**
     * enum case の説明文も複数行なら対象になる。この行は句点で終わる。
     * この行は文の途中で折り返されている
     */
    case Sample = 'sample';
}

/**
 * 関数の最初の行は句点で終わる。
 * この行は文の途中で折り返されている
 */
function docblockSentenceEndViolationsFunction(): void {}

trait DocblockSentenceEndViolationsTrait
{
    /**
     * trait メソッドの DocBlock も token 抽出で検査対象になる
     * この行は文の途中で折り返されている
     */
    public function traitMethod(): void {}
}
