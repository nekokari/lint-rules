#!/usr/bin/env node
// Markdown ファイルの文字数上限と AGENTS.md の行数上限を検査する。
// hook から staged 対象のファイル一覧を引数で受け取る。引数がなければ追跡中の Markdown ファイルを検査する。
// AGENTS.md は行数で判定し、設定の exclude に一致するパスは対象外とする。

import { readFileSync } from 'node:fs';
import { join } from 'node:path';
import { listTrackedFiles } from '../lib/git-files.mjs';
import { ConfigError, loadConfig, matchesAnyPattern } from '../lib/load-config.mjs';

const WHY = 'なぜ: 1 ファイルを通読できるサイズに保つため。コード・OpenAPI spec・Migration・設定から読める内容(値の写経)や経緯・同一仕様の重複でファイルが肥大すると、正が複数箇所に分かれて陳腐化する。';
const HOW_TO_FIX = '対処: 値の写経は正(コード・spec・設定ファイル)への参照リンクへ置き換え、経緯や重複した同一仕様は削除し、目的・制約(不変関係)・手順・理由だけを残す。削除しても減らない場合は 2 つの関心に分割する(各ファイルを上限以内に収める)。';
const NG_EXAMPLE = [
    'NG: 値の写経が積み重なった節(コード・spec・設定から読める内容の複製した仮構の例)',
    '- ルート一覧: GET /resource/{id}、GET /resource/{id}/history、POST /resource/{id} ...(数十行続く)',
    '- 設定値の表: タイムアウト 60 秒 / リトライ 5 回 / バッチサイズ 500 ...(設定ファイルと同一の内容)',
].join('\n');
const OK_EXAMPLE = [
    'OK: 同じ内容を「写経→正への参照リンク・なぜと不変関係のみ」へ書いた形',
    '- ルート一覧の正はルート定義ファイル。契約が持たない機能の URL はルート自体を作らない(404)',
    '- タイムアウトは再試行の待ち時間より大きく保つ、という不変関係だけを書き、値の正は設定ファイルに置く',
].join('\n');
const MESSAGE = [WHY, HOW_TO_FIX, NG_EXAMPLE, OK_EXAMPLE].join('\n');

const AGENTS_FILE = 'AGENTS.md';

const parseArgs = (argv) => {
  const options = { strip: '', files: [] };
  for (let i = 0; i < argv.length; i += 1) {
    const arg = argv[i];
    if (arg === '--strip') {
      options.strip = argv[i + 1] ?? '';
      i += 1;
    } else if (arg.startsWith('--')) {
      throw new ConfigError(`未知の引数 ${arg} が指定されています`);
    } else {
      options.files.push(arg);
    }
  }
  return options;
};

const main = () => {
  const config = loadConfig(process.cwd());
  const sizeCheck = config.markdown.fileSizeCheck;
  if (!config.markdown.enabled || !sizeCheck.enabled) {
    return 0;
  }
  const options = parseArgs(process.argv.slice(2));
  const charLimit = sizeCheck.maxChars;
  const lineLimit = sizeCheck.agentsMaxLines;
  const stripPrefix = (path) =>
    options.strip !== '' && path.startsWith(options.strip) ? path.slice(options.strip.length) : path;

  const fromAutoList = options.files.length === 0;
  const filePaths = fromAutoList
    ? listTrackedFiles(process.cwd()).filter((path) => path.endsWith('.md'))
    : options.files;

  const violations = [];
  for (const path of filePaths) {
    const relative = stripPrefix(path).replace(/^\.\//, '');
    if (matchesAnyPattern(relative, sizeCheck.exclude)) {
      continue;
    }
    const absolutePath = path.startsWith('/') ? path : join(process.cwd(), path);
    let content;
    try {
      content = readFileSync(absolutePath, 'utf8');
    } catch (error) {
      if (fromAutoList && error.code === 'ENOENT') {
        continue;
      }
      throw error;
    }
    if (relative === AGENTS_FILE || relative.endsWith(`/${AGENTS_FILE}`)) {
      const lines = content.split('\n');
      if (lines.at(-1) === '') {
        lines.pop();
      }
      if (lines.length > lineLimit) {
        violations.push(`${relative}: ${lines.length} 行(上限 ${lineLimit} 行)。AGENTS.md は参照入口として短く保つ`);
      }
      continue;
    }
    const chars = [...content].length;
    if (chars > charLimit) {
      violations.push(`${relative}: ${chars} 文字(上限 ${charLimit} 文字)`);
    }
  }

  if (violations.length > 0) {
    console.error('Markdown ファイルのサイズ上限を超過しました。');
    console.error(MESSAGE);
    for (const line of violations) {
      console.error(`  ${line}`);
    }
    return 1;
  }
  return 0;
};

try {
  process.exit(main());
} catch (error) {
  console.error(error.message);
  process.exit(error instanceof ConfigError ? 2 : 1);
}
