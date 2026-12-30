import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import {
  chmodSync,
  existsSync,
  mkdirSync,
  mkdtempSync,
  rmSync,
  statSync,
  symlinkSync,
  writeFileSync,
} from 'node:fs';
import { tmpdir } from 'node:os';
import { delimiter, dirname, isAbsolute, join, resolve } from 'node:path';
import test from 'node:test';
import { fileURLToPath } from 'node:url';

const pkgRoot = join(dirname(fileURLToPath(import.meta.url)), '..', '..');

const GIT_ENV_VARS = [
  'GIT_DIR',
  'GIT_WORK_TREE',
  'GIT_INDEX_FILE',
  'GIT_OBJECT_DIRECTORY',
  'GIT_COMMON_DIR',
  'GIT_PREFIX',
  'GIT_CONFIG_PARAMETERS',
];

const buildChildEnv = (overrides = {}) => {
  const env = { ...process.env };
  for (const name of GIT_ENV_VARS) {
    delete env[name];
  }
  return { ...env, ...overrides };
};

const runGit = (cwd, args) =>
  spawnSync('git', args, {
    cwd,
    encoding: 'utf8',
    env: buildChildEnv({
      GIT_AUTHOR_NAME: 'Test User',
      GIT_AUTHOR_EMAIL: 'test@example.com',
      GIT_COMMITTER_NAME: 'Test User',
      GIT_COMMITTER_EMAIL: 'test@example.com',
    }),
  });

const shellQuote = (value) => `'${value.replaceAll("'", "'\\''")}'`;

const writeBinWrapper = (dest, target) => {
  writeFileSync(dest, `#!/bin/sh\nexec ${shellQuote(target)} "$@"\n`, 'utf8');
  chmodSync(dest, 0o755);
};

const findOnPath = (name) => {
  for (const dir of (process.env.PATH ?? '').split(delimiter)) {
    if (dir === '') {
      continue;
    }
    const candidate = resolve(dir, name);
    if (existsSync(candidate) && (statSync(candidate).mode & 0o111) !== 0) {
      return candidate;
    }
  }
  return null;
};

const HOOK_REQUIRED_COMMANDS = ['node', 'git', 'sh', 'xargs', 'mktemp', 'rm', 'mkdir', 'cat', 'dirname'];

const runHookWithMinimalPath = (dir, hookPath, args = []) => {
  const minPath = mkdtempSync(join(tmpdir(), 'lint-rules-hooks-minpath-'));
  try {
    for (const name of HOOK_REQUIRED_COMMANDS) {
      const resolved = findOnPath(name);
      assert.notEqual(resolved, null, `${name} が PATH に見つかりません`);
      symlinkSync(resolved, join(minPath, name));
    }
    return spawnSync(join(minPath, 'sh'), [hookPath, ...args], {
      cwd: dir,
      encoding: 'utf8',
      env: buildChildEnv({ PATH: minPath }),
    });
  } finally {
    rmSync(minPath, { recursive: true, force: true });
  }
};

