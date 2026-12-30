// Markdown 本文のカッコを検出する markdownlint custom rule。
// カッコ付きで記載する時点で一文として成立していない。検出は markdown-it の token
// (parser: 'markdownit' で受ける) の 1 回の走査で行い、blockquote 外の inline children
// のうち text child の半角 ( ) と全角 （ ）を検査する。
//
// インラインリンク・画像記法 [text](url) の ]( はリンクの token に吸収されて text child
// に現れないため、token.content の生ソースから検出する。リポジトリの方針はリンクを
// 参照リンク [text][ref] で書くことなので、リンク記法のカッコも検出対象になる。
// 生ソースからは区切りのバッククォート長を合わせてコードスパンを剥ぎ、子トークンの
// html_inline と autolink 区間を空白化してから探すため、コードスパンや HTML タグ、
// autolink の URL 内部の ]( は誤検出にならない。剥いだスパンの生ソース上の終端は
// 記録して code_inline 子トークンの位置合わせに再利用し、エスケープによる
// 走査位置のずれを防ぐ。エスケープされたバッククォートは
// markdown-it も区切りにしないため、区切りの開始判定から外す。段落が複数行のときは
// ]( の位置までの改行数を加算してリンクの実在行を報告する。
//
// 検査対象外: blockquote 内・コードスパン (code_inline)・インライン HTML (html_inline)。
// フェンス・インデントコードブロック・HTML ブロックは inline token を生成しないため
// 自動的に除外される。autolink 記法 <URL> の URL は text child に現れるため、
// markup が autolink のリンク区間を対象外にする。リンクの label は本文として検査する。
// 参照リンク [text][ref] は ]( を含まず、参照リンク定義行 [x]: url は token を生成しないため
// いずれも検査対象にならない。テーブルのセル内も本文として検査する。
//
// 既知の限界: markdown-it が解釈しない記法の中の記述は、書かれたテキストのまま検査対象になる。


export const WHY = 'なぜ: カッコ付きで記載する時点で一文として成立していない。補足をカッコで連ねると 1 行に複数の命題が詰まり、行は単一命題でなくなる。';

export const HOW_TO_FIX = '対処: 補足はカッコを使わず本文に統合するか、文を分割する。意味が変わらない範囲で書き直す。';

export const NG_EXAMPLE = [
    'NG: カッコで補足を連ねた行(仮構の例)',
    '- 折り返し(文の途中の改行)はしない。収まらない主張は主張を分割する(1 行 = 1 命題)',
].join('\n');

export const OK_EXAMPLE = [
    'OK: 補足を本文に統合し、主張を分割した形',
    '- 文の途中の改行はしない',
    '- 収まらない主張は主張を分割する。1 行は 1 命題にする',
].join('\n');

export const MESSAGE = [WHY, HOW_TO_FIX, NG_EXAMPLE, OK_EXAMPLE].join('\n');

const hasParen = (text) => /[()（）]/.test(text);

/**
 * コードスパンは CommonMark と同じく「開始と同じ長さのバックティック列」で閉じるまでを
 * 本文外扱いに空白化する。長さの異なる列は閉じ区切りとみなさないため、閉じを持たない
 * 開始列は文字として残し、列の後ろから探し直す。開始区切りの判定は markdown-it の
 * エスケープ解釈に合わせ、バックスラッシュでエスケープされたバッククォートを
 * 区切りにしない。行番号を数えるため改行は保持する
 * @param {string} content inline token の生ソース
 * @returns {{blanked: string, ranges: number[]}}
 *     blanked はコードスパンが空白化された生ソース、ranges は空白化した各スパンの
 *     生ソース上の終端位置 (排他)。閉じを持たない開始列は ranges に含めない
 */
const blankCodeSpans = (content) => {
    let blanked = '';
    const ranges = [];
    let i = 0;
    while (i < content.length) {
        // 次の開始区切りまで、エスケープは文字のまま読み飛ばす
        let start = i;
        for (; start < content.length; start++) {
            if (content[start] === '\\') {
                start += 1;
                continue;
            }
            if (content[start] === '`') break;
        }
        if (start >= content.length) {
            return { blanked: blanked + content.slice(i), ranges };
        }
        blanked += content.slice(i, start);
        let length = 1;
        for (let at = start + 1; at < content.length && content[at] === '`'; at++) {
            length += 1;
        }
        const close = new RegExp(`(?<!\`)\`{${length}}(?!\`)`).exec(content.slice(start + length));
        if (close === null) {
            blanked += content.slice(start, start + length);
            i = start + length;
            continue;
        }
        const spanEnd = start + length + close.index + length;
        blanked += content.slice(start, spanEnd).replace(/[^\n]/g, ' ');
        ranges.push(spanEnd);
        i = spanEnd;
    }
    return { blanked, ranges };
};

