import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import { join, resolve } from 'node:path';
import { describe, it } from 'node:test';
import { isCp932Encodable } from '../../rules-base/cp932-bitmap.mjs';

const repoRoot = resolve(import.meta.dirname, '../..');
const cp932Cli = join(repoRoot, 'js/cli/check-cp932.mjs');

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

const runCli = (cwd, args = []) => spawnSync(process.execPath, [cp932Cli, ...args], { cwd, encoding: 'utf8' });

const addFile = (cwd, name, content) => {
  writeFileSync(join(cwd, name), content);
  spawnSync('git', ['add', name], { cwd });
};

describe('cp932 bitmap', () => {
  it('Python 3 の cp932 と全スカラー値で一致する', (t) => {
    const script = [
      'import sys',
      'encodable = []',
      'for cp in range(0x110000):',
      '    if 0xD800 <= cp <= 0xDFFF:',
      '        continue',
      '    try:',
      "        chr(cp).encode('cp932')",
      '    except Exception:',
      '        continue',
      '    encodable.append(cp)',
      "sys.stdout.write(','.join(map(str, encodable)))",
    ].join('\n');
    const result = spawnSync('python3', ['-c', script], { encoding: 'utf8', maxBuffer: 4 * 1024 * 1024 });
    if (result.error?.code === 'ENOENT') {
      t.skip('python3 が無い環境では実行しない');
      return;
    }
    assert.equal(result.status, 0, result.stderr);
    const expected = new Set(result.stdout.split(',').filter(Boolean).map(Number));
    assert.equal(expected.size, 9408);
    for (let codePoint = 0; codePoint <= 0x10ffff; codePoint += 1) {
      if (codePoint >= 0xd800 && codePoint <= 0xdfff) {
        continue;
      }
      assert.equal(isCp932Encodable(codePoint), expected.has(codePoint), `U+${codePoint.toString(16)}`);
    }
  });
});

describe('check-cp932 CLI', () => {
  it('簡体字を検出してコードポイントを報告する', () => {
    withTempGitRepo({}, (cwd) => {
      addFile(cwd, 'doc.md', '简体中文の説明。\n');
      const result = runCli(cwd);
      assert.equal(result.status, 1);
      assert.match(result.stderr, /简 \(U\+7B80\)/);
    });
  });

  it('allowedChars と allowedCodePointRanges を通過させる', () => {
    withTempGitRepo(
      {
        cp932: {
          allowedChars: '✅',
          allowedCodePointRanges: [['U+1F1E6', 'U+1F1FF']],
        },
      },
      (cwd) => {
        addFile(cwd, 'doc.md', '✅ 🇯🇵 の表示。\n');
        const result = runCli(cwd);
        assert.equal(result.status, 0, result.stderr);
      },
    );
  });

  it('--staged はインデックスを検査する', () => {
    withTempGitRepo({}, (cwd) => {
      addFile(cwd, 'doc.md', '通常の説明。\n');
      writeFileSync(join(cwd, 'doc.md'), '简体の説明。\n');
      const pass = runCli(cwd, ['--staged']);
      assert.equal(pass.status, 0, pass.stderr);

      spawnSync('git', ['add', 'doc.md'], { cwd });
      const fail = runCli(cwd, ['--staged']);
      assert.equal(fail.status, 1);
      assert.match(fail.stderr, /简/);
    });
  });
});