const setupSimulatedRepo = ({ withMarkdownlint = true, withCommitlint = true } = {}) => {
  const dir = mkdtempSync(join(tmpdir(), 'lint-rules-hooks-test-'));
  assert.equal(runGit(dir, ['init', '-q']).status, 0);
  assert.equal(runGit(dir, ['config', 'core.hooksPath', '.githooks']).status, 0);

  mkdirSync(join(dir, 'vendor', 'nekokari'), { recursive: true });
  symlinkSync(pkgRoot, join(dir, 'vendor', 'nekokari', 'lint-rules'));

  mkdirSync(join(dir, 'node_modules', '@nekokari'), { recursive: true });
  symlinkSync(pkgRoot, join(dir, 'node_modules', '@nekokari', 'lint-rules'));

  const binDir = join(dir, 'node_modules', '.bin');
  mkdirSync(binDir, { recursive: true });
  if (withMarkdownlint) {
    writeBinWrapper(
      join(binDir, 'markdownlint-cli2'),
      join(pkgRoot, 'node_modules', '.bin', 'markdownlint-cli2'),
    );
  }
  if (withCommitlint) {
    writeBinWrapper(join(binDir, 'commitlint'), join(pkgRoot, 'node_modules', '.bin', 'commitlint'));
  }

  mkdirSync(join(dir, '.githooks'), { recursive: true });
  const preCommitWrapper = join(dir, '.githooks', 'pre-commit');
  writeFileSync(
    preCommitWrapper,
    '#!/bin/sh\nset -e\nsh vendor/nekokari/lint-rules/hooks/pre-commit.sh\n',
    'utf8',
  );
  chmodSync(preCommitWrapper, 0o755);

  const commitMsgWrapper = join(dir, '.githooks', 'commit-msg');
  writeFileSync(
    commitMsgWrapper,
    '#!/bin/sh\nset -e\nsh vendor/nekokari/lint-rules/hooks/commit-msg.sh "$@"\n',
    'utf8',
  );
  chmodSync(commitMsgWrapper, 0o755);

  writeFileSync(
    join(dir, 'lint-rules.config.json'),
    JSON.stringify({
      forbiddenWords: {
        extra: ['SecretCodeName'],
      },
    }),
    'utf8',
  );

  writeFileSync(
    join(dir, '.markdownlint-cli2.jsonc'),
    JSON.stringify({
      config: {
        default: false,
        'no-parens': true,
      },
      customRules: [
        './node_modules/@nekokari/lint-rules/js/markdownlint/md-no-parens-rule.mjs',
      ],
    }),
    'utf8',
  );

  return dir;
};

