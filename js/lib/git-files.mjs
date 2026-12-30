// Git インデックスと追跡ファイルの一覧取得。node 標準モジュールのみで実装する。
import { spawnSync } from 'node:child_process';
import { readFileSync } from 'node:fs';
import { join } from 'node:path';

const runGit = (cwd, args, input) => {
  const result = spawnSync('git', args, { cwd, input, maxBuffer: 128 * 1024 * 1024 });
  if (result.error) {
    throw result.error;
  }
  if (result.status !== 0) {
    const stderr = result.stderr.toString('utf8');
    throw new Error(`git ${args[0]} が異常終了しました(exit ${result.status})。${stderr.trim()}`);
  }
  return result.stdout;
};

export const listTrackedFiles = (cwd) => {
  const output = runGit(cwd, ['ls-files', '-z']);
  return output.toString('utf8').split('\0').filter((path) => path !== '');
};

export const readTrackedFiles = (cwd) => {
  const entries = [];
  for (const path of listTrackedFiles(cwd)) {
    try {
      entries.push({ path, content: readFileSync(join(cwd, path)) });
    } catch {
      // 削除予定やリンク切れのファイルは検査対象から外す
    }
  }
  return entries;
};

export const readStagedFiles = (cwd) => {
  const output = runGit(cwd, ['ls-files', '--stage', '-z']);
  const records = output.toString('utf8').split('\0').filter((record) => record !== '');
  const staged = records.map((record) => {
    const tabIndex = record.indexOf('\t');
    // ls-files --stage の形式は "<mode> <object> <stage>" で、種別は mode で判定する。
    const [mode, sha] = record.slice(0, tabIndex).split(' ');
    return { path: record.slice(tabIndex + 1), mode, sha };
  });
  const blobs = staged.filter((entry) => !entry.mode.startsWith('120000'));
  if (blobs.length === 0) {
    return [];
  }
  const input = Buffer.from(`${blobs.map((entry) => entry.sha).join('\n')}\n`, 'utf8');
  const batchOutput = runGit(cwd, ['cat-file', '--batch'], input);
  // 同一 SHA が複数回入力されても出力は入力順に返るため、重複排除せず順に読み取る。
  const contents = [];
  let offset = 0;
  for (const entry of blobs) {
    const newlineIndex = batchOutput.indexOf(0x0a, offset);
    const header = batchOutput.subarray(offset, newlineIndex).toString('utf8');
    const parts = header.split(' ');
    if (parts[1] === 'missing') {
      contents.push(null);
      offset = newlineIndex + 1;
      continue;
    }
    const size = Number(parts[2]);
    const contentStart = newlineIndex + 1;
    contents.push(Buffer.from(batchOutput.subarray(contentStart, contentStart + size)));
    offset = contentStart + size + 1;
  }
  return blobs
    .map((entry, index) => ({ path: entry.path, content: contents[index] }))
    .filter((entry) => entry.content !== null);
};