/**
 * 生ソースから ]( 検査の対象外区間を長さ保持で空白化する。
 * コードスパンは blankCodeSpans が一度だけ求めた区間を子トークン順に使い、
 * インライン HTML は子トークンを先頭から順に追って生ソース上の位置を
 * 特定してから空白化する。同じ内容がエスケープされて本文にも現れる場合、
 * 本文側を誤って空白化しない。autolink は生ソースでは <URL> の
 * 形で現れるため、子トークン text の生 URL で区間を探して空白化する。
 * 行番号を数えるため改行は保持する
 * @param {string} content inline token の生ソース
 * @param {Array} children inline token の子トークン
 * @returns {string} 対象外区間が空白化された生ソース
 */
const blankExcludedRanges = (content, children) => {
    let { blanked, ranges } = blankCodeSpans(content);
    let cursor = 0;
    // code_inline 子トークンが次に対応するコードスパンの区間
    let rangeIndex = 0;
    // autolink の link_open と link_close のあいだの text child が URL の生値を持つ
    let inAutolink = false;
    for (const child of children) {
        if (child.type === 'link_open' && child.markup === 'autolink') {
            inAutolink = true;
        } else if (child.type === 'link_close' && child.markup === 'autolink') {
            inAutolink = false;
        } else if (inAutolink === true && child.type === 'text') {
            const range = `<${child.content}>`;
            const at = blanked.indexOf(range, cursor);
            if (at !== -1) {
                blanked = blanked.slice(0, at) + range.replace(/[^\n]/g, ' ') + blanked.slice(at + range.length);
                cursor = at + range.length;
            }
        } else if (child.type === 'text' || child.type === 'softbreak' || child.type === 'hardbreak') {
            // html_inline の手前に同じ内容の本文があっても、それを空白化しないよう
            // 子トークンを先頭から順に追って html_inline の生ソース上の開始位置を特定する
            cursor += child.content.length;
        } else if (child.type === 'code_inline') {
            // 内容は空白化済みで生ソースと一致しないため、markup + content + markup では
            // 元の区間を復元できない。また手前の text child のエスケープは生ソースを
            // content より長くするため、cursor を content.length で進めると走査開始位置が
            // 手前にずれて区切り列を誤認する。コードスパンの区間は blankCodeSpans が
            // 生ソース上で一度だけ求めた範囲を子トークン順に使い、cursor をその終端へ進める
            if (rangeIndex < ranges.length) {
                cursor = ranges[rangeIndex];
                rangeIndex += 1;
            }
        } else if (child.type !== 'html_inline') {
            continue;
        } else {
            const at = blanked.indexOf(child.content, cursor);
            if (at === -1) continue;
            blanked = blanked.slice(0, at) + child.content.replace(/[^\n]/g, ' ') + blanked.slice(at + child.content.length);
            cursor = at + child.content.length;
        }
    }
    return blanked;
};

const linkParenLineOffsets = (blanked) => {
    const offsets = [];
    let offset = 0;
    let scanned = 0;
    for (let at = blanked.indexOf(']('); at !== -1; at = blanked.indexOf('](', at + 2)) {
        for (; scanned < at; scanned++) {
            if (blanked[scanned] === '\n') offset += 1;
        }
        offsets.push(offset);
    }
    return offsets;
};

const collectParenLines = (tokens) => {
    const violations = new Set();
    let quoteDepth = 0;
    // autolink 記法のリンク区間内か。リンクは入れ子にならないため boolean で足りる
    let inAutolink = false;

    for (const token of tokens) {
        if (token.type === 'blockquote_open') {
            quoteDepth += 1;
        } else if (token.type === 'blockquote_close') {
            quoteDepth -= 1;
        } else if (quoteDepth === 0 && token.type === 'inline') {
            // リンク記法の ]( は text child に現れないため、生ソースから検出する。
            // 参照リンク [text][ref] は ]( を含まないため違反にならない。
            // 段落が複数行のときはすべての ]( の位置から実在行へ補正する
            const blanked = blankExcludedRanges(token.content, token.children);
            for (const offset of linkParenLineOffsets(blanked)) {
                violations.add(token.lineNumber + offset);
            }
            // markdownlint は html_inline 内の改行を子トークンの行番号へ
            // 加算しないため、続く本文 child の実在行を改行数で補正する
            let htmlExtraLines = 0;
            for (const child of token.children) {
                if (child.type === 'link_open' && child.markup === 'autolink') {
                    inAutolink = true;
                } else if (child.type === 'link_close' && child.markup === 'autolink') {
                    inAutolink = false;
                } else if (child.type === 'html_inline') {
                    htmlExtraLines += (child.content.match(/\n/g) ?? []).length;
                } else if (inAutolink === false && child.type === 'text' && hasParen(child.content)) {
                    violations.add(child.lineNumber + htmlExtraLines);
                }
            }
        }
    }

    return [...violations].sort((a, b) => a - b);
};

export default {
    description: 'Markdown 本文の半角・全角カッコを検出する。なぜ/対処/NG/OK はこのルールの MESSAGE 定数を参照',
    function: (params, onError) => {
        const lineNumbers = collectParenLines(params.parsers.markdownit.tokens);
        for (const lineNumber of lineNumbers) {
            onError({ detail: MESSAGE, lineNumber });
        }
    },
    names: ['no-parens', 'md-no-parens'],
    parser: 'markdownit',
    tags: ['content'],
};
