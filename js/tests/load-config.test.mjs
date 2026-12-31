import assert from 'node:assert/strict';
import { mkdtempSync, mkdirSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join } from 'node:path';
import { describe, it } from 'node:test';
import {
  ConfigError,
  DEFAULT_CONFIG,
  findConfigPath,
  loadConfig,
  matchesAnyPattern,
  resolveConfig,
} from '../lib/load-config.mjs';

const withTempDir = (fn) => {
  const dir = mkdtempSync(join(tmpdir(), 'lint-rules-config-'));
  try {
    fn(dir);
  } finally {
    rmSync(dir, { recursive: true, force: true });
  }
};

describe('load-config', () => {
  it('設定ファイルが無ければ既定値を返す', () => {
    withTempDir((dir) => {
      const config = loadConfig(dir);
      assert.deepEqual(config, DEFAULT_CONFIG);
      assert.equal(config.markdown.fileSizeCheck.maxChars, 10000);
      assert.equal(config.markdown.fileSizeCheck.agentsMaxLines, 150);
      assert.equal(config.commitlint.noParens, false);
    });
  });

  it('部分指定は既定値へ深く合成される', () => {
    const config = resolveConfig({
      forbiddenWords: { extra: ['WordPress'] },
      markdown: { fileSizeCheck: { maxChars: 500 } },
    });
    assert.deepEqual(config.forbiddenWords.extra, ['WordPress']);
    assert.deepEqual(config.forbiddenWords.exclude, DEFAULT_CONFIG.forbiddenWords.exclude);
    assert.equal(config.markdown.fileSizeCheck.maxChars, 500);
    assert.equal(config.markdown.fileSizeCheck.agentsMaxLines, 150);
  });

  it('未知キーと不正な型は ConfigError になる', () => {
    assert.throws(() => resolveConfig({ unknown: true }), ConfigError);
    assert.throws(() => resolveConfig({ forbiddenWords: { unknown: true } }), ConfigError);
    assert.throws(() => resolveConfig({ forbiddenWords: { enabled: 'yes' } }), ConfigError);
    assert.throws(() => resolveConfig({ markdown: { fileSizeCheck: { maxChars: 0 } } }), ConfigError);
    assert.throws(() => resolveConfig({ cp932: { allowedCodePointRanges: [['1F600', 'x']] } }), ConfigError);
    assert.throws(() => resolveConfig(null), ConfigError);
    assert.throws(() => resolveConfig({ guards: { unknown: true } }), ConfigError);
    assert.throws(() => resolveConfig({ guards: { suppressions: { unknown: true } } }), ConfigError);
    assert.throws(() => resolveConfig({ guards: { fileNames: { patterns: 'x' } } }), ConfigError);
  });

  it('guards の既定値と部分指定の合成を扱う', () => {
    const defaults = resolveConfig({});
    assert.deepEqual(defaults.guards, DEFAULT_CONFIG.guards);
    assert.equal(defaults.guards.suppressions.enabled, false);
    assert.deepEqual(defaults.guards.suppressions.include, [
      '*.js',
      '*.jsx',
      '*.ts',
      '*.tsx',
      '*.mjs',
      '*.cjs',
    ]);
    const config = resolveConfig({
      guards: {
        suppressions: { enabled: true, patterns: ['eslint-disable'] },
        fileNames: { patterns: ['Regression\\.'] },
      },
    });
    assert.equal(config.guards.suppressions.enabled, true);
    assert.deepEqual(config.guards.suppressions.patterns, ['eslint-disable']);
    assert.deepEqual(config.guards.suppressions.exclude, []);
    assert.equal(config.guards.fileNames.enabled, false);
    assert.deepEqual(config.guards.fileNames.patterns, ['Regression\\.']);
  });

  it('cwd から上方を探索して設定ファイルを見つける', () => {
    withTempDir((dir) => {
      writeFileSync(join(dir, 'lint-rules.config.json'), JSON.stringify({ commitlint: { noParens: true } }));
      const nested = join(dir, 'a', 'b');
      mkdirSync(nested, { recursive: true });
      assert.equal(findConfigPath(nested), join(dir, 'lint-rules.config.json'));
      assert.equal(loadConfig(nested).commitlint.noParens, true);
    });
  });

  it('不正な JSON は ConfigError になる', () => {
    withTempDir((dir) => {
      writeFileSync(join(dir, 'lint-rules.config.json'), '{broken');
      assert.throws(() => loadConfig(dir), ConfigError);
    });
  });

  it('glob 一致は前方一致とファイル名一致と完全一致を扱う', () => {
    assert.equal(matchesAnyPattern('docs/guide.md', ['*.md']), true);
    assert.equal(matchesAnyPattern('vendor/pkg/doc.md', ['vendor/**']), true);
    assert.equal(matchesAnyPattern('src/vendor/doc.md', ['**/vendor/**']), true);
    assert.equal(matchesAnyPattern('xvendor/doc.md', ['vendor/**']), false);
    assert.equal(matchesAnyPattern('build/Console/README.md', ['build/Console/README.md']), true);
    assert.equal(matchesAnyPattern('docs/guide.md', ['*.php']), false);
    assert.equal(matchesAnyPattern('packages/app/generated/example.php', ['packages/*/generated/**']), true);
    assert.equal(matchesAnyPattern('packages/app/generated/deep/example.php', ['packages/*/generated/**']), true);
    assert.equal(matchesAnyPattern('packages/app/other/example.php', ['packages/*/generated/**']), false);
    assert.equal(matchesAnyPattern('example.php', ['**/*.php']), true);
    assert.equal(matchesAnyPattern('src/example.php', ['**/*.php']), true);
    assert.equal(matchesAnyPattern('src/deep/example.php', ['**/*.php']), true);
  });
});
