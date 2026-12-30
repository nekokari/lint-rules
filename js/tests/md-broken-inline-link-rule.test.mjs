import assert from 'node:assert/strict';
import test from 'node:test';
import rule, { findBrokenInlineLinks } from '../markdownlint/md-broken-inline-link-rule.mjs';
import { violationsOf } from './md-test-helpers.mjs';

test('行末で閉じていないリンクを検出する', () => {
    const lines = [
        '手順の詳細は [セットアップガイド](docs/setup.',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [0]);
});

test('同じ行内で閉じたリンクは検出しない', () => {
    const lines = [
        '手順の詳細は [セットアップガイド](docs/setup.md)を参照。',
        '[プレーンテキスト](https://example.com)',
        '![画像](img.png)も閉じていれば検出しない。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), []);
});

test('URL 内に括弧を含み同じ行で閉じたリンクは検出しない', () => {
    const lines = [
        '[ウィキ](https://example.com/wiki/Page_(disambiguation))を参照。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), []);
});

test('URL の括弧が不平衡なリンクは、後続の閉じたリンクがあっても検出する', () => {
    const lines = [
        '[a](x(y) と [b](z) を見る。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [0]);
});

test('エスケープされた括弧は対応数に含めない', () => {
    const lines = [
        '[a](b\\(c\\)) を見る。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), []);
});

test('エスケープ括弧の後ろに対応する閉じが無いリンクは検出する', () => {
    const lines = [
        '[a](b\\(c',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [0]);
});

test('複数バックティックのコードスパン内のリンク表記は検出しない', () => {
    const lines = [
        '記法は ``[x](y`z`` のように二重バックティックで書く。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), []);
});

test('長さの異なるバックティック列は閉じ区切りにならない', () => {
    // 開始 2 連に対して単一のバックティックは閉じにならず、行全体の未閉じとして扱う
    const lines = [
        '記法は ``[x](broken のまま終わる。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [0]);
});

test('行末で切れた URL(閉じ括弧が次の行)は検出する', () => {
    // リンクの URL が行末で切れ、空行を挟んだ次の段落に「yml)」等の
    // 続きが現れる形を検出する
    const lines = [
        '[CI](.github/workflows/ci.',
        '',
        'yml) は PR で動く。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [0]);
});

test('フェンス内の行は検査せず、閉じ後の行は検査する', () => {
    const lines = [
        '```text',
        '未閉じのリンク [x](y',
        '```',
        '[閉じ直後で切れた](リンク',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [3]);
});

test('コードスパン内のリンク表記(記法の例示)は検出しない', () => {
    const lines = [
        '記法は `[テキスト](URL` の形で書く。',
        '説明の途中で `[x](y` を例示しても誤検出しない。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), []);
});

test('インデントコードブロックの行は検査しない', () => {
    const lines = [
        'コマンド例:',
        '',
        '    curl [x](y',
        '[検査される行](切れた',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [3]);
});

test('参照形式のリンクと角括弧のみの行は検出しない', () => {
    const lines = [
        '[参照形式][label] の定義。',
        '[label]: https://example.com',
        '角括弧だけの [配列] 表記。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), []);
});

test('表の行でも未閉じリンクを検出する', () => {
    const lines = [
        '| 手順 | リンク |',
        '|---|---|',
        '| 1 | [ガイド](docs/guide.',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [2]);
});

test('箇条書き項目の未閉じリンクを検出する', () => {
    const lines = [
        '- [手順ガイド](docs/guide',
        '- [閉じた項目](docs/other.md)',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [0]);
});

test('未閉じリンクの後に閉じたリンクが続く行も検出する', () => {
    const lines = [
        '[a](b と [c](d) を見る。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [0]);
});

test('閉じたリンクの後に未閉じリンクが続く行も検出する', () => {
    const lines = [
        '[a](b) と [c](d を見る。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [0]);
});

test('同一行に閉じたリンクが 2 つある行は検出しない', () => {
    const lines = [
        '[a](b) と [c](d) を見る。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), []);
});

test('本文の直後のインデント行(段落の lazy 継続)にある未閉じリンクを検出する', () => {
    const lines = [
        '手順の概要はガイドを参照する。',
        '    - 詳細は [ガイド](docs/guide. を開く。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [1]);
});

test('空行の直後のインデントコードブロックは検査せず、終了後の本文は検査する', () => {
    const lines = [
        'サンプルを示す。',
        '',
        '    const sample = "[x](y',
        '',
        '本文の段落は [ガイド](docs/guide. で切れている。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [4]);
});

test('閉じフェンスの直後のインデント行(インデントコードブロック)は検査しない', () => {
    const lines = [
        '```text',
        'x',
        '```',
        '    設定 [x](y src',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), []);
});

test('空行の直後の 4 スペース インデント フェンスはフェンス開始として扱わない', () => {
    // トップレベルの 4+ スペース行はインデントコードブロックである
    const lines = [
        '',
        '    ```text',
        '    [x](broken',
        '    ```',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), []);
});

test('本文の直後の 4 スペース インデント フェンス行は段落の続きとして検査する', () => {
    // インデントコードブロックは段落を中断できないため、フェンス記法の行も本文の続きである
    const lines = [
        '段落本文 [guide](docs/g.',
        '    ```',
        '    [x](broken',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [0, 2]);
});

test('リスト記号に続くフェンスはフェンスとして扱い、内容は検査しない', () => {
    const lines = [
        '- 項目',
        '- ```',
        '- [x](broken',
        '- ```',
        '次の段落 [y](broken2 も切れている。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [4]);
});

test('見出しの直後のインデント行(インデントコードブロック)は検査しない', () => {
    const lines = [
        '# 見出し',
        '    curl [x](y',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), []);
});

test('閉じの無いバックティック列の後ろにある未閉じリンクを検出する', () => {
    const lines = [
        '記法は ``[x](broken` のまま終わる。',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [0]);
});

test('行頭がコードスパンの行はフェンス開始として扱わない', () => {
    const lines = [
        '- ```` ```text ```` を使う。',
        '[x](broken',
    ];

    assert.deepEqual(findBrokenInlineLinks(lines), [1]);
});

test('入れ子リスト内のインデントされたフェンス内部は検査しない', async () => {
    const fixture = ['- a', '  - b', '    ```bash', '    code [x](y', '    ```'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), []);
});

test('リスト内フェンス直後のインデント行は本文として検査する', async () => {
    const fixture = ['- a', '  - b', '    ```text', '    sample', '    ``` ', '    [x](broken'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [6]);
});

test('リスト項目内の空行直後のインデント行は段落継続として検査する', async () => {
    const fixture = ['- a', '', '    [x](broken'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [3]);
});

test('リスト外の空行直後のインデント行はインデントコードとして検査しない', () => {
    const lines = ['段落', '', '    [x](broken'];

    assert.deepEqual(findBrokenInlineLinks(lines), []);
});
