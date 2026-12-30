import assert from 'node:assert/strict';
import test from 'node:test';
import { findBrokenTables } from '../markdownlint/md-table-integrity-rule.mjs';

test('正常なテーブル(ヘッダ区切りあり)は検出しない', () => {
    const lines = [
        '| 項目 | 規約 |',
        '|---|---|',
        '| Controller | try/catch 禁止 |',
        '',
        '段落行。',
    ];

    assert.deepEqual(findBrokenTables(lines), []);
});

test('ヘッダ区切りの無いテーブル行ブロックを検出する', () => {
    const lines = [
        '前置きの段落。',
        '| DocBlock | ルール A |',
        '| 行長 | ルール B |',
    ];

    assert.deepEqual(findBrokenTables(lines), [1]);
});

test('継続行(非テーブル行)が挟まるとブロックが分断され、区切りの無い後続ブロックを検出する', () => {
    const lines = [
        '| 項目 | 規約 |',
        '|---|---|',
        '| コンテナ解決 | make(Class::class) |',
        '  詳細は Rule.php 参照。',
        '| DocBlock | ルール A |',
        '| 行長 | ルール B |',
    ];

    assert.deepEqual(findBrokenTables(lines), [4]);
});

test('単独のテーブル行も区切りを欠くため検出する', () => {
    const lines = [
        '段落。',
        '',
        '| コントローラ | 1エンドポイント1コントローラ |',
        '',
        '後続の段落。',
    ];

    assert.deepEqual(findBrokenTables(lines), [2]);
});

test('コードブロック内の縦線行は検査せず、閉じ後の行は検査する', () => {
    const lines = [
        '```text',
        '| 項目 | 規約 |',
        '|---|---|',
        '| A | B |',
        '```',
        '| 項目 | 規約 |',
        '| 行 | 値 |',
    ];

    assert.deepEqual(findBrokenTables(lines), [5]);
});

test('引用ブロック内の縦線行は検査しない', () => {
    const lines = [
        '> | 項目 | 規約 |',
        '> |---|---|',
    ];

    assert.deepEqual(findBrokenTables(lines), []);
});

test('ブロックの終端までテーブルが続く場合も検出する', () => {
    const lines = [
        '| 項目 | 規約 |',
        '| Controller | try/catch 禁止 |',
    ];

    assert.deepEqual(findBrokenTables(lines), [0]);
});

test('先頭・末尾の縦線を省略した区切り行は有効で、後続行は同じブロックに含まれる', () => {
    const lines = [
        '| A | B |',
        '--- | ---',
        '| 1 | 2 |',
        '',
        '段落。',
    ];

    assert.deepEqual(findBrokenTables(lines), []);
});

test('縦線を含まない区切り予定の行は setext 見出しと区別できないため区切り行とみなさない', () => {
    const lines = [
        '| A | B |',
        '---',
        '| 1 | 2 |',
    ];

    // `---` は setext 見出しになり区切り行でないため、ヘッダ行と後続の単独行の両方が違反になる
    assert.deepEqual(findBrokenTables(lines), [0, 2]);
});

test('区切り行の全列にハイフンが必要で、列数はヘッダと一致する', () => {
    const lines = [
        '| A | B |',
        '| : | - |',
        '',
        '| A | B |',
        '|---|',
        '',
        '| A | B |',
        '| :--- | :---: |',
    ];

    assert.deepEqual(findBrokenTables(lines), [0, 3]);
});

test('終了フェンスは開始と同じ文字種で開始以上の長さの場合のみ有効', () => {
    const lines = [
        '````',
        '| A |',
        '```',
        '| B |',
        '````',
        '| A | B |',
        '|---|---|',
    ];

    assert.deepEqual(findBrokenTables(lines), []);
});

test('終了フェンスは情報文字列を持てず、情報文字列付きの行では閉じない', () => {
    const lines = [
        '```text',
        '| A |',
        '```text',
        '| B |',
        '```',
        '| A | B |',
        '|---|---|',
    ];

    assert.deepEqual(findBrokenTables(lines), []);
});

test('タブでインデントした行はテーブル行として扱わない', () => {
    const lines = [
        'コード例。',
        '\t| A | B |',
        '\t| C | D |',
    ];

    assert.deepEqual(findBrokenTables(lines), []);
});

test('エスケープされた縦線は列区切りに数えず、リテラルのバックスラッシュに続く縦線は列区切りに数える', () => {
    const escaped = [
        '| A\\| B | C |',
        '|---|---|',
    ];
    // \| はリテラルのため 1 セル目は A\| B となり、2 列の区切り行と一致する
    assert.deepEqual(findBrokenTables(escaped), []);

    const literalBackslash = [
        '| A\\\\| B |',
        '|---|---|',
    ];
    // \\| はリテラルのバックスラッシュに続く区切りのため 2 列となり、区切り行と一致する
    assert.deepEqual(findBrokenTables(literalBackslash), []);
});

test('リスト記号で始まるフェンス内は検査せず閉じ後は通常検査する', () => {
    const lines = [
        '- ```text',
        '  | a | b |',
        '  ````',
        '| x | y |',
    ];

    assert.deepEqual(findBrokenTables(lines), [3]);
});

test('リスト記号で始まる行は終了フェンスとして扱わない', () => {
    const lines = [
        '```text',
        '- ```',
        '| A | B |',
        '```',
    ];

    assert.deepEqual(findBrokenTables(lines), []);
});

test('4 スペースインデントのリスト記号行はフェンス開始として扱わない', () => {
    const lines = [
        '    - ```text',
        '| A | B |',
    ];

    assert.deepEqual(findBrokenTables(lines), [1]);
});
