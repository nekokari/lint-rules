// Git インデックスと追跡ファイルの一覧取得。node 標準モジュールのみで実装する。
import { spawn, spawnSync } from 'node:child_process';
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

const listStagedEntries = (cwd, includePath) => {
  const output = runGit(cwd, ['ls-files', '--stage', '-z']);
  const records = output.toString('utf8').split('\0').filter((record) => record !== '');
  const entries = [];
  for (const record of records) {
    const tabIndex = record.indexOf('\t');
    // ls-files --stage の形式は "<mode> <object> <stage>" で、種別は mode で判定する。
    const [mode, sha] = record.slice(0, tabIndex).split(' ');
    const path = record.slice(tabIndex + 1);
    if (mode.startsWith('120000')) {
      continue;
    }
    if (!includePath(path)) {
      continue;
    }
    entries.push({ path, sha });
  }
  return entries;
};

export const forEachStagedFile = async (cwd, includePath, onFile) => {
  const entries = listStagedEntries(cwd, includePath);
  if (entries.length === 0) {
    return;
  }
  await new Promise((resolve, reject) => {
    const child = spawn('git', ['cat-file', '--batch'], { cwd });
    let buffer = Buffer.alloc(0);
    let stderr = '';
    let settled = false;
    const fail = (error) => {
      if (!settled) {
        settled = true;
        reject(error);
      }
    };
    let index = 0;
    child.stdout.on('data', (chunk) => {
      buffer = Buffer.concat([buffer, chunk]);
      while (index < entries.length) {
        const newlineIndex = buffer.indexOf(0x0a);
        if (newlineIndex === -1) {
          return;
        }
        const header = buffer.subarray(0, newlineIndex).toString('utf8');
        const parts = header.split(' ');
        if (parts[1] === 'missing') {
          buffer = buffer.subarray(newlineIndex + 1);
          index += 1;
          continue;
        }
        const size = Number(parts[2]);
        const contentStart = newlineIndex + 1;
        if (buffer.length < contentStart + size + 1) {
          return;
        }
        const content = Buffer.from(buffer.subarray(contentStart, contentStart + size));
        buffer = buffer.subarray(contentStart + size + 1);
        onFile(entries[index].path, content);
        index += 1;
      }
    });
    child.stderr.on('data', (chunk) => {
      stderr += chunk.toString('utf8');
    });
    child.on('error', fail);
    child.on('close', (code) => {
      if (settled) {
        return;
      }
      settled = true;
      if (code !== 0) {
        reject(new Error(`git cat-file が異常終了しました(exit ${code})。${stderr.trim()}`));
      } else {
        resolve();
      }
    });
    child.stdin.end(`${entries.map((entry) => entry.sha).join('\n')}\n`, 'utf8');
  });
};
