import assert from 'node:assert/strict'
import { describe, it } from 'node:test'
import rule from '../markdownlint/md-bullet-list-limit-rule.mjs'
import { errorsOf, violationsOf } from './md-test-helpers.mjs'

describe('bullet-list-limit rule', () => {
  it('1 セクション内 7 項目(ネスト 2 階層含む)は違反 0 件', async () => {
    const fixture = [
      '# 見出し',
      '- 項目 1',
      '- 項目 2',
      '- 項目 3',
      '  - 子項目 3.1',
      '  - 子項目 3.2',
      '- 項目 4',
      '- 項目 5',
    ].join('\n')

    assert.deepEqual(await violationsOf(rule, fixture), [])
  })

  it('1 セクション内 8 項目で 8 項目目の行に 1 件違反が出る', async () => {
    const fixture = [
      '# 見出し',
      '- 項目 1',
      '- 項目 2',
      '- 項目 3',
      '- 項目 4',
      '- 項目 5',
      '- 項目 6',
      '- 項目 7',
      '- 項目 8',
    ].join('\n')

    assert.deepEqual(await violationsOf(rule, fixture), [9])
  })

  it('9〜10 項目でも違反は 8 項目目の 1 件のみで重複報告しない', async () => {
    const fixture = [
      '# 見出し',
      '- 項目 1',
      '- 項目 2',
      '- 項目 3',
      '- 項目 4',
      '- 項目 5',
      '- 項目 6',
      '- 項目 7',
      '- 項目 8',
      '- 項目 9',
      '- 項目 10',
    ].join('\n')

    assert.deepEqual(await violationsOf(rule, fixture), [9])
  })

  it('同一見出し配下で空行と段落を挟んだ複数リストも合算して 8 項目目で違反が出る', async () => {
    const fixture = [
      '# 見出し',
      '- 項目 1',
      '- 項目 2',
      '- 項目 3',
      '- 項目 4',
      '',
      '挟む段落。',
      '',
      '- 項目 5',
      '- 項目 6',
      '- 項目 7',
      '- 項目 8',
    ].join('\n')

    assert.deepEqual(await violationsOf(rule, fixture), [12])
  })

  it('見出しでセクションが切り替わるとカウンタがリセットされ、各 7 項目なら違反 0 件', async () => {
    const fixture = [
      '## セクション A',
      '- 項目 1',
      '- 項目 2',
      '- 項目 3',
      '- 項目 4',
      '- 項目 5',
      '- 項目 6',
      '- 項目 7',
      '### セクション B',
      '- 項目 1',
      '- 項目 2',
      '- 項目 3',
      '- 項目 4',
      '- 項目 5',
      '- 項目 6',
      '- 項目 7',
    ].join('\n')

    assert.deepEqual(await violationsOf(rule, fixture), [])
  })

  it('文書先頭〜最初の見出しまでの項目も 1 セクションとして数える', async () => {
    const fixture = [
      '- 項目 1',
      '- 項目 2',
      '- 項目 3',
      '- 項目 4',
      '- 項目 5',
      '- 項目 6',
      '- 項目 7',
      '- 項目 8',
    ].join('\n')

    assert.deepEqual(await violationsOf(rule, fixture), [8])
  })

  it('ネスト 3 階層目で深さ違反が出る。合計項目数が 7 以下でも検出される', async () => {
    const fixture = [
      '# 見出し',
      '- 項目 1',
      '  - 子項目 1.1',
      '    - 孫項目 1.1.1',
      '- 項目 2',
      '- 項目 3',
    ].join('\n')

    assert.deepEqual(await violationsOf(rule, fixture), [4])
  })

  it('同じ 3 階層目リスト内の複数項目でも深さ違反は最初の 1 件のみ', async () => {
    const fixture = [
      '# 見出し',
      '- 項目 1',
      '  - 子項目 1.1',
      '    - 孫項目 1.1.1',
      '    - 孫項目 1.1.2',
      '    - 孫項目 1.1.3',
    ].join('\n')

    assert.deepEqual(await violationsOf(rule, fixture), [4])
  })

  it('番号付きリスト 1.〜10. は違反 0 件', async () => {
    const fixture = [
      '# 見出し',
      '1. 手順 1',
      '2. 手順 2',
      '3. 手順 3',
      '4. 手順 4',
      '5. 手順 5',
      '6. 手順 6',
      '7. 手順 7',
      '8. 手順 8',
      '9. 手順 9',
      '10. 手順 10',
    ].join('\n')

    assert.deepEqual(await violationsOf(rule, fixture), [])
  })

  it('番号付きリスト内にネストした - 項目はカウントされ、8 項目目で違反が出る', async () => {
    const fixture = [
      '# 見出し',
      '1. 手順 1',
      '   - 補足 1',
      '   - 補足 2',
      '   - 補足 3',
      '1. 手順 2',
      '   - 補足 4',
      '   - 補足 5',
      '   - 補足 6',
      '1. 手順 3',
      '   - 補足 7',
      '   - 補足 8',
    ].join('\n')

    assert.deepEqual(await violationsOf(rule, fixture), [12])
  })

  it('番号付きリスト内にネストした - の 3 階層目も深さ違反になる', async () => {
    const fixture = [
      '# 見出し',
      '1. 手順 1',
      '   - 補足 1',
      '     - 詳細 1',
      '       - 深すぎる補足',
    ].join('\n')

    assert.deepEqual(await violationsOf(rule, fixture), [5])
  })

  it('blockquote 内の - 項目は検査対象外', async () => {
    const fixture = [
      '# 見出し',
      '> - 引用内の項目 1',
      '> - 引用内の項目 2',
      '>   - 引用内のネスト項目',
      '>   - 引用内のネスト項目 2',
      '>   - 引用内のネスト項目 3',
      '>   - 引用内のネスト項目 4',
      '>   - 引用内のネスト項目 5',
      '>   - 引用内のネスト項目 6',
      '>   - 引用内のネスト項目 7',
      '>   - 引用内のネスト項目 8',
    ].join('\n')

    assert.deepEqual(await violationsOf(rule, fixture), [])
  })

  it('コードブロック内の - 行は検査対象外', async () => {
    const fixture = [
      '# 見出し',
      '```text',
      '- 項目 1',
      '- 項目 2',
      '- 項目 3',
      '- 項目 4',
      '- 項目 5',
      '- 項目 6',
      '- 項目 7',
      '- 項目 8',
      '```',
    ].join('\n')

    assert.deepEqual(await violationsOf(rule, fixture), [])
  })

  it('max_items の上書き後の上限で検査され、診断本文も同じ上限を示す', async () => {
    const fixture = [
      '# 見出し',
      '- 項目 1',
      '- 項目 2',
      '- 項目 3',
      '- 項目 4',
      '- 項目 5',
      '- 項目 6',
    ].join('\n')

    const errors = await errorsOf(rule, fixture, { max_items: 5 })

    assert.deepEqual(
      errors.map((error) => error.lineNumber),
      [7],
    )
    assert.match(errors[0].errorDetail, /6 項目以上/)
    assert.match(errors[0].errorDetail, /1 セクション 5 項目以内/)
    assert.doesNotMatch(errors[0].errorDetail, /7 項目以内/)
  })

  it('max_depth の上書き後の上限で検査され、診断本文も同じ上限を示す', async () => {
    const fixture = [
      '# 見出し',
      '- 項目 1',
      '  - 子項目 1.1',
    ].join('\n')

    const errors = await errorsOf(rule, fixture, { max_depth: 1 })

    assert.deepEqual(
      errors.map((error) => error.lineNumber),
      [3],
    )
    assert.match(errors[0].errorDetail, /2 階層以上/)
    assert.match(errors[0].errorDetail, /ネスト 1 階層以内/)
    assert.doesNotMatch(errors[0].errorDetail, /ネスト 2 階層以内/)
  })

  it('max_depth を広げた上書きでは 3 階層目も違反にならない', async () => {
    const fixture = [
      '# 見出し',
      '- 項目 1',
      '  - 子項目 1.1',
      '    - 孫項目 1.1.1',
    ].join('\n')

    assert.deepEqual(await violationsOf(rule, fixture, { max_depth: 3 }), [])
  })
})
