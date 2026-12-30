// 1 つの見出しセクション内の順不同箇条書きの項目数とネスト深さを検査する markdownlint custom rule。
// 1 見出し配下に - 項目を延々と並べると「箇条書きの壁」になり一覧性が崩れるため、
// 1 セクションの項目数上限とネスト深さ上限を機械強制する。
// 検出は markdown-it の token（parser: 'markdownit' で受ける）の 1 回の走査で行い、
// 項目数と深さは同一走査内で数える。
//
// セクションは見出し（h1〜h6）で区切る。文書先頭から最初の見出しまでも 1 セクションとして
// 扱う。空行や段落で分断された複数リストも同一見出し配下なら合算するため、空行分断で
// 上限を回避できない。番号付きリスト自体の項目は数えないが、番号付きリスト内にネストした
// - 項目は直近親が順不同リストのためカウント・深さ検査の対象になる。
//
// 検査対象外: blockquote 内（引用元の構造を改変できないため）。フェンス・インデント
// コードブロック・HTML ブロック・テーブルは bullet_list_open を生成しないため自動的に
// 除外される。
//
// 既知の限界: markdown-it が解釈しない記法の中のリストは token を生成しないため検出できない。

import { matchesAnyPattern } from '../lib/load-config.mjs';

// 1 セクション内の順不同箇条書き項目数の上限。ネスト内の項目も含む
const DEFAULT_MAX_ITEMS = 7
// 順不同箇条書きのネスト深さの上限。深いネストは一覧性を崩すため制限する
const DEFAULT_MAX_DEPTH = 2

const buildWhy = (maxItems, maxDepth) =>
  `なぜ: 1 つの見出し配下に箇条書きが ${maxItems + 1} 項目以上並ぶ、または ${maxDepth + 1} 階層以上ネストすると、一覧性が崩れて複数トピックや比較表が箇条書きの壁に埋もれる。`

const buildHowToFix = (maxItems, maxDepth) =>
  `対処: トピックごとに下位見出しで分割する、比較や対応関係は表に組み替える、コードから読める写経や重複項目を削除して 1 セクション ${maxItems} 項目以内・ネスト ${maxDepth} 階層以内に収める。空行での分断や番号付きリストへの機械的な置き換えで回避しない。`

export const NG_EXAMPLE = [
  'NG: 複数トピックと 3 階層ネストが 1 見出し配下に混在した箇条書きの仮構例',
  '- 層構造の仕様 1',
  '- 層構造の仕様 2',
  '- 層構造の仕様 3',
  '- 状態の仕様 1',
  '  - 状態の補足 1',
  '    - 3 階層目の補足',
  '- 状態の仕様 2',
  '- 色の仕様 1',
  '- 色の仕様 2',
].join('\n')

export const OK_EXAMPLE = [
  'OK: 下位見出しでトピックを分割し、対応関係を表にした形',
  '### 層構造',
  '- 層構造の仕様 1',
  '- 層構造の仕様 2',
  '',
  '### 状態と色',
  '| 状態 | 表現 |',
  '|---|---|',
  '| 無効 | ミュート背景 |',
  '| フォーカス | 枠線強調 |',
].join('\n')

const buildMessage = (maxItems, maxDepth) =>
  [
    buildWhy(maxItems, maxDepth),
    buildHowToFix(maxItems, maxDepth),
    NG_EXAMPLE,
    OK_EXAMPLE,
  ].join('\n')

export const WHY = buildWhy(DEFAULT_MAX_ITEMS, DEFAULT_MAX_DEPTH)
export const HOW_TO_FIX = buildHowToFix(DEFAULT_MAX_ITEMS, DEFAULT_MAX_DEPTH)
export const MESSAGE = buildMessage(DEFAULT_MAX_ITEMS, DEFAULT_MAX_DEPTH)

const collectBulletLimitLines = (tokens, maxItems, maxDepth) => {
  const violations = new Set()
  let quoteDepth = 0
  // 現セクションの順不同箇条書き項目数。見出しでリセットする
  let sectionBulletCount = 0
  // 項目数超過はセクションあたり 1 回だけ報告し、超過後の各項目でスパムしない
  let sectionLimitReported = false
  // 開いているリストの種別スタック。bulletDepth は 'bullet' の個数
  const listStack = []
  // bullet_list_open ごとの深さ違反報告済みフラグ。listStack と平行に保ち、
  // 同じリストブロック内の 2 項目目以降でスパムしない
  const depthReportedStack = []

  for (const token of tokens) {
    if (token.type === 'blockquote_open') {
      quoteDepth += 1
    } else if (token.type === 'blockquote_close') {
      quoteDepth -= 1
    } else if (quoteDepth === 0 && token.type === 'heading_open') {
      // 見出しでセクションを切り替える。文書先頭〜最初の見出しまでを 1 セクションとして扱う
      sectionBulletCount = 0
      sectionLimitReported = false
    } else if (token.type === 'bullet_list_open') {
      listStack.push('bullet')
      depthReportedStack.push(false)
    } else if (token.type === 'ordered_list_open') {
      listStack.push('ordered')
      depthReportedStack.push(false)
    } else if (token.type === 'bullet_list_close' || token.type === 'ordered_list_close') {
      listStack.pop()
      depthReportedStack.pop()
    } else if (
      quoteDepth === 0 &&
      token.type === 'list_item_open' &&
      listStack.at(-1) === 'bullet'
    ) {
      // 番号付きリスト自体の項目は数えない。番号付き内にネストした - 項目は直近親が
      // bullet なのでここに流れ込み、カウント・深さ検査の両方の対象になる
      const bulletDepth = listStack.filter((kind) => kind === 'bullet').length
      sectionBulletCount += 1
      if (sectionBulletCount === maxItems + 1 && !sectionLimitReported) {
        violations.add(token.lineNumber)
        sectionLimitReported = true
      }
      if (bulletDepth > maxDepth && !depthReportedStack.at(-1)) {
        violations.add(token.lineNumber)
        depthReportedStack[depthReportedStack.length - 1] = true
      }
    }
  }

  return [...violations].sort((a, b) => a - b)
}


export default {
  description:
    '1 見出しセクション内の順不同箇条書きの項目数とネスト深さを検査する。診断文は設定された上限から生成する',
  function: (params, onError) => {
    // config が true の場合も Primitive のプロパティ参照は undefined になり既定値に落ちる
    const {
      max_depth: maxDepth = DEFAULT_MAX_DEPTH,
      max_items: maxItems = DEFAULT_MAX_ITEMS,
      include_paths: includePaths = [],
    } = params.config
    if (includePaths.length > 0 && !matchesAnyPattern(params.name.replace(/\\/g, '/'), includePaths)) {
      return
    }
    const lineNumbers = collectBulletLimitLines(
      params.parsers.markdownit.tokens,
      maxItems,
      maxDepth,
    )
    const message = buildMessage(maxItems, maxDepth)
    for (const lineNumber of lineNumbers) {
      onError({ detail: message, lineNumber })
    }
  },
  names: ['bullet-list-limit', 'md-bullet-list-limit'],
  parser: 'markdownit',
  tags: ['list', 'structure'],
}
