import assert from 'node:assert/strict';
import test from 'node:test';
import rule from '../markdownlint/md-no-soft-wrap-rule.mjs';
import { violationsOf } from './md-test-helpers.mjs';

test('散文行の直後の散文行を検出する', async () => {
    const fixture = ['これは 1 文目。', 'これは 2 文目(折り返し)。'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2]);
});

test('箇条書き項目の直後の散文行(継続行)を検出する', async () => {
    const fixture = ['- 項目 A。', '  項目 A の継続行。', '- 項目 B。'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2]);
});

test('インデント付きの番号付き項目の継続行も検出する', async () => {
    const fixture = ['1. 手順 A。', '   手順 A の継続行。'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2]);
});

test('1) 形式の箇条書き項目も認識する', async () => {
    const fixture = ['1) 手順 A。', '   手順 A の継続行。'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2]);
});

test('箇条書き項目の連続は検出しない', async () => {
    const fixture = [
        '- 項目 A。',
        '  - 入れ子の項目。',
        '- 項目 B。',
        '1. 番号付き項目。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), []);
});

test('空行を挟んだ箇条書き継続(loose continuation)を検出する', async () => {
    const fixture = [
        '- 項目 A。',
        '',
        '  空行を挟んだ継続行。',
        '',
        '- 項目 B。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [3]);
});

test('空行を挟んだ段落は別段落として検出しない', async () => {
    const fixture = ['段落 A。', '', '段落 B。'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), []);
});

test('空行・見出し・表・水平線・setext 下線の直後の散文行は検出しない', async () => {
    const fixture = [
        '# 見出し',
        '見出し直後の段落。',
        '',
        '空行直後の段落。',
        '| 列 | 値 |',
        '|---|---|',
        '表直後の段落。',
        '---',
        '水平線直後の段落。',
        '',
        'setext 見出しの本文は 1 行に収める。',
        '===',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), []);
});

test('thematic break(*** / * * * / ___)の前後の行は検出しない', async () => {
    const fixture = [
        '直前の段落。',
        '***',
        'アスタリスク 3 つの直後の段落。',
        '* * *',
        '空白挟みの直後の段落。',
        '___',
        'アンダースコアの直後の段落。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), []);
});

test('厳密形の見出し(#foo・#######)は段落なので後続行を検出する', async () => {
    const fixture = [
        '#foo は見出しとして書かれない。',
        '####### 7 個のシャープも見出しにならない。',
        'どちらも段落の継続行として扱われる。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2, 3]);
});

test('複数行に跨る setext 見出しの本文も折り返しとして検出する', async () => {
    const fixture = ['setext 見出しの', '継続行は折り返し。', '==='].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2]);
});

test('blockquote の連続と直後の散文は検出しない', async () => {
    const fixture = [
        '> 引用 1 行目。',
        '> 引用 2 行目。',
        '引用直後の段落。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), []);
});

test('HTML コメント行の直後の散文は検出しない', async () => {
    const fixture = ['<!-- コメント -->', 'コメント直後の散文。'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), []);
});

test('リンク参照定義行の直後の散文は検出しない', async () => {
    const fixture = [
        '[label]: https://example.com',
        '参照定義直後の散文。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), []);
});

test('フェンス内の行は検査せず、閉じ後の行は検査する', async () => {
    const fixture = [
        '```text',
        'フェンス内の',
        '折り返し。',
        '```',
        '閉じ直後の段落。',
        '直後にもう 1 行。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [6]);
});

test('空行直後のインデント行(インデントコードブロック)は検査せず、閉じ後は検査する', async () => {
    const fixture = [
        '手順の説明。',
        '',
        '    $ composer install',
        '    $ composer test',
        'インデント直後の段落。',
        '直後にもう 1 行。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [6]);
});

test('箇条書き項目の直後のインデント行(項目の継続行)を検出する', async () => {
    const fixture = ['- 項目 A。', '    継続行として描画される。'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2]);
});

test('散文直後(空行なし)のインデント行(段落の lazy 継続)を検出する', async () => {
    const fixture = [
        '段落の 1 行目。',
        '    折り返しの 2 行目として描画される。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2]);
});

test('段落直後の 4+ スペースの ``` 行は段落の継続で、以降の行を検出する', async () => {
    const fixture = [
        '段落の 1 行目。',
        '    ```text',
        '    継続の中の行。',
        '    以降の行。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2, 3, 4]);
});

test('段落直後で閉じた ``` はコードスパンとして本文外扱いし、前後の break を検出する', async () => {
    const fixture = [
        '段落の 1 行目。',
        '    ```text',
        '    スパン内部の行。',
        '    ```',
        '    閉じ後の継続行。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2, 5]);
});

test('段落直後の ~~~~ 行はコードスパンの区切りにならず本文として検査する', async () => {
    // markdown-it のインラインコードスパンの区切りはバックティックのみで、
    // チルダの連続は本文テキストとして解釈される
    const fixture = [
        '段落 A。',
        '    ~~~~',
        '未終了のフェンス内',
        '    ````',
        'これも本文の継続',
        '    ~~~~',
        '閉じ後の継続行。',
        '直後にもう 1 行。',
    ].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2, 3, 4, 5, 6, 7, 8]);
});

test('コードスパンを跨ぐ改行は折り返しとして検出する', async () => {
    const fixture = ['説明の文は', '`code` を含む。'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2]);
});

test('コードスパン内部の改行は softbreak を出さないため検出しない', async () => {
    const fixture = '`foo\nbar` を 1 つのスパンに書く。';

    assert.deepEqual(await violationsOf(rule, fixture), []);
});

test('行頭がコードスパンの行はフェンス開始として扱わない', async () => {
    const fixture = ['- ```` ```text ```` を使う。', '[x](broken'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2]);
});

test('行末 2 スペースの hardbreak も折り返しとして検出する', async () => {
    const fixture = ['1 行目。  ', '2 行目。'].join('\n');

    assert.deepEqual(await violationsOf(rule, fixture), [2]);
});
