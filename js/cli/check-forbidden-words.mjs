#!/usr/bin/env node
// 禁止語チェッカー。分類と書き換え誘導文は rules-base/forbidden-words.json を情報源とする。
import { readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { readStagedFiles, readTrackedFiles } from '../lib/git-files.mjs';
import { ConfigError, loadConfig, matchesAnyPattern } from '../lib/load-config.mjs';

const here = dirname(fileURLToPath(import.meta.url));

const parseArgs = (argv) => {
  let staged = false;
  for (const arg of argv) {
    if (arg === '--staged') {
      staged = true;
    } else {
      throw new ConfigError(`未知の引数 ${arg} が指定されています`);
    }
  }
  return staged;
};

const compilePattern = (pattern) => {
  const source = typeof pattern === 'string' ? pattern : pattern.source;
  const flags = typeof pattern === 'string' ? 'u' : (pattern.flags ?? 'u');
  try {
    return new RegExp(source, flags.includes('g') ? flags : `${flags}g`);
  } catch (error) {
    throw new ConfigError(`禁止語パターン ${source} を正規表現として読み取れません(${error.message})`);
  }
};

const loadMaster = () => {
  const masterPath = join(here, '..', '..', 'rules-base', 'forbidden-words.json');
  return JSON.parse(readFileSync(masterPath, 'utf8'));
};

const main = () => {
  const staged = parseArgs(process.argv.slice(2));
  const config = loadConfig(process.cwd());
  if (!config.forbiddenWords.enabled) {
    return 0;
  }
  const master = loadMaster();
  const entries = [];
  for (const category of master.categories) {
    for (const pattern of category.patterns) {
      entries.push({ category, regex: compilePattern(pattern) });
    }
  }
  for (const extra of config.forbiddenWords.extra) {
    entries.push({ category: { id: 'extra', label: 'リポジトリ固有の語', guidance: '' }, regex: compilePattern(extra) });
  }

  const files = staged ? readStagedFiles(process.cwd()) : readTrackedFiles(process.cwd());
  const violations = [];
  const triggeredCategories = new Map();
  for (const { path, content } of files) {
    if (path === 'lint-rules.config.json') {
      continue;
    }
    if (!matchesAnyPattern(path, config.forbiddenWords.include)) {
      continue;
    }
    if (matchesAnyPattern(path, config.forbiddenWords.exclude)) {
      continue;
    }
    if (content.includes(0)) {
      continue;
    }
    const lines = content.toString('utf8').split('\n');
    lines.forEach((line, index) => {
      for (const entry of entries) {
        entry.regex.lastIndex = 0;
        let match;
        while ((match = entry.regex.exec(line)) !== null) {
          violations.push({ path, line: index + 1, text: match[0], category: entry.category });
          triggeredCategories.set(entry.category.id, entry.category);
          if (match[0] === '') {
            entry.regex.lastIndex += 1;
          }
        }
      }
    });
  }

  if (violations.length === 0) {
    return 0;
  }
  console.error(`禁止語違反: ${violations.length} 件が検出されました。`);
  for (const violation of violations) {
    console.error(`  ${violation.path}:${violation.line}: ${violation.text} (${violation.category.label})`);
  }
  for (const category of triggeredCategories.values()) {
    if (category.guidance) {
      console.error(`  ${category.label}: ${category.guidance}`);
    }
  }
  console.error('検出された行は、仕様として現時点で正しい記述に書き換えるか削除してください。');
  return 1;
};

try {
  process.exit(main());
} catch (error) {
  console.error(error.message);
  process.exit(error instanceof ConfigError ? 2 : 1);
}
