import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { mkdtempSync, mkdirSync, rmSync, writeFileSync } from 'node:fs';
import { tmpdir } from 'node:os';
import path from 'node:path';
import test from 'node:test';

const cliPath = path.resolve(import.meta.dirname, '../cli/md-file-size-check.mjs');

test('上限内のファイルは合格し、出力は空', () => {
    const dir = mkdtempSync(path.join(tmpdir(), 'md-size-'));
    try {
        const file = path.join(dir, 'doc.md');
        writeFileSync(file, '短い文書。\n');
        const result = spawnSync(process.execPath, [cliPath, file], { encoding: 'utf8' });

        assert.equal(result.status, 0);
        assert.equal(result.stdout.trim(), '');
    } finally {
        rmSync(dir, { recursive: true, force: true });
    }
});

test('10,000 文字超のファイルを違反報告する', () => {
    const dir = mkdtempSync(path.join(tmpdir(), 'md-size-'));
    try {
        const file = path.join(dir, 'big.md');
        writeFileSync(file, 'あ'.repeat(10001));
        const result = spawnSync(process.execPath, [cliPath, file], { encoding: 'utf8' });

        assert.equal(result.status, 1);
        assert.match(result.stderr, /big\.md: 10001 文字\(上限 10000 文字\)/);
    } finally {
        rmSync(dir, { recursive: true, force: true });
    }
});

test('AGENTS.md は 150 行で判定する', () => {
    const dir = mkdtempSync(path.join(tmpdir(), 'md-size-'));
    try {
        const okFile = path.join(dir, 'AGENTS.md');
        writeFileSync(okFile, 'あ'.repeat(200) + '\n'.repeat(149));
        const ok = spawnSync(process.execPath, [cliPath, okFile], { encoding: 'utf8' });
        assert.equal(ok.status, 0);

        const ngFile = path.join(dir, 'nested', 'AGENTS.md');
        mkdirSync(path.dirname(ngFile), { recursive: true });
        writeFileSync(ngFile, `${'あ'.repeat(10)}\n`.repeat(151));
        const ng = spawnSync(process.execPath, [cliPath, ngFile], { encoding: 'utf8' });
        assert.equal(ng.status, 1);
        assert.match(ng.stderr, /151 行\(上限 150 行\)/);
    } finally {
        rmSync(dir, { recursive: true, force: true });
    }
});

test('対象外パス(vendor・node_modules・.agents・設定で除外した生成 README)は検査しない', () => {
    const dir = mkdtempSync(path.join(tmpdir(), 'md-size-exclude-'));
    try {
        writeFileSync(
            path.join(dir, 'lint-rules.config.json'),
            JSON.stringify({
                markdown: {
                    fileSizeCheck: {
                        exclude: ['build/Console/README.md', 'vendor/**', 'node_modules/**', '.agents/**'],
                    },
                },
            }),
        );
        const result = spawnSync(
            process.execPath,
            [
                cliPath,
                'vendor/doc.md',
                'node_modules/doc.md',
                '.agents/doc.md',
                'build/Console/README.md',
            ],
            { cwd: dir, encoding: 'utf8' },
        );

        assert.equal(result.status, 0, result.stderr);
        assert.equal(result.stdout.trim(), '');
    } finally {
        rmSync(dir, { recursive: true, force: true });
    }
});

test('除外パターンに一致しない似た名前のパス(xvendor/)は検査する', () => {
    const dir = mkdtempSync(path.join(tmpdir(), 'md-size-'));
    try {
        const file = path.join(dir, 'xvendor', 'doc.md');
        mkdirSync(path.dirname(file), { recursive: true });
        writeFileSync(file, 'あ'.repeat(10001));
        const result = spawnSync(process.execPath, [cliPath, file], { encoding: 'utf8' });

        assert.equal(result.status, 1);
        assert.match(result.stderr, /xvendor\/doc\.md: 10001 文字/);
    } finally {
        rmSync(dir, { recursive: true, force: true });
    }
});

test('hook 経路: --strip で一時展開の起点を剥き、vendor は除外される', () => {
    // pre-commit は staged 内容を .git/markdown-staged.XXXXXX/ 配下へ展開して渡すため、
    // 起点を剥がないと設定の exclude(vendor/ 等の前方一致)が相対パスに一致せず除外が効かない
    const dir = mkdtempSync(path.join(tmpdir(), 'md-size-'));
    try {
        const staged = path.join(dir, '.git', 'markdown-staged.abcd1234');
        const file = path.join(staged, 'vendor', 'x.md');
        mkdirSync(path.dirname(file), { recursive: true });
        writeFileSync(file, 'あ'.repeat(10001));
        const result = spawnSync(
            process.execPath,
            [cliPath, '--strip', staged + path.sep, file],
            { encoding: 'utf8' },
        );

        assert.equal(result.status, 0);
        assert.equal(result.stdout.trim(), '');
    } finally {
        rmSync(dir, { recursive: true, force: true });
    }
});

test('hook 経路: --strip 後も検査対象のパスはリポジトリ相対パスで報告する', () => {
    const dir = mkdtempSync(path.join(tmpdir(), 'md-size-'));
    try {
        const staged = path.join(dir, '.git', 'markdown-staged.abcd1234');
        const file = path.join(staged, 'docs', 'y.md');
        mkdirSync(path.dirname(file), { recursive: true });
        writeFileSync(file, 'あ'.repeat(10001));
        const result = spawnSync(
            process.execPath,
            [cliPath, '--strip', staged + path.sep, file],
            { encoding: 'utf8' },
        );

        assert.equal(result.status, 1);
        assert.match(result.stderr, /docs\/y\.md: 10001 文字/);
    } finally {
        rmSync(dir, { recursive: true, force: true });
    }
});

test('違反時のメッセージは なぜ/対処/NG/OK を含む', () => {
    const dir = mkdtempSync(path.join(tmpdir(), 'md-size-'));
    try {
        const file = path.join(dir, 'big.md');
        writeFileSync(file, 'あ'.repeat(10001));
        const result = spawnSync(process.execPath, [cliPath, file], { encoding: 'utf8' });

        assert.equal(result.status, 1);
        assert.match(result.stderr, /なぜ:/);
        assert.match(result.stderr, /対処:/);
        assert.match(result.stderr, /削除しても減らない場合は 2 つの関心に分割する/);
        assert.match(result.stderr, /NG: 値の写経が積み重なった節/);
        assert.match(result.stderr, /OK: 同じ内容を/);
    } finally {
        rmSync(dir, { recursive: true, force: true });
    }
});

test('引数なしの自動列挙では未ステージ削除ファイルの ENOENT を無視する', () => {
    const dir = mkdtempSync(path.join(tmpdir(), 'md-size-deleted-'));
    try {
        spawnSync('git', ['init', '--quiet', '--initial-branch=main'], { cwd: dir });
        const file = path.join(dir, 'gone.md');
        writeFileSync(file, '短い文書。\n');
        spawnSync('git', ['add', 'gone.md'], { cwd: dir });
        rmSync(file);

        const result = spawnSync(process.execPath, [cliPath], { cwd: dir, encoding: 'utf8' });
        assert.equal(result.status, 0, result.stderr);
    } finally {
        rmSync(dir, { recursive: true, force: true });
    }
});

test('明示引数で渡した存在しないパスはエラーにする', () => {
    const result = spawnSync(process.execPath, [cliPath, 'does-not-exist.md'], { encoding: 'utf8' });

    assert.equal(result.status, 1);
    assert.match(result.stderr, /ENOENT/);
});
