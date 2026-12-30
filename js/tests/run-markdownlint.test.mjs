import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, readFileSync, rmSync, symlinkSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { describe, it } from 'node:test';

const repoRoot = resolve(import.meta.dirname, '../..');
const runner = join(repoRoot, 'js/cli/run-markdownlint.mjs');

const ruleFiles = [
  'md-table-integrity-rule.mjs',
  'md-no-soft-wrap-rule.mjs',
  'md-bullet-list-limit-rule.mjs',
  'md-broken-inline-link-rule.mjs',
  'md-no-parens-rule.mjs',
];

function withTempCaller(fn, { withDotCache = true } = {}) {
  const dir = mkdtempSync(join(tmpdir(), 'lint-rules-caller-'));
  try {
    if (withDotCache) {
      mkdirSync(join(dir, '.cache'), { recursive: true });
      symlinkSync(repoRoot, join(dir, '.cache', 'lint-rules'), 'dir');
    }
    fn(dir);
  } finally {
    rmSync(dir, { recursive: true, force: true });
  }
}

const runRunner = (cwd, args = []) => spawnSync(process.execPath, [runner, ...args], { cwd, encoding: 'utf8' });

describe('run-markdownlint', () => {
  it('呼び出し側設定の .cache/lint-rules の customRules を解決する', () => {
    withTempCaller((dir) => {
      writeFileSync(
        join(dir, '.markdownlint-cli2.jsonc'),
        JSON.stringify({
          config: {
            default: false,
            'no-parens': true,
            'no-soft-wrap': true,
            'bullet-list-limit': true,
            'broken-inline-link': true,
            'table-integrity': true,
          },
          customRules: ruleFiles.map((file) => `./.cache/lint-rules/js/markdownlint/${file}`),
          globs: ['**/*.md'],
          ignores: ['.cache/**'],
        }),
      );
      writeFileSync(join(dir, 'good.md'), '# 見出し\n\n本文はカッコなしで書く。\n');
      const ok = runRunner(dir, ['good.md']);
      assert.equal(ok.status, 0, ok.stdout + ok.stderr);

      writeFileSync(join(dir, 'bad.md'), '# 見出し\n\n本文にカッコ(違反)を含む。\n');
      const ng = runRunner(dir, ['bad.md']);
      assert.equal(ng.status, 1);
      assert.match(ng.stdout + ng.stderr, /no-parens/);
    });
  });

  it('設定が無い呼び出し側では共通設定を自動生成する', () => {
    withTempCaller((dir) => {
      writeFileSync(join(dir, 'good.md'), '# 見出し\n\n本文はカッコなしで書く。\n');
      const ok = runRunner(dir, ['good.md']);
      assert.equal(ok.status, 0, ok.stdout + ok.stderr);

      writeFileSync(join(dir, 'bad.md'), '# 見出し\n\n本文にカッコ(違反)を含む。\n');
      const ng = runRunner(dir, ['bad.md']);
      assert.equal(ng.status, 1);
      assert.match(ng.stdout + ng.stderr, /no-parens/);
      const generated = JSON.parse(readFileSync(join(repoRoot, '.markdownlint-generated.jsonc'), 'utf8'));
      assert.equal(generated.config.default, false);
      assert.deepEqual(
        Object.keys(generated.config).sort(),
        ['broken-inline-link', 'bullet-list-limit', 'default', 'no-parens', 'no-soft-wrap', 'table-integrity'],
      );
    });
  });

  it('このリポジトリ自身の dogfooding 設定で検査できる', () => {
    const result = runRunner(repoRoot, ['README.md']);
    assert.equal(result.status, 0, result.stdout + result.stderr);
  });
});
