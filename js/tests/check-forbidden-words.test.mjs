import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdirSync, mkdtempSync, readFileSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { describe, it } from 'node:test';

const repoRoot = resolve(import.meta.dirname, '../..');
const forbiddenCli = join(repoRoot, 'js/cli/check-forbidden-words.mjs');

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

const runCli = (cwd, args = []) => spawnSync(process.execPath, [forbiddenCli, ...args], { cwd, encoding: 'utf8' });

const addFile = (cwd, name, content) => {
  writeFileSync(join(cwd, name), content);
  spawnSync('git', ['add', name], { cwd });
};

describe('check-forbidden-words CLI', () => {
  it('ベース禁止語を全分類で検出する', () => {
    withTempGitRepo({}, (cwd) => {
      addFile(cwd, 'capability.md', 'TODO と FIXME と かつて と 廃止 と 移行済み と 今回 と この PR の説明。\n');
      addFile(cwd, 'plan.md', '将来と生じた時点の話。\n');
      addFile(cwd, 'timeline.md', '現状は一旦暫定で従来のまま。引き続きこれまでと今までの話。\n');
      addFile(cwd, 'declaration.md', 'その機能は実装しない。\n');
      addFile(cwd, 'jargon.md', '正本は効く。発呼と壁時計と深度と供給と束縛と射影と投影と写し。\n');
      const result = runCli(cwd);
      assert.equal(result.status, 1, result.stderr);
      for (const word of ['TODO', 'FIXME', '将来', '現状', '一旦', '暫定', '従来', '引き続き', 'これまで', '今まで', '実装しない', '正本', '効く', '供給', '束縛', '射影', '投影', '写し']) {
        assert.ok(result.stderr.includes(word), `${word} が報告されること`);
      }
    });
  });

  it('マスタの文字列パターンを全部分類で検出する', () => {
    const master = JSON.parse(readFileSync(join(repoRoot, 'rules-base/forbidden-words.json'), 'utf8'));
    const words = master.categories.flatMap((category) =>
      category.patterns.filter((pattern) => typeof pattern === 'string'),
    );
    withTempGitRepo({}, (cwd) => {
      words.forEach((word, index) => {
        addFile(cwd, `word-${index}.md`, `${word}\n`);
      });
      const result = runCli(cwd);
      assert.equal(result.status, 1, result.stderr);
      for (const word of words) {
        assert.ok(result.stderr.includes(word), `${word} が報告されること`);
      }
    });
  });

  it('history 分類の語彙を extra なしで検出する', () => {
    const words = [
      '判断記録',
      '不採用',
      '再整備',
      '再導入',
      '老朽',
      'ブックマーク互換',
      '後方互換',
      '下位互換',
      '上位互換',
      '初回移植',
      '指摘された',
      'stg 検証',
    ];
    withTempGitRepo({}, (cwd) => {
      addFile(cwd, 'history.md', `${words.join('と')}の説明。\n`);
      const result = runCli(cwd);
      assert.equal(result.status, 1, result.stderr);
      for (const word of words) {
        assert.ok(result.stderr.includes(word), `${word} が報告されること`);
      }
    });
  });

  it('count 分類の列挙数の宣言を extra なしで検出する', () => {
    const combinations = [
      ['2', '種類', '入力方式は {n} を用意します。'],
      ['２', '種別', '対象は {n} に分かれます。'],
      ['10', '通り', '並べ方は {n} あります。'],
      ['3', '系統', '取得元は {n} に分かれます。'],
      ['4', '選択肢', '利用者は {n} から一つを選びます。'],
      ['5', '種', '製品には {n} の色を用意します。'],
      ['12', '種類', '候補は {n} を用意します。'],
    ];
    const sentences = combinations.map(([digit, counter, template]) =>
      template.replace('{n}', `${digit} ${counter}`),
    );
    withTempGitRepo({}, (cwd) => {
      addFile(cwd, 'count.md', `${sentences.join('\n')}\n`);
      const result = runCli(cwd);
      assert.equal(result.status, 1, result.stderr);
      for (const [digit, counter] of combinations) {
        assert.ok(result.stderr.includes(`${digit} ${counter}`), `${digit} ${counter} が報告されること`);
      }
    });
  });

  it('count 分類の対象外の数え方を検出しない', () => {
    const sentences = [
      '入力方式は 1 種類だけを用意します。',
      '画面には入力欄を 1 種だけ表示します。',
      '並べ方は 1 通りだけを用意します。',
      'この手順は 1 行で説明が完結します。',
      '一覧表は 150 行の記録を収めます。',
      '柱を 2 本だけ立てて構造を支えます。',
      '小物入れには 3 個だけを並べます。',
      '平均すると 2.5 種類の対象がある。',
      '比率は 0.2 種類に相当する。',
      '平均すると 2．5 種類の対象がある。',
    ];
    withTempGitRepo({}, (cwd) => {
      addFile(cwd, 'notes.md', `${sentences.join('\n')}\n`);
      const result = runCli(cwd);
      assert.equal(result.status, 0, result.stderr);
    });
  });

  it('同一行に複数の列挙数の宣言がある場合はすべて検出する', () => {
    const sentences = [
      '入力方式は 2 種類と 3 系統を用意します。',
      '入力方式は2種類3系統に分かれます。',
      '平均すると 2.5 種類の対象があり、2 種類を用意します。',
    ];
    withTempGitRepo({}, (cwd) => {
      addFile(cwd, 'count.md', `${sentences.join('\n')}\n`);
      const result = runCli(cwd);
      assert.equal(result.status, 1, result.stderr);
      assert.match(result.stderr, /禁止語違反: 5 件/);
      for (const text of ['2 種類', '3 系統', '2種類', '3系統']) {
        assert.ok(result.stderr.includes(text), `${text} が報告されること`);
      }
    });
  });

  it('移行済みを含む行を 1 件だけ検出する', () => {
    withTempGitRepo({}, (cwd) => {
      addFile(cwd, 'migration.md', '移行済みの記述。\n');
      const result = runCli(cwd);
      assert.equal(result.status, 1, result.stderr);
      assert.match(result.stderr, /禁止語違反: 1 件/);
    });
  });

  it('旧パスワードはベースでは検出せず extra 指定時のみ検出する', () => {
    withTempGitRepo({}, (cwd) => {
      addFile(cwd, 'password.md', '旧パスワードの入力欄。\n');
      const base = runCli(cwd);
      assert.equal(base.status, 0, base.stderr);
    });
    withTempGitRepo({ forbiddenWords: { extra: ['旧'] } }, (cwd) => {
      addFile(cwd, 'password.md', '旧パスワードの入力欄。\n');
      const withExtra = runCli(cwd);
      assert.equal(withExtra.status, 1, withExtra.stderr);
      assert.match(withExtra.stderr, /旧パスワード|旧/);
    });
  });

  it('warmUp と描写 は誤検出しない', () => {
    withTempGitRepo({}, (cwd) => {
      addFile(cwd, 'api.php', "<?php\n// warmUp と warmResourceSchemas を呼ぶ。\n// 状況を描写する処理である。\n");
      const result = runCli(cwd);
      assert.equal(result.status, 0, result.stderr);
    });
  });

  it('単独の warm は大小文字を問わず検出する', () => {
    withTempGitRepo({}, (cwd) => {
      addFile(cwd, 'cache.md', 'Warm したキャッシュを使う。\n');
      const result = runCli(cwd);
      assert.equal(result.status, 1);
      assert.match(result.stderr, /Warm/);
    });
  });

  it('extra 追加語を検出し exclude パスは対象外にする', () => {
    withTempGitRepo({ forbiddenWords: { extra: ['WordPress'], exclude: ['docs/excluded.md'] } }, (cwd) => {
      mkdirSync(join(cwd, 'docs'), { recursive: true });
      addFile(cwd, 'docs/excluded.md', 'WordPress。\n');
      addFile(cwd, 'docs-note.md', '通常の記述。\n');
      const excluded = runCli(cwd);
      assert.equal(excluded.status, 0, excluded.stderr);

      addFile(cwd, 'note.md', 'WordPress の記述。\n');
      const detected = runCli(cwd);
      assert.equal(detected.status, 1);
      assert.match(detected.stderr, /WordPress/);
    });
  });

  it('lint-rules.config.json 自身は常時除外される', () => {
    withTempGitRepo({ forbiddenWords: { extra: ['暫定'] } }, (cwd) => {
      addFile(cwd, 'note.md', '通常の記述。\n');
      spawnSync('git', ['add', 'lint-rules.config.json'], { cwd });
      const result = runCli(cwd);
      assert.equal(result.status, 0, result.stderr);
    });
  });

  it('--staged はインデックスを検査する', () => {
    withTempGitRepo({ forbiddenWords: { extra: ['WordPress'] } }, (cwd) => {
      addFile(cwd, 'guide.md', '# 正常な仕様記述\n');
      spawnSync('git', ['add', 'guide.md', 'lint-rules.config.json'], { cwd });
      writeFileSync(join(cwd, 'guide.md'), '# 暫定の記述\n');
      const pass = runCli(cwd, ['--staged']);
      assert.equal(pass.status, 0, pass.stderr);

      spawnSync('git', ['add', 'guide.md'], { cwd });
      const fail = runCli(cwd, ['--staged']);
      assert.equal(fail.status, 1);
      assert.match(fail.stderr + fail.stdout, /暫定/);
    });
  });

  it('未知の引数は exit 2 になる', () => {
    withTempGitRepo({}, (cwd) => {
      const result = runCli(cwd, ['--unknown']);
      assert.equal(result.status, 2);
    });
  });

  it('--staged でも exclude パスは検査対象外である', () => {
    withTempGitRepo({ forbiddenWords: { exclude: ['docs/ignored.md'] } }, (cwd) => {
      mkdirSync(join(cwd, 'docs'), { recursive: true });
      addFile(cwd, 'docs/ignored.md', '暫定の記述。\n');
      addFile(cwd, 'note.md', '通常の記述。\n');
      const result = runCli(cwd, ['--staged']);
      assert.equal(result.status, 0, result.stderr);
    });
  });

  it('空一致するパターンと絵文字を含む行でも終了する', () => {
    withTempGitRepo({ forbiddenWords: { extra: ['a*'] } }, (cwd) => {
      addFile(cwd, 'note.md', '😀 絵文字を含む行。\n');
      const result = runCli(cwd);
      assert.equal(result.status, 1);
    });
  });
});
