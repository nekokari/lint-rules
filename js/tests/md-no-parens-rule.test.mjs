import assert from 'node:assert/strict';
import test from 'node:test';
import rule from '../markdownlint/md-no-parens-rule.mjs';
import { violationsOf } from './md-test-helpers.mjs';

test('本文の半角カッコを検出する', async () => {
    const fixture = '補足をカッコで連ねた行(一文として成立しない)。';

    assert.deepEqual(await violationsOf(rule, fixture), [1]);
});

test('本文の全角カッコを検出する', async () => {
    const fixture = '補助を全角カッコで連ねた行（一文として成立しない）。';

    assert.deepEqual(await violationsOf(rule, fixture), [1]);
});

test('複数行の違反は行順に報告する', async () => {
    const fixture = ['1 行目にカッコ(半角)。', '2 行目にカッコはない。', '3 行目にカッコ（全角）。'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [1, 3]);
});

test('コードスパン内部のカッコは検査せず、同一行のスパン外は検査する', async () => {
    const fixture = 'パスは `app/Http/Controllers(例)` のようにコードスパンに書ける(本文のカッコは違反)。';

    assert.deepEqual(await violationsOf(rule, fixture), [1]);
});

test('フェンスコードブロック内部は検査せず、閉じ後の行は検査する', async () => {
    const fixture = [
        '```text',
        'フェンス内部のカッコ(検査しない)。',
        '```',
        'フェンス閉じ後の本文にカッコ(違反)がある。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [4]);
});

test('インデントコードブロック内部は検査せず、閉じ後の行は検査する', async () => {
    const fixture = [
        '手順の説明。',
        '',
        '    $ composer install (依存の導入)',
        '',
        'コードブロック後の本文にカッコ(違反)がある。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [5]);
});

test('blockquote 内はフェンス・インデントコードを含め検査しない', async () => {
    const fixture = [
        '> 引用の中の本文カッコ(検査しない)。',
        '>',
        '> ```text',
        '> フェンス内部のカッコ(検査しない)。',
        '> ```',
        '',
        '引用の外の本文にカッコ(違反)がある。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [7]);
});

test('autolink 記法の URL は text child になるため検査しない', async () => {
    const fixture = '<https://example.com/(foo)> を参照する。';

    assert.deepEqual(await violationsOf(rule, fixture), []);
});

test('別行の autolink の URL 内の ]( は生ソース検査で違反にしない', async () => {
    // autolink の URL は href 属性で percent 符号化されるため、生ソースの区間は
    // 子トークン text の生 URL で探す
    const fixture = ['[x](x.md)', '<https://example.com/](x)>'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [1]);
});

test('インラインリンク記法の ]( は違反として検出する', async () => {
    const fixture = '詳細は [セットアップガイド](setup.md)を参照する。';

    assert.deepEqual(await violationsOf(rule, fixture), [1]);
});

test('画像記法の ]( も違反として検出する', async () => {
    const fixture = '![セットアップの画面](images/setup.png)を載せる。';

    assert.deepEqual(await violationsOf(rule, fixture), [1]);
});

test('コードスパン内部の ]( は検査しない', async () => {
    const fixture = 'リンクの書き方は `a](b)` のようにコードスパンに書ける。';

    assert.deepEqual(await violationsOf(rule, fixture), []);
});

test('複数バッククォートのコードスパン内部の ]( は検査しない', async () => {
    const fixture = 'リンクの書き方は ``a](b)`` のようにコードスパンに書ける。';

    assert.deepEqual(await violationsOf(rule, fixture), []);
});

test('閉じの無いバッククォート列に挟まれたインラインリンクは検出する', async () => {
    // ``[x](y)``` は長さ 2 の閉じ列が無いため markdown-it はバッククォートを文字として、
    // [x](y) を本物のインラインリンクとして解釈する
    const fixture = '``[x](y)``` のように書く。';

    assert.deepEqual(await violationsOf(rule, fixture), [1]);
});

test('エスケープされたバッククォートはコードスパンの区切りにしない', async () => {
    // markdown-it はバックスラッシュでエスケープされたバッククォートを文字として解釈し、
    // \`[x](y)\` を本物のインラインリンクとして解釈する
    const fixture = '\\`[x](y)\\` のように書く。';

    assert.deepEqual(await violationsOf(rule, fixture), [1]);
});

test('コードスパンを挟んでスパン外にインラインリンクがある行は検出する', async () => {
    const fixture = '説明は ``code`` のあと、[セットアップ](setup.md) を読む。';

    assert.deepEqual(await violationsOf(rule, fixture), [1]);
});

test('エスケープされたバッククォートに続くコードスパンと HTML 属性の ]( は検査しない', async () => {
    // エスケープされたバッククォートは text child の content では 1 文字でも生ソースでは
    // 2 文字を占める。content.length で走査位置を進めるとコードスパンの区切り列を
    // 誤って開始と認識し、閉じ列を見つけられなくなって後続の html_inline を
    // 空白化できない。この段落は違反 0 件が正しい
    const fixture = '\\``code` の後 <span data-value="a](b)">表示</span>。';

    assert.deepEqual(await violationsOf(rule, fixture), []);
});

test('インライン HTML の属性値の ]( は検査しない', async () => {
    const fixture = '説明 <span data-value="a](b)">表示</span>。';

    assert.deepEqual(await violationsOf(rule, fixture), []);
});

test('html_inline と同じ内容のエスケープ済み本文は本文側のみ検出する', async () => {
    // エスケープされた 1 行目は html_inline にならず本文の ]( が違反。
    // 同じ内容の 2 行目以降の html_inline を位置ずれで空白化しない
    const fixture = [
        '\\<span data-value="a](b)">',
        '次に <span data-value="a](b)">表示</span>。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [1]);
});

test('両端に空白を持つコードスパンの手前の本文のみ検出する', async () => {
    // markdown-it はコードスパンの両端の空白を 1 文字ずつ除くため、
    // markup + content + markup では元の区間を復元できない。
    // エスケープ済み本文の ]( を検出し、同じ内容の html_inline を誤検出しない
    const fixture = [
        '` aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa `\\<span data-value="a](b)">',
        '次に <span data-value="a](b)">表示</span>。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [1]);
});

test('インライン HTML の手前にあるスパン外のインラインリンクは検出する', async () => {
    const fixture = '説明 <span>表示</span> と [セットアップ](setup.md) を読む。';

    assert.deepEqual(await violationsOf(rule, fixture), [1]);
});

test('複数行のインライン HTML に続く本文カッコは HTML 内の改行数で行を補正して検出する', async () => {
    // markdownlint は html_inline 内の改行を子トークンの行番号へ加算しないため、
    // ルール側で本文の実在行へ補正する
    const fixture = ['説明 <!--', '注記 --> 本文(補足)。'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2]);
});

test('折り返された段落のインラインリンクは、リンクの実在行を報告する', async () => {
    const fixture = ['説明の段落。', '詳細は [セットアップ](setup.md) を読む。'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2]);
});

test('折り返された段落の複数のインラインリンクは、それぞれの実在行を報告する', async () => {
    const fixture = ['[セットアップ](setup.md) を読む。', 'さらに [運用ガイド](operation.md) も読む。'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [1, 2]);
});

test('同一行の複数のインラインリンクは 1 行として報告する', async () => {
    const fixture = '[セットアップ](setup.md) と [運用ガイド](operation.md) を読む。';

    assert.deepEqual(await violationsOf(rule, fixture), [1]);
});

test('リンクの label は本文として検査する', async () => {
    const fixture = '詳細は [セットアップのガイド(補足)](setup.md)を参照する。';

    assert.deepEqual(await violationsOf(rule, fixture), [1]);
});

test('参照リンク定義行 [x]: url は token を生成しないため違反にならない', async () => {
    const fixture = ['参照は [setup][setup-md] を使う。', '', '[setup-md]: https://example.com/(foo)'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), []);
});

test('テーブルセルのカッコも本文として検査する', async () => {
    const fixture = ['| 列(違反) | 値 |', '|---|---|', '| a(違反) | b |'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [1, 3]);
});
