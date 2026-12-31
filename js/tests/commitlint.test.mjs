import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { describe, it } from 'node:test';

const repoRoot = resolve(import.meta.dirname, '../..');
const commitlintBin = join(repoRoot, 'node_modules/.bin/commitlint');
const commitlintConfig = join(repoRoot, 'js/commitlint/commitlint.config.mjs');

function withTempGitRepo(configJson, fn) {
  const dir = mkdtempSync(join(tmpdir(), 'lint-rules-test-'));
  try {
    spawnSync('git', ['init', '--quiet', '--initial-branch=main'], { cwd: dir });
    writeFileSync(join(dir, 'lint-rules.config.json'), JSON.stringify(configJson));
    fn(dir);
  } finally {
    rmSync(dir, { recursive: true, force: true });
  }
}

const runCommitlint = (cwd, input) =>
  spawnSync(commitlintBin, ['--config', commitlintConfig], { cwd, input, encoding: 'utf8' });

describe('commitlint shared config', () => {
  it('Conventional Commits の type 無し日本語メッセージが既定で通過する', () => {
    withTempGitRepo({}, (cwd) => {
      const res = runCommitlint(cwd, '宿泊予約のキャンセル期限判定を追加(境界値テスト込み)\n');
      assert.equal(res.status, 0, res.stderr + res.stdout);
    });
  });

  it('タイトルまたは本文のベース禁止語および extra 追加語を検出し赤になる', () => {
    withTempGitRepo({ forbiddenWords: { extra: ['内部基盤'] } }, (cwd) => {
      const res = runCommitlint(cwd, '認証処理を更新\n\n一旦内部基盤の分岐を削除する\n');
      assert.notEqual(res.status, 0);
      assert.match(res.stdout + res.stderr, /nekokari\/forbidden-words/);
      assert.match(res.stdout + res.stderr, /一旦/);
      assert.match(res.stdout + res.stderr, /内部基盤/);
    });
  });

  it('history 分類のベース禁止語を extra なしで検出する', () => {
    withTempGitRepo({}, (cwd) => {
      const res = runCommitlint(cwd, '後方互換を維持し不採用案を残す\n');
      assert.notEqual(res.status, 0, res.stdout + res.stderr);
      assert.match(res.stdout + res.stderr, /nekokari\/forbidden-words/);
      assert.match(res.stdout + res.stderr, /後方互換/);
      assert.match(res.stdout + res.stderr, /不採用/);
    });
  });

  it('commitlint.noParens=true のとき本文カッコを拒否しコードスパン内カッコは通す', () => {
    withTempGitRepo({ commitlint: { noParens: true } }, (cwd) => {
      const ok = runCommitlint(cwd, '`make(Class::class)` でコンテナ解決する\n');
      assert.equal(ok.status, 0, ok.stdout + ok.stderr);

      const urlOk = runCommitlint(cwd, '参考 https://example.com/a(b) を参照する\n');
      assert.equal(urlOk.status, 0, urlOk.stdout + urlOk.stderr);

      const ng = runCommitlint(cwd, 'コンテナ解決を統一(補足)\n');
      assert.notEqual(ng.status, 0);
      assert.match(ng.stdout + ng.stderr, /nekokari\/no-parens/);
    });
  });

  it('コメント行と scissor 行以降は検査対象外にする', () => {
    withTempGitRepo({}, (cwd) => {
      const input = [
        '通常の件名を書く',
        '# 一旦という禁止語を含むコメント行',
        '# ------------------------ >8 ------------------------',
        '暫定という禁止語を含む diff 行',
        '',
      ].join('\n');
      const res = runCommitlint(cwd, input);
      assert.equal(res.status, 0, res.stdout + res.stderr);
    });
  });

  it('commitlint.ignoreWords は extra の検査を外す', () => {
    withTempGitRepo(
      { forbiddenWords: { extra: ['社外秘コード'] }, commitlint: { ignoreWords: ['社外秘コード'] } },
      (cwd) => {
        const res = runCommitlint(cwd, '社外秘コードの処理名を変更する\n');
        assert.equal(res.status, 0, res.stdout + res.stderr);
      },
    );
  });

  it('commitlint.forbiddenWords=false では禁止語を通す', () => {
    withTempGitRepo({ commitlint: { forbiddenWords: false } }, (cwd) => {
      const res = runCommitlint(cwd, '一旦の対応をする\n');
      assert.equal(res.status, 0, res.stdout + res.stderr);
    });
  });

  it('開始と終了で長さの異なるバッククォート列でもコードスパン内カッコを通す', () => {
    withTempGitRepo({ commitlint: { noParens: true } }, (cwd) => {
      const res = runCommitlint(cwd, '`` `make(Class::class)` `` でコンテナ解決する\n');
      assert.equal(res.status, 0, res.stdout + res.stderr);

      const ng = runCommitlint(cwd, '`code` の補足(違反)である\n');
      assert.notEqual(ng.status, 0);
      assert.match(ng.stdout + ng.stderr, /nekokari\/no-parens/);
    });
  });

  it('空一致するパターンと絵文字を含むメッセージでも終了する', () => {
    withTempGitRepo({ forbiddenWords: { extra: ['a*'] } }, (cwd) => {
      const res = runCommitlint(cwd, '😀 絵文字を含む件名である\n');
      assert.notEqual(res.status, 0);
    });
  });
});
