import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { Linter } from 'eslint';
import plugin from '../eslint/index.mjs';

const linter = new Linter();

const verify = (code, ruleOptions) =>
  linter.verify(code, [
    {
      plugins: { '@nekokari/lint-rules': plugin },
      rules: {
        '@nekokari/lint-rules/comment-no-parens':
          ruleOptions === undefined ? 'error' : ['error', ruleOptions],
      },
    },
  ]);

const count = (code, ruleOptions) => verify(code, ruleOptions).length;

describe('comment-no-parens rule', () => {
  it('既定では行コメントの半角と全角カッコを検出する', () => {
    assert.equal(count('// 補足 (半角) を含む。\n'), 1);
    assert.equal(count('// 補足（全角）を含む。\n'), 1);
    assert.equal(count('/* ブロック (補足) を含む。 */\n'), 1);
  });

  it('カッコを含まないコメントは通過する', () => {
    assert.equal(count('// 補足は本文に統合する。\n'), 0);
    assert.equal(count('/**\n * JSDoc の説明である。\n */\n'), 0);
  });

  it('allowCodeSpans でコードスパン内のカッコを許可する', () => {
    const code = '// `make(Class::class)` で解決する。\n';
    assert.equal(count(code), 1);
    assert.equal(count(code, { allowCodeSpans: true }), 0);
  });

  it('allowUrls で URL 内のカッコを許可する', () => {
    const code = '// https://example.com/a(b) を参照する。\n';
    assert.equal(count(code), 1);
    assert.equal(count(code, { allowUrls: true }), 0);
  });

  it('allowDirectives の既定ではディレクティブ行と型記法を許可する', () => {
    assert.equal(count('// @ts-ignore 理由 (補足)\n'), 0);
    assert.equal(count('// @ts-ignore 理由 (補足)\n', { allowDirectives: false }), 1);
    assert.equal(count('/** @param {Closure(int): void} $callback の説明である。 */\n'), 0);
    assert.equal(count('/** @param {Closure(int): void} $callback の説明である。 */\n', { allowDirectives: false }), 1);
  });

  it('型記法を許可しても説明文のカッコは検出する', () => {
    assert.equal(count('/** @param {string} $value 説明（補足）である。 */\n'), 1);
  });

  it('プラグインは meta とルールを公開する', () => {
    assert.equal(plugin.meta.name, '@nekokari/lint-rules');
    assert.equal(plugin.meta.version, '1.0.0');
    assert.ok(plugin.rules['comment-no-parens']);
  });

  it('複数行コメントの2行目以降はその行内の位置で報告する', () => {
    const messages = verify('const value = 1; /*\n * （補足）である。\n */\n');
    assert.equal(messages.length, 1);
    assert.equal(messages[0].line, 2);
    assert.equal(messages[0].column, 4);

    const firstLine = verify('/* 補足 (x) である。 */\n');
    assert.equal(firstLine[0].line, 1);
    assert.equal(firstLine[0].column, 7);
  });

  it('allowCodeSpans で複数行コードスパンの行数を保つ', () => {
    const code = ['/*', ' * `call(', ' * )`', ' * 説明（補足）である', ' */'].join('\n') + '\n';
    const messages = verify(code, { allowCodeSpans: true });
    assert.equal(messages.length, 1);
    assert.equal(messages[0].line, 4);
  });

  it('型注釈の波括弧だけをマスクし説明文の波括弧はマスクしない', () => {
    assert.equal(count('/** @param {string} $value 説明 {補足（禁止）}である。 */\n'), 1);
    assert.equal(count('/** @param {Closure(int): void} $callback の説明である。 */\n'), 0);
  });

});
