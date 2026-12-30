import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import MarkdownIt from 'markdown-it';
import { lint } from 'markdownlint-cli2/markdownlint/promise';
import brokenInlineLinkRule from '../markdownlint/md-broken-inline-link-rule.mjs';
import bulletListLimitRule from '../markdownlint/md-bullet-list-limit-rule.mjs';
import noParensRule from '../markdownlint/md-no-parens-rule.mjs';
import noSoftWrapRule from '../markdownlint/md-no-soft-wrap-rule.mjs';
import tableIntegrityRule from '../markdownlint/md-table-integrity-rule.mjs';

const markdownItFactory = () => new MarkdownIt({ html: true });

describe('markdownlint rule aliases', () => {
  it('短い名前と md- 接頭辞の両エイリアスを持つ', () => {
    assert.deepEqual(noParensRule.names, ['no-parens', 'md-no-parens']);
    assert.deepEqual(noSoftWrapRule.names, ['no-soft-wrap', 'md-no-soft-wrap']);
    assert.deepEqual(bulletListLimitRule.names, ['bullet-list-limit', 'md-bullet-list-limit']);
    assert.deepEqual(brokenInlineLinkRule.names, ['broken-inline-link', 'md-broken-inline-link']);
    assert.ok(tableIntegrityRule.names.includes('table-integrity'));
    assert.ok(tableIntegrityRule.names.includes('md-table-integrity'));
  });

  it('md- 接頭辞の名前でも設定できる', async () => {
    const results = await lint({
      config: { default: false, 'md-no-parens': true },
      customRules: [noParensRule],
      markdownItFactory,
      strings: { 'fixture.md': '本文のカッコ(違反)である。\n' },
    });
    assert.equal(results['fixture.md'].length, 1);
    assert.equal(results['fixture.md'][0].lineNumber, 1);
  });

  it('bullet-list-limit の include_paths で対象ファイルを絞れる', async () => {
    const fixture = ['# 見出し', ...Array.from({ length: 8 }, (_, i) => `- 項目 ${i + 1}`)].join('\n');
    const lintWith = (name, config) =>
      lint({
        config: { default: false, 'bullet-list-limit': config },
        customRules: [bulletListLimitRule],
        markdownItFactory,
        strings: { [name]: fixture },
      });
    const docsOnly = { max_items: 7, max_depth: 2, include_paths: ['docs/**'] };
    assert.equal((await lintWith('docs/guide.md', docsOnly))['docs/guide.md'].length, 1);
    assert.equal((await lintWith('notes/guide.md', docsOnly))['notes/guide.md'].length, 0);
    assert.equal((await lintWith('notes/guide.md', true))['notes/guide.md'].length, 1);
  });
});
