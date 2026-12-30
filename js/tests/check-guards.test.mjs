import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { describe, it } from 'node:test';

const repoRoot = resolve(import.meta.dirname, '../..');
const guardsCli = join(repoRoot, 'js/cli/check-guards.mjs');

function withTempGitRepo(configJson, fn) {
  const dir = mkdtempSync(join(tmpdir(), 'lint-rules-guards-test-'));
  try {
    spawnSync('git', ['init', '--quiet', '--initial-branch=main'], { cwd: dir });
    writeFileSync(join(dir, 'lint-rules.config.json'), JSON.stringify(configJson));
    fn(dir);
  } finally {
    rmSync(dir, { recursive: true, force: true });
  }
}

const runCli = (cwd, args = []) =>
  spawnSync(process.execPath, [guardsCli, ...args], { cwd, encoding: 'utf8' });

const addFile = (cwd, name, content) => {
  writeFileSync(join(cwd, name), content);
  spawnSync('git', ['add', name], { cwd });
};

const suppressionConfig = {
  guards: {
    suppressions: {
      enabled: true,
      patterns: ['biome-ignore|eslint-disable|react-doctor-disable'],
    },
  },
};

describe('check-guards CLI', () => {
  it('suppression パターンを検出し guards.suppressions のラベルを出す', () => {
    withTempGitRepo(suppressionConfig, (cwd) => {
      addFile(
        cwd,
        'feature.ts',
        "// eslint-disable-next-line 理由を書く。\nconst value = 1;\n",
      );
      addFile(cwd, 'plain.ts', 'const plain = 1;\n');
      const result = runCli(cwd);
      assert.equal(result.status, 1, result.stderr);
      assert.match(result.stderr, /feature\.ts:1:/);
      assert.match(result.stderr, /guards\.suppressions/);
    });
  });

  it('exclude パターンのファイルは検査対象外にする', () => {
    withTempGitRepo(
      {
        guards: {
          suppressions: {
            enabled: true,
            patterns: ['eslint-disable'],
            exclude: ['src/generated/**'],
          },
        },
      },
      (cwd) => {
        mkdirSync(join(cwd, 'src/generated'), { recursive: true });
        addFile(
          cwd,
          'src/generated/api.ts',
          "// eslint-disable-next-line 生成物である。\nconst value = 1;\n",
        );
        const result = runCli(cwd);
        assert.equal(result.status, 0, result.stderr);
      },
    );
  });

  it('--staged は作業ツリーの修正後もステージ済みの内容を検出する', () => {
    withTempGitRepo(suppressionConfig, (cwd) => {
      addFile(
        cwd,
        'feature.ts',
        "// eslint-disable-next-line 理由を書く。\nconst value = 1;\n",
      );
      writeFileSync(join(cwd, 'feature.ts'), 'const value = 1;\n');
      const result = runCli(cwd, ['--staged']);
      assert.equal(result.status, 1, result.stderr);
      assert.match(result.stderr, /feature\.ts:1:/);
    });
  });

  it('fileNames パターンに一致するファイル名を検出する', () => {
    withTempGitRepo(
      {
        guards: {
          fileNames: {
            enabled: true,
            patterns: ['Regression\\.(test|spec)\\.'],
          },
        },
      },
      (cwd) => {
        addFile(
          cwd,
          'featureRegression.spec.ts',
          "import { it } from 'node:test';\n",
        );
        addFile(cwd, 'feature.spec.ts', "import { it } from 'node:test';\n");
        const result = runCli(cwd);
        assert.equal(result.status, 1, result.stderr);
        assert.match(result.stderr, /featureRegression\.spec\.ts/);
        assert.match(result.stderr, /guards\.fileNames/);
        assert.doesNotMatch(result.stderr, /feature\.spec\.ts:/);
      },
    );
  });

  it('fileNames パターンはファイル名に適用し先頭アンカーでも検出する', () => {
    withTempGitRepo(
      {
        guards: {
          fileNames: {
            enabled: true,
            patterns: ['^Regression\\.'],
          },
        },
      },
      (cwd) => {
        mkdirSync(join(cwd, 'src/nested'), { recursive: true });
        addFile(
          cwd,
          'src/nested/Regression.spec.ts',
          "import { it } from 'node:test';\n",
        );
        mkdirSync(join(cwd, 'Regression.spec.ts'), { recursive: true });
        addFile(
          cwd,
          'Regression.spec.ts/inner.ts',
          'const value = 1;\n',
        );
        const result = runCli(cwd);
        assert.equal(result.status, 1, result.stderr);
        assert.match(result.stderr, /src\/nested\/Regression\.spec\.ts/);
        assert.doesNotMatch(result.stderr, /inner\.ts/);
      },
    );
  });

  it('両セクションが無効なら何も検査せず exit 0 になる', () => {
    withTempGitRepo({}, (cwd) => {
      addFile(
        cwd,
        'featureRegression.spec.ts',
        "// eslint-disable-next-line 理由を書く。\nconst value = 1;\n",
      );
      const result = runCli(cwd);
      assert.equal(result.status, 0, result.stderr);
    });
  });

  it('違反が無ければ exit 0 になる', () => {
    withTempGitRepo(
      {
        guards: {
          suppressions: suppressionConfig.guards.suppressions,
          fileNames: {
            enabled: true,
            patterns: ['Regression\\.(test|spec)\\.'],
          },
        },
      },
      (cwd) => {
        addFile(cwd, 'feature.ts', 'const value = 1;\n');
        const result = runCli(cwd);
        assert.equal(result.status, 0, result.stderr);
      },
    );
  });

  it('enabled が true で patterns が空なら exit 2 になる', () => {
    withTempGitRepo(
      { guards: { suppressions: { enabled: true, patterns: [] } } },
      (cwd) => {
        addFile(cwd, 'feature.ts', 'const value = 1;\n');
        const result = runCli(cwd);
        assert.equal(result.status, 2, result.stderr);
        assert.match(result.stderr, /guards\.suppressions/);
      },
    );
    withTempGitRepo(
      { guards: { fileNames: { enabled: true } } },
      (cwd) => {
        addFile(cwd, 'feature.ts', 'const value = 1;\n');
        const result = runCli(cwd);
        assert.equal(result.status, 2, result.stderr);
        assert.match(result.stderr, /guards\.fileNames/);
      },
    );
  });

  it('guards の未知キーと不正な型は exit 2 になる', () => {
    withTempGitRepo({ guards: { unknown: true } }, (cwd) => {
      const result = runCli(cwd);
      assert.equal(result.status, 2, result.stderr);
    });
    withTempGitRepo(
      { guards: { suppressions: { unknown: true } } },
      (cwd) => {
        const result = runCli(cwd);
        assert.equal(result.status, 2, result.stderr);
      },
    );
    withTempGitRepo(
      { guards: { suppressions: { enabled: 'yes' } } },
      (cwd) => {
        const result = runCli(cwd);
        assert.equal(result.status, 2, result.stderr);
      },
    );
  });

  it('不正な正規表現パターンは exit 2 になる', () => {
    withTempGitRepo(
      {
        guards: {
          suppressions: { enabled: true, patterns: ['['] },
        },
      },
      (cwd) => {
        addFile(cwd, 'feature.ts', 'const value = 1;\n');
        const result = runCli(cwd);
        assert.equal(result.status, 2, result.stderr);
      },
    );
  });

  it('未知の引数は exit 2 になる', () => {
    withTempGitRepo({}, (cwd) => {
      const result = runCli(cwd, ['--unknown']);
      assert.equal(result.status, 2);
    });
  });
});
