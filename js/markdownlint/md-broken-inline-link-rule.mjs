// Markdown の未閉じインラインリンクを検出する markdownlint custom rule。
// 折り返しの解除や編集の際にリンクが行末で切れると `[テキスト](URL` のまま続きが
// 別の行・段落へ現れ、リンクが解決しなくなる。フェンス外の prose 行で
// `[...](...` が同じ行内で閉じられていない違反を検出する。

export const WHY = 'なぜ: 行末で切れた `[テキスト](URL` はリンクとして解決されず、続きが別の行・段落に現れて文が壊れる。リンクは 1 行の中で開いて閉じる。';
export const HOW_TO_FIX = '対処: リンク全体を 1 行に戻す。1 行に収まらないときは URL を載せる行と説明の行に主張を分割する。';
export const NG_EXAMPLE = [
    'NG: 行末で閉じていないリンク(続きが次の段落に現れる仮構の例)',
    '手順の詳細は [セットアップガイド](setup.',
    'md#profile)を参照してください。',
].join('\n');
export const OK_EXAMPLE = [
    'OK: 同じ内容をリンクを閉じた 1 行にした形',
    '- 手順の詳細は [セットアップガイド](setup.md#profile)を参照',
].join('\n');
export const MESSAGE = [WHY, HOW_TO_FIX, NG_EXAMPLE, OK_EXAMPLE].join('\n');

