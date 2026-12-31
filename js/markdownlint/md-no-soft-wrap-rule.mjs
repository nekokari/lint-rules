// Markdown の折り返し (文の途中の改行) を検出する markdownlint custom rule。
// 折り返された散文は diff の行単位レビューを壊し、追記が元の行の意味を変えるため、
// 段落・箇条書きは 1 行 = 1 命題で書く規約を機械強制する。
// 検出は markdown-it の token (parser: 'markdownit' で受ける) の 1 回の走査で行う。
// 違反は次の形のいずれかで現れる。inline token の children に softbreak / hardbreak が現れたときの
// break 直後 child の行と、同一箇条書き項目内に 2 つ目以降の paragraph が現れたときの
// その開始行 (空行やフェンスコードブロック等で分断された場合も同じ)。
//
// 検査対象外: blockquote 内とテーブル内部。フェンス・インデントコードブロック・
// HTML ブロックは children を持つ token を生成しないため自動的に除外される。
//
// 既知の限界: markdown-it はコードスパン内部の改行をコードスパンのトークンに含めるため
// softbreak を出さず、スパン内部の行は検出できない。markdown-it が解釈しない
// 記法 (数式ブロック等) の中の改行は、段落の継続として違反になる。


export const WHY = 'なぜ: 文の途中の改行(折り返し)は diff の行単位レビューを壊し、後続の追記が元の行の意味を変える。段落・箇条書きは 1 行に書き、1 行は 1 命題にする。';

export const HOW_TO_FIX = '対処: 文の途中で改行せず 1 行へまとめる。1 行に収まらない主張は主張を分割し、不変条件などは 1 項目 1 行の箇条書きにする。';

export const NG_EXAMPLE = [
    'NG: 折り返された散文塊(1 つの主張が複数行に跨がる仮構の例)',
    '既定のワーカーは database キューを使い、ジョブがタイムアウトを',
    '宣言しないときのフォールバックは 60 秒である。この値は再試行の',
    '待ち時間とも組み合わさるため、運用環境ごとに上書きして調整する。',
].join('\n');

export const OK_EXAMPLE = [
    'OK: 同じ内容を不変条件の箇条書き(1 項目 1 行)にした形',
    '- 既定ワーカーは database キューを使い、タイムアウト未指定時のフォールバックは 60 秒',
    '- フォールバック値は再試行の待ち時間と組み合わさるため、運用環境ごとに上書きして調整する',
].join('\n');

export const MESSAGE = [WHY, HOW_TO_FIX, NG_EXAMPLE, OK_EXAMPLE].join('\n');

const collectSoftWrapLines = (tokens) => {
    const violations = new Set();
    let quoteDepth = 0;
    let tableDepth = 0;
    // 箇条書き項目ごとの paragraph 出現数。空行を挟んだ継続は inline children の
    // break として現れないため、paragraph の 2 度目の出現で判定する
    const itemParagraphCounts = [];

    for (const token of tokens) {
        if (token.type === 'blockquote_open') {
            quoteDepth += 1;
        } else if (token.type === 'blockquote_close') {
            quoteDepth -= 1;
        } else if (token.type === 'table_open') {
            tableDepth += 1;
        } else if (token.type === 'table_close') {
            tableDepth -= 1;
        } else if (token.type === 'list_item_open') {
            itemParagraphCounts.push(0);
        } else if (token.type === 'list_item_close') {
            itemParagraphCounts.pop();
        } else if (quoteDepth === 0 && tableDepth === 0) {
            if (token.type === 'paragraph_open') {
                if (itemParagraphCounts.length > 0) {
                    const count = itemParagraphCounts.at(-1) + 1;
                    itemParagraphCounts[itemParagraphCounts.length - 1] = count;
                    if (count >= 2) {
                        violations.add(token.lineNumber);
                    }
                }
            } else if (token.type === 'inline') {
                const children = token.children;
                for (let i = 0; i < children.length - 1; i++) {
                    const child = children[i];
                    const next = children[i + 1];
                    if (child.type === 'softbreak' || child.type === 'hardbreak') {
                        violations.add(next.lineNumber);
                    }
                }
            }
        }
    }

    return [...violations].sort((a, b) => a - b);
};

export default {
    description: '文の途中の改行(折り返し)を検出する(段落・箇条書きは 1 行)。なぜ/対処/NG/OK はこのルールの MESSAGE 定数を参照',
    function: (params, onError) => {
        const lineNumbers = collectSoftWrapLines(params.parsers.markdownit.tokens);
        for (const lineNumber of lineNumbers) {
            onError({ detail: MESSAGE, lineNumber });
        }
    },
    names: ['no-soft-wrap', 'md-no-soft-wrap'],
    parser: 'markdownit',
    tags: ['line'],
};
