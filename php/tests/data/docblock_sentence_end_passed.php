<?php

declare(strict_types=1);

/**
 * クラス説明の最初の行は句点で終わる。
 * クラス説明の次の行も句点で終わる。
 * The English description ends with a period.
 *
 * @param  string  $value  タグ行以降は説明文でないため検査しない
 */
final class DocblockSentenceEndPassed
{
    /** プロパティの説明は単一行で完結しピリオドで終わる. */
    public string $property = '';

    /** 単一行のラベルは文末記号がなくても適合する */
    public string $label = '';

    /**
     * 説明文が単一行の DocBlock もラベルとして文末記号なしで適合する
     */
    public string $singleLineSummary = '';

    /**
     * メソッドの説明は句点で終わる。
     *
     * @param  string  $value  タグ行以降は説明文でないため検査しない
     */
    public function handle(string $value): void {}
}
