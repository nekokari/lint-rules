import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { chmodSync, mkdirSync, mkdtempSync, rmSync, symlinkSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { dirname, join } from 'node:path';
import test from 'node:test';
import { fileURLToPath } from 'node:url';

const pkgRoot = join(dirname(fileURLToPath(import.meta.url)), '..', '..');

const runGit = (cwd, args) =>
  spawnSync('git', args, {
    cwd,
    encoding: 'utf8',
    env: {
      ...process.env,
      GIT_AUTHOR_NAME: 'Test User',
      GIT_AUTHOR_EMAIL: 'test@example.com',
      GIT_COMMITTER_NAME: 'Test User',
      GIT_COMMITTER_EMAIL: 'test@example.com',
    },
  });

const setupSimulatedRepo = () => {
  const dir = mkdtempSync(join(tmpdir(), 'lint-rules-hooks-test-'));
  assert.equal(runGit(dir, ['init', '-q']).status, 0);
  assert.equal(runGit(dir, ['config', 'core.hooksPath', '.githooks']).status, 0);

  mkdirSync(join(dir, 'vendor', 'nekokari'), { recursive: true });
  symlinkSync(pkgRoot, join(dir, 'vendor', 'nekokari', 'lint-rules'));

  mkdirSync(join(dir, 'node_modules', '@nekokari'), { recursive: true });
  symlinkSync(pkgRoot, join(dir, 'node_modules', '@nekokari', 'lint-rules'));
  symlinkSync(join(pkgRoot, 'node_modules', '.bin'), join(dir, 'node_modules', '.bin'));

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
