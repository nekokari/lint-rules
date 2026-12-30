#!/usr/bin/env node
// lint 回避コメントと対象ファイル名を検査する guards チェッカー。
import { basename } from 'node:path';
import { forEachStagedFile, readTrackedFiles } from '../lib/git-files.mjs';
import { ConfigError, loadConfig, matchesAnyPattern } from '../lib/load-config.mjs';

const ALWAYS_EXCLUDED_PREFIXES = ['node_modules', 'vendor', '.git'];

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

const compilePatterns = (sectionName, patterns) => {
  if (patterns.length === 0) {
    throw new ConfigError(
      `guards.${sectionName} は enabled が true のときに patterns を 1 件以上指定してください`,
    );
  }
  return patterns.map((pattern) => {
    try {
      return new RegExp(pattern, 'u');
    } catch (error) {
      throw new ConfigError(
        `guards.${sectionName}.patterns ${pattern} を正規表現として読み取れません(${error.message})`,
      );
    }
  });
};

const isAlwaysExcluded = (path) =>
  ALWAYS_EXCLUDED_PREFIXES.includes(path.split('/')[0]);

const main = async () => {
  const staged = parseArgs(process.argv.slice(2));
  const config = loadConfig(process.cwd());
  const { suppressions, fileNames } = config.guards;
  if (!suppressions.enabled && !fileNames.enabled) {
    return 0;
  }

  const suppressionPatterns = suppressions.enabled
    ? compilePatterns('suppressions', suppressions.patterns)
    : [];
  const fileNamePatterns = fileNames.enabled
    ? compilePatterns('fileNames', fileNames.patterns)
    : [];

  const isSuppressionTarget = (path) =>
    !isAlwaysExcluded(path) &&
    matchesAnyPattern(path, suppressions.include) &&
    !matchesAnyPattern(path, suppressions.exclude);
  const isFileNameTarget = (path) =>
    !isAlwaysExcluded(path) &&
    matchesAnyPattern(path, fileNames.include) &&
    !matchesAnyPattern(path, fileNames.exclude);
  const isTarget = (path) =>
    (suppressions.enabled && isSuppressionTarget(path)) ||
    (fileNames.enabled && isFileNameTarget(path));

  const violations = [];
  const scanFile = (path, content) => {
    if (fileNames.enabled && isFileNameTarget(path)) {
      const fileName = basename(path);
      const matched = fileNamePatterns.find((pattern) => pattern.test(fileName));
      if (matched !== undefined) {
        violations.push(`${path}: ${matched.source} (guards.fileNames)`);
      }
    }
    if (!suppressions.enabled || !isSuppressionTarget(path)) {
      return;
    }
    if (content.includes(0)) {
      return;
    }
    content
      .toString('utf8')
      .split('\n')
      .forEach((line, index) => {
        const matched = suppressionPatterns.find((pattern) => pattern.test(line));
        if (matched !== undefined) {
          violations.push(
            `${path}:${index + 1}: ${line.trim()} (guards.suppressions)`,
          );
        }
      });
  };

  if (staged) {
    await forEachStagedFile(process.cwd(), isTarget, scanFile);
  } else {
    for (const { path, content } of readTrackedFiles(process.cwd())) {
      if (isTarget(path)) {
        scanFile(path, content);
      }
    }
  }

  if (violations.length === 0) {
    return 0;
  }
  console.error(`guards 違反: ${violations.length} 件が検出されました。`);
  for (const violation of violations) {
    console.error(`  ${violation}`);
  }
  if (suppressions.enabled) {
    console.error(
      '  guards.suppressions: lint の回避コメントは使用せず、設計を修正してください。',
    );
  }
  if (fileNames.enabled) {
    console.error(
      '  guards.fileNames: 現在の仕様を表すファイル名にしてください。',
    );
  }
  return 1;
};

try {
  process.exit(await main());
} catch (error) {
  console.error(error.message);
  process.exit(error instanceof ConfigError ? 2 : 1);
}
