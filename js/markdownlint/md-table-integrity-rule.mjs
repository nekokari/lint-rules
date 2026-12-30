// Markdown テーブルの破損(ヘッダ区切り行の欠落)を検出する markdownlint custom rule。
// GFM の表は「1 行 = 1 レコード」で、セル内改行や説明段落を挟むとテーブルが分断され
// ヘッダ区切りの無い行ブロックは表として描画されない。このルールは
// 「連続するテーブル行(`|` 開始)ブロックの 2 行目が有効なヘッダ区切り(各列がハイフンのみで
// ヘッダと列数が一致する形式。先頭・末尾の縦線は省略可)でない」場合に 1 行目を報告する。
// コードブロック内と引用ブロック内は検査しない。

export const WHY =
  'なぜ: ヘッダ区切り行の無いパイプ行ブロックは表として描画されず、列の対応が壊れた散文の塊になる。区切り行の存在がテーブルの成立条件である。'

export const HOW_TO_FIX =
  '対処: ヘッダ行の直後に全セルがハイフンの区切り行(|---| 形式)を置く。区切り行のセル数はヘッダ行と一致させ、テーブルと説明段落を混在させない。'

export const NG_EXAMPLE = [
  'NG: ヘッダ区切り行を欠くテーブル行(仮構の例)',
  '| 項目 | 規約 |',
  '| 例外処理 | エラーは握りつぶさずハンドラへ渡す |',
  '| 再試行 | 待ち時間は指数的に伸ばす |',
].join('\n')

export const OK_EXAMPLE = [
  'OK: ヘッダ行の直後に区切り行を置いた形',
  '| 項目 | 規約 |',
  '|---|---|',
  '| 例外処理 | エラーは握りつぶさずハンドラへ渡す |',
  '| 再試行 | 待ち時間は指数的に伸ばす |',
].join('\n')

export const MESSAGE = [WHY, HOW_TO_FIX, NG_EXAMPLE, OK_EXAMPLE].join('\n')

const fenceRe = /^(?: {0,3}|\s*(?:[-+*]|\d{1,9}[.)])\s+)(`{3,}(?=[^`]*$)|~{3,})/;
// 終了フェンスは CommonMark により情報文字列を持てないため、マーカー後に空白のみを許す
const closingFenceRe = /^(?: {0,3}|\s*(?:[-+*]|\d{1,9}[.)])\s+)(`{3,}|~{3,})\s*$/;
// 行頭のインデントは空白のみ許容する(タブはインデントコードブロックでテーブル行ではない)
const tableRowRe = /^ {0,3}\|/;
const quoteRe = /^\s{0,3}>/;
const separatorCellRe = /^:?-+:?$/;

function splitCells(line) {
    let inner = line.trim();
    if (inner.startsWith('|')) {
        inner = inner.slice(1);
    }
    if (inner.endsWith('|')) {
        inner = inner.slice(0, -1);
    }

    // セル内の \| は GFM でエスケープされた縦線(リテラル)のため列区切りにせず、
    // 直前の連続するバックスラッシュが偶数個の | だけを列区切りにする(\\| はリテラルの
    // バックスラッシュに続く区切り)
    return inner.split(/(?<=(?:^|[^\\])(?:\\\\)*)\|/).map((cell) => cell.trim());
}

/**
 * ヘッダ区切り行(GFM の区切り。全セルが `:` と `-` のみで構成され、ヘッダと列数が一致)かを判定する。
 * GFM では区切り行の先頭・末尾の縦線は省略できるため、`|` を含む行を対象にする。
 * 縦線を含まない行(`---` 等)は列数 1 の setext 見出しと区別できないため区切り行とみなさない。
 */
function isHeaderSeparator(line, headerCells) {
    if (! /^ {0,3}\S/.test(line) || ! line.includes('|')) {
        return false;
    }
    const cells = splitCells(line);
    if (cells.length !== headerCells.length) {
        return false;
    }

    return cells.every((cell) => separatorCellRe.test(cell));
}

export function findBrokenTables(lines) {
    const broken = [];
    let blockStart = -1;
    let inFence = false;
    // 終了フェンスは開始と同じ文字種で、開始と同じ以上の長さの場合のみ有効(GFM)
    let fenceMarker = '';
    let fenceLength = 0;
    const flush = () => {
        if (blockStart < 0) {
            return;
        }
        const second = lines[blockStart + 1] ?? '';
        const headerCells = splitCells(lines[blockStart]);
        if (! isHeaderSeparator(second, headerCells)) {
            broken.push(blockStart);
        }
        blockStart = -1;
    };

    for (let i = 0; i < lines.length; i++) {
        const line = lines[i];
        if (inFence) {
            const closing = closingFenceRe.exec(line);
            if (closing !== null && closing[1][0] === fenceMarker && closing[1].length >= fenceLength) {
                inFence = false;
            }

            continue;
        }
        const opening = fenceRe.exec(line);
        if (opening !== null) {
            flush();
            inFence = true;
            fenceMarker = opening[1][0];
            fenceLength = opening[1].length;

            continue;
        }
        if (quoteRe.test(line)) {
            flush();

            continue;
        }
        // ヘッダ行の直後の区切り行は、先頭の縦線が無くても同じブロックに含める
        // (縦線の省略された区切り行は tableRowRe に一致しないため、ここで拾わないと
        //  ブロックが分断され後続のデータ行が別の違反として報告される)
        if (blockStart >= 0 && i === blockStart + 1 && isHeaderSeparator(line, splitCells(lines[blockStart]))) {
            continue;
        }
        if (tableRowRe.test(line)) {
            if (blockStart < 0) {
                blockStart = i;
            }

            continue;
        }
        flush();
    }
    flush();

    return broken;
}

export default {
    names: ['table-integrity', 'md-table-integrity', 'table-integrity/header-separator'],
    description: 'テーブルに有効なヘッダ区切り行がありません。なぜ/対処/NG/OK はこのルールの MESSAGE 定数を参照',
    tags: ['table'],
    function: (params, onError) => {
        for (const lineNumber of findBrokenTables(params.lines)) {
            onError({
                lineNumber: lineNumber + 1,
                detail: MESSAGE,
            });
        }
    },
};