test('shared git hooks (pre-commit.sh and commit-msg.sh)', async (t) => {
  await t.test('正常なファイルと正常なコミット文で実 git commit が成功する', () => {
    const dir = setupSimulatedRepo();
    try {
      writeFileSync(join(dir, 'README.md'), '# サンプル\n\n正常な説明文である。\n', 'utf8');
      assert.equal(runGit(dir, ['add', '-A']).status, 0);
      const commit = runGit(dir, ['commit', '-m', '初期ファイルを追加']);
      assert.equal(commit.status, 0, commit.stderr);
    } finally {
      rmSync(dir, { recursive: true, force: true });
    }
  });

  await t.test('禁止語を含む staged ファイルは exit 1 で拒否され共通エラー文言が出る', () => {
    const dir = setupSimulatedRepo();
    try {
      writeFileSync(join(dir, 'note.md'), '# メモ\n\nあとで TODO を片付ける。\n', 'utf8');
      assert.equal(runGit(dir, ['add', 'note.md']).status, 0);
      const commit = runGit(dir, ['commit', '-m', 'メモを追加']);
      assert.equal(commit.status, 1);
      assert.match(commit.stderr, /\[lint-rules\] pre-commit 検査失敗: 禁止語検査/);
      assert.match(commit.stderr, /対処方針:/);
    } finally {
      rmSync(dir, { recursive: true, force: true });
    }
  });

  await t.test('Markdown 規約違反や CP932 外文字の staged ファイルも exit 1 で拒否される', () => {
    const dir = setupSimulatedRepo();
    try {
      writeFileSync(join(dir, 'bad.md'), '# 見出し\n\n本文のカッコ(違反)である。\n', 'utf8');
      assert.equal(runGit(dir, ['add', 'bad.md']).status, 0);
      const mdCommit = runGit(dir, ['commit', '-m', '文書を追加']);
      assert.equal(mdCommit.status, 1);
      assert.match(mdCommit.stderr, /\[lint-rules\] pre-commit 検査失敗: Markdown 規約検査/);

      writeFileSync(join(dir, 'bad.md'), '# 見出し\n\n简体字を含む行。\n', 'utf8');
      assert.equal(runGit(dir, ['add', 'bad.md']).status, 0);
      const cpCommit = runGit(dir, ['commit', '-m', '文書を追加']);
      assert.equal(cpCommit.status, 1);
      assert.match(cpCommit.stderr, /\[lint-rules\] pre-commit 検査失敗: CP932 文字種検査/);
    } finally {
      rmSync(dir, { recursive: true, force: true });
    }
  });

  await t.test('ファイル名にグロブ記号を含む Markdown の違反も検出される', () => {
    const dir = setupSimulatedRepo();
    try {
      mkdirSync(join(dir, 'docs'), { recursive: true });
      writeFileSync(join(dir, 'docs', 'a1.md'), '# 見出し\n\n正常な説明文である。\n', 'utf8');
      writeFileSync(join(dir, 'docs', 'a[1].md'), '# 見出し\n\n本文のカッコ(違反)である。\n', 'utf8');
      assert.equal(runGit(dir, ['add', 'docs']).status, 0);
      const commit = runGit(dir, ['commit', '-m', '文書を追加']);
      assert.equal(commit.status, 1);
      assert.match(commit.stderr, /\[lint-rules\] pre-commit 検査失敗: Markdown 規約検査/);
    } finally {
      rmSync(dir, { recursive: true, force: true });
    }
  });

  await t.test('ファイルが正常でも禁止語入りコミット文は commitlint.config.mjs 無しでも exit 1 で拒否される', () => {
    const dir = setupSimulatedRepo();
    try {
      writeFileSync(join(dir, 'README.md'), '# サンプル\n\n正常な説明文である。\n', 'utf8');
      assert.equal(runGit(dir, ['add', '-A']).status, 0);

      const baseForbidden = runGit(dir, ['commit', '-m', 'TODO を残したまま追加']);
      assert.equal(baseForbidden.status, 1);
      assert.match(baseForbidden.stderr, /\[lint-rules\] commit-msg 検査失敗: コミットメッセージ規約違反/);

      const extraForbidden = runGit(dir, ['commit', '-m', 'SecretCodeName の設定を追加']);
      assert.equal(extraForbidden.status, 1);
      assert.match(extraForbidden.stderr, /SecretCodeName/);
    } finally {
      rmSync(dir, { recursive: true, force: true });
    }
  });

  await t.test('markdownlint-cli2 未導入の模擬リポジトリでは未導入メッセージを出して exit 1 になる', () => {
    const dir = setupSimulatedRepo({ withMarkdownlint: false });
    try {
      writeFileSync(join(dir, 'README.md'), '# サンプル\n\n正常な説明文である。\n', 'utf8');
      assert.equal(runGit(dir, ['add', 'README.md']).status, 0);
      const hook = runHookWithMinimalPath(
        dir,
        join(dir, 'vendor', 'nekokari', 'lint-rules', 'hooks', 'pre-commit.sh'),
      );
      assert.equal(hook.status, 1, hook.stderr);
      assert.match(hook.stderr, /\[lint-rules\] pre-commit 検査失敗: markdownlint-cli2 実行環境/);
      assert.match(
        hook.stderr,
        /利用元リポジトリの devDependencies に markdownlint-cli2 を追加し、npm ci 等でインストールしてから再コミットしてください。/,
      );
    } finally {
      rmSync(dir, { recursive: true, force: true });
    }
  });

  await t.test('commitlint 未導入の模擬リポジトリでは未導入メッセージを出して exit 1 になる', () => {
    const dir = setupSimulatedRepo({ withCommitlint: false });
    try {
      const msgFile = join(dir, 'commit-message.txt');
      writeFileSync(msgFile, '正常なコミット文\n', 'utf8');
      const hook = runHookWithMinimalPath(
        dir,
        join(dir, 'vendor', 'nekokari', 'lint-rules', 'hooks', 'commit-msg.sh'),
        [msgFile],
      );
      assert.equal(hook.status, 1, hook.stderr);
      assert.match(hook.stderr, /\[lint-rules\] commit-msg 検査失敗: @commitlint\/cli 実行環境/);
      assert.match(
        hook.stderr,
        /対処方針: 利用元リポジトリの devDependencies に @commitlint\/cli を追加し、npm ci 等でインストールしてから再コミットしてください。/,
      );
    } finally {
      rmSync(dir, { recursive: true, force: true });
    }
  });

  await t.test('PATH に相対要素を含む場合でも findOnPath が絶対パスを返す', () => {
    const originalCwd = process.cwd();
    const originalPath = process.env.PATH;
    const dir = mkdtempSync(join(tmpdir(), 'lint-rules-hooks-relpath-'));
    try {
      const nodePath = findOnPath('node');
      assert.notEqual(nodePath, null);
      mkdirSync(join(dir, 'tools'));
      symlinkSync(nodePath, join(dir, 'tools', 'node'));
      process.chdir(dir);
      process.env.PATH = ['tools', originalPath ?? ''].join(delimiter);
      const found = findOnPath('node');
      assert.equal(found, join(dir, 'tools', 'node'));
      assert.equal(isAbsolute(found), true);
    } finally {
      process.chdir(originalCwd);
      if (originalPath === undefined) {
        delete process.env.PATH;
      } else {
        process.env.PATH = originalPath;
      }
      rmSync(dir, { recursive: true, force: true });
    }
  });

  await t.test('ラッパーの実行対象パスにドル記号と空白を含んでも実行できる', () => {
    const dir = mkdtempSync(join(tmpdir(), 'lint-rules-hooks-quote-'));
    try {
      const targetDir = join(dir, '$foo dir');
      mkdirSync(targetDir, { recursive: true });
      const target = join(targetDir, 'hello.sh');
      writeFileSync(target, '#!/bin/sh\nprintf "ran:%s\\n" "$@"\n', 'utf8');
      chmodSync(target, 0o755);
      const wrapper = join(dir, 'wrapper.sh');
      writeBinWrapper(wrapper, target);
      const result = spawnSync(wrapper, ['a b'], { encoding: 'utf8', env: buildChildEnv() });
      assert.equal(result.status, 0, result.stderr);
      assert.equal(result.stdout, 'ran:a b\n');
    } finally {
      rmSync(dir, { recursive: true, force: true });
    }
  });

  await t.test('PHPStan 部分解析が一時 NEON に phpstan.neon と phpstan-partial-run.neon を合成して実行し違反時に exit 1 になる', () => {
    const dir = setupSimulatedRepo();
    try {
      writeFileSync(join(dir, 'phpstan.neon'), 'parameters:\n    level: max\n', 'utf8');
      mkdirSync(join(dir, 'vendor', 'bin'), { recursive: true });
      const fakePhpstan = join(dir, 'vendor', 'bin', 'phpstan');
      writeFileSync(
        fakePhpstan,
        `#!/usr/bin/env node
const fs = require("node:fs");
const args = process.argv.slice(2);
const cfgIdx = args.indexOf("--configuration");
if (cfgIdx === -1) process.exit(2);
const neonContent = fs.readFileSync(args[cfgIdx + 1], "utf8");
if (!neonContent.includes("phpstan.neon") || !neonContent.includes("php/extensions/phpstan-partial-run.neon")) {
  console.error("Missing expected includes in temporary NEON:\\n" + neonContent);
  process.exit(3);
}
if (!args.includes("--no-progress") || !args.includes("--no-interaction") || !args.includes("app/Sample.php")) {
  console.error("Unexpected CLI args: " + JSON.stringify(args));
  process.exit(4);
}
const phpContent = fs.readFileSync("app/Sample.php", "utf8");
if (phpContent.includes("(違反)")) {
  console.error("app/Sample.php:5: コメント内にカッコの文字は書けません [comment.parenthesis]");
  process.exit(1);
}
process.exit(0);
`,
        'utf8',
      );
      chmodSync(fakePhpstan, 0o755);

      mkdirSync(join(dir, 'app'), { recursive: true });
      writeFileSync(
        join(dir, 'app', 'Sample.php'),
        '<?php\n\ndeclare(strict_types=1);\n\n// カッコ(違反)を含むコメント。\nfinal class Sample {}\n',
        'utf8',
      );
      assert.equal(runGit(dir, ['add', '-A']).status, 0);
      const failCommit = runGit(dir, ['commit', '-m', 'サンプルを追加']);
      assert.equal(failCommit.status, 1);
      assert.match(failCommit.stderr, /\[lint-rules\] pre-commit 検査失敗: PHPStan 部分解析/);
      assert.match(failCommit.stderr, /comment\.parenthesis/);
      assert.match(failCommit.stderr, /make analyse/);

      writeFileSync(
        join(dir, 'app', 'Sample.php'),
        '<?php\n\ndeclare(strict_types=1);\n\n// カッコを含まない正常なコメント。\nfinal class Sample {}\n',
        'utf8',
      );
      assert.equal(runGit(dir, ['add', 'app/Sample.php']).status, 0);
      const okCommit = runGit(dir, ['commit', '-m', 'サンプルを追加']);
      assert.equal(okCommit.status, 0, okCommit.stderr);
    } finally {
      rmSync(dir, { recursive: true, force: true });
    }
  });
});
