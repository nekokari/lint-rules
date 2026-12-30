import assert from 'node:assert/strict'
import { readdirSync } from 'node:fs'
import { describe, it } from 'node:test'

// 全 md-*-rule.mjs のメッセージ定数群(なぜ/対処/NG/OK のプレフィックス・MESSAGE 連結)を 1 箇所で検査する。
// ルールをディレクトリ走査で収集するため、新しいルールは MESSAGE を export すればこのテストに載る。

const ruleDirUrl = new URL('../markdownlint/', import.meta.url)
const rules = await Promise.all(
  readdirSync(ruleDirUrl)
    .filter((file) => /^md-.+-rule\.mjs$/.test(file))
    .sort()
    .map(async (file) => ({
      messages: await import(new URL(file, ruleDirUrl).href),
      name: file.replace(/^md-/, '').replace(/-rule\.mjs$/, ''),
    })),
)

// ルールごとの題意要求。例文の中身が題意を外れても落ちないよう、全ルールの例の題意を
// ルール名 → [定数名, 正規表現] のペアでここに要求する
const extras = {
  'bullet-list-limit': [
    // NG は複数トピックの多項目と 3 階層ネストが 1 見出し配下に混在する形を、
    // OK は下位見出しでのトピック分割と比較の表化を要求する
    ['NG_EXAMPLE', /^ {4}- 3 階層目の補足$/m],
    ['NG_EXAMPLE', /^- 色の仕様 1$/m],
    ['OK_EXAMPLE', /^### 層構造$/m],
    ['OK_EXAMPLE', /^\| フォーカス \| 枠線強調 \|$/m],
  ],
  'no-parens': [
    ['NG_EXAMPLE', /連ね/],
    ['OK_EXAMPLE', /統合|分割/],
  ],
  'broken-inline-link': [
    // NG は行末で閉じず次行へ続く形、OK は 1 行の中で開いて閉じる形を要求する
    ['NG_EXAMPLE', /\]\(setup\.\n/],
    ['OK_EXAMPLE', /\[セットアップガイド\]\(setup\.md#profile\)/],
  ],
  'no-soft-wrap': [
    ['NG_EXAMPLE', /複数行/],
    ['OK_EXAMPLE', /箇条書き/],
  ],
  'table-integrity': [
    // NG はヘッダ行の直後に区切り行を欠く形、OK は直後に区切り行を置く形を要求する
    ['NG_EXAMPLE', /^\| 項目 \| 規約 \|\n\| 例外処理/m],
    ['OK_EXAMPLE', /^\| 項目 \| 規約 \|\n\|---\|---\|/m],
  ],
}

describe('message contract', () => {
  for (const { messages, name } of rules) {
    const { HOW_TO_FIX, MESSAGE, NG_EXAMPLE, OK_EXAMPLE, WHY } = messages

    it(`${name} ルールは MESSAGE 定数群(WHY/HOW_TO_FIX/NG_EXAMPLE/OK_EXAMPLE/MESSAGE)を全て export する`, () => {
      // 欠けた export は undefined に分解されるため、各定数の型で契約を検証する
      const constants = [
        ['HOW_TO_FIX', HOW_TO_FIX],
        ['MESSAGE', MESSAGE],
        ['NG_EXAMPLE', NG_EXAMPLE],
        ['OK_EXAMPLE', OK_EXAMPLE],
        ['WHY', WHY],
      ]
      for (const [key, constant] of constants) {
        assert.equal(
          typeof constant,
          'string',
          `${key} が文字列として export されていません`,
        )
      }
    })

    it(`${name} ルールのメッセージは なぜ/対処/NG/OK を含む`, () => {
      assert.match(WHY, /^なぜ:/)
      assert.match(HOW_TO_FIX, /^対処:/)
      assert.match(NG_EXAMPLE, /^NG:/)
      assert.match(OK_EXAMPLE, /^OK:/)
      assert.equal(
        MESSAGE,
        [WHY, HOW_TO_FIX, NG_EXAMPLE, OK_EXAMPLE].join('\n'),
      )
      // 例文が題意を示すことはルールごとの extras で要求する
      for (const [key, pattern] of extras[name] ?? []) {
        assert.match(
          messages[key],
          pattern,
          `${name} の ${key} が題意を示していません`,
        )
      }
    })
  }
})