// 開始フェンスは 0-3 スペースのインデント、またはリスト記号に続く形だけをフェンスとする。
// トップレベルの 4+ スペース行はインデントコードブロック(または段落の lazy 継続)であり
// fenceRe で除外し、後段の prose 検査へ流す
// バックティックフェンスの info string にバックティックは含められないため、
// 開始行の残りにバックティックがある行はフェンスとして扱わない(インラインコードスパンの行誤認防止)
const fenceRe = /^(?: {0,3}|\s*(?:[-+*]|\d{1,9}[.)])\s+)(`{3,}(?=[^`]*$)|~{3,})/;
const closingFenceRe = /^(?: {0,3}|\s*(?:[-+*]|\d{1,9}[.)])\s+)(`{3,}|~{3,})\s*$/;
// 空行とインデントコードブロック(例示のコード断片)の直後のインデント行は検査対象外。
// 直前が本文・箇条書きのときの 4+ スペース行は段落の lazy 継続であるため検査する
const indentedRe = /^[ \t]{4,}\S/;

// コードスパンは CommonMark と同じく「開始と同じ長さのバックティック列」で閉じるまでを本文外扱いにする。
// 長さの異なる列は閉じ区切りとみなさないため、``a`b`` のような例示もマスクできる
const replaceCodeSpans = (line) => {
    let result = '';
    let i = 0;
    while (i < line.length) {
        const run = /`+/.exec(line.slice(i));
        if (run === null) {
            return result + line.slice(i);
        }
        const start = i + run.index;
        result += line.slice(i, start);
        const length = run[0].length;
        const close = new RegExp(`(?<!\`)\`{${length}}(?!\`)`).exec(line.slice(start + length));
        if (close === null) {
            // 閉じを持たない開始列は文字として残し、列の後ろから探し直す。
            // 1 文字だけ進めると同じ列の 2 文字目が新しい開始列になり、
            // 後ろの短い列と対になって本文をマスクしてしまう
            result += run[0];
            i = start + length;
            continue;
        }
        result += ' ';
        i = start + length + close.index + length;
    }
    return result;
};

// 「]の直後に(」のあとは CommonMark と同じく括弧の対応を追跡し、ネストが解けた「)」をリンク末尾とする。
// 「\」でエスケープされた括弧は対応数に含めず、対応する「)」が無いまま行を終えたら未閉じとみなす。
// URL 内の平衡した括弧・参照形式リンクは誤検出にならない
const hasUnclosedLink = (line) => {
    let start = 0;
    while (true) {
        const open = line.indexOf('](', start);
        if (open === -1) {
            return false;
        }
        let depth = 0;
        let close = -1;
        for (let i = open + 2; i < line.length; i++) {
            if (line[i] === '\\' && i + 1 < line.length) {
                i += 1;
                continue;
            }
            if (line[i] === '(') {
                depth += 1;
            } else if (line[i] === ')') {
                if (depth === 0) {
                    close = i;
                    break;
                }
                depth -= 1;
            }
        }
        if (close === -1) {
            return true;
        }
        start = close + 1;
    }
};

export function findBrokenInlineLinks(lines, codeRanges = []) {
    const violations = [];
    let inFence = false;
    let fenceMarker = '';
    let fenceLength = 0;
    let prev = 'blank';
    let listBodyIndent = -1;
    const codeLines = new Set();
    for (const [rangeStart, rangeEnd] of codeRanges) {
        for (let lineIndex = rangeStart; lineIndex < rangeEnd; lineIndex++) {
            codeLines.add(lineIndex);
        }
    }

    for (let i = 0; i < lines.length; i++) {
        const line = lines[i];
        if (codeLines.has(i)) {
            prev = 'fence';
            continue;
        }
        const indent = line.length - line.trimStart().length;
        if (!inFence && line.trim() !== '') {
            const markerMatch = /^([ ]{0,3}(?:[-+*]|\d{1,9}[.)])[ \t]+)\S/.exec(line);
            if (markerMatch !== null) {
                listBodyIndent = markerMatch[1].length;
            } else if (listBodyIndent >= 0 && indent < listBodyIndent) {
                listBodyIndent = -1;
            }
        }
        if (fenceRe.test(line)) {
            if (inFence) {
                const closing = closingFenceRe.exec(line);
                // 閉じは開始と同じマーカー文字種で、同じ長さ以上の場合のみ有効
                if (closing !== null && closing[1][0] === fenceMarker && closing[1].length >= fenceLength) {
                    inFence = false;
                    prev = 'fence';
                }
            } else {
                const opening = fenceRe.exec(line);
                inFence = true;
                fenceMarker = opening[1][0];
                fenceLength = opening[1].length;
                prev = 'fence';
            }

            continue;
        }
        if (inFence) {
            continue;
        }
        if (line.trim() === '') {
            prev = 'blank';
            continue;
        }
        const inListParagraph =
            listBodyIndent >= 0 && indent >= listBodyIndent && indent < listBodyIndent + 4;
        if (
            indentedRe.test(line) &&
            !inListParagraph &&
            (prev === 'blank' || prev === 'indented' || prev === 'fence' || prev === 'block')
        ) {
            prev = 'indented';
            continue;
        }
        if (/^#{1,6} /.test(line) || line.startsWith('|')) {
            // 見出し・表の行は本文として検査し、直後のインデント行はインデントコードブロックとして扱う
            const prose = replaceCodeSpans(line);
            if (hasUnclosedLink(prose)) {
                violations.push(i);
            }
            prev = 'block';
            continue;
        }
        // コードスパンの中のリンク表記(記法の例示)は本文ではないため無視する
        const prose = replaceCodeSpans(line);
        if (hasUnclosedLink(prose)) {
            violations.push(i);
        }
        prev = 'text';
    }

    return violations;
}

export default {
    names: ['broken-inline-link', 'md-broken-inline-link'],
    description: '行末で閉じられていないインラインリンク `[テキスト](URL` を検出する。なぜ/対処/NG/OK はこのルールの MESSAGE 定数を参照',
    tags: ['links'],
    function: (params, onError) => {
        const codeRanges = params.parsers.markdownit.tokens
            .filter((token) => token.type === 'fence' || token.type === 'code_block')
            .map((token) => token.map)
            .filter((range) => range !== null);
        for (const lineNumber of findBrokenInlineLinks(params.lines, codeRanges)) {
            onError({ lineNumber: lineNumber + 1, detail: MESSAGE });
        }
    },
};
