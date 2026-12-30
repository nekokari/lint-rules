#!/usr/bin/env node
// CP932 文字種チェッカー。判定は rules-base/cp932-bitmap.mjs のビットマップで行う。
import { isCp932Encodable } from '../../rules-base/cp932-bitmap.mjs';
import { forEachStagedFile, readTrackedFiles } from '../lib/git-files.mjs';
import { ConfigError, loadConfig, matchesAnyPattern, parseCodePointRange } from '../lib/load-config.mjs';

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

const main = async () => {
  const staged = parseArgs(process.argv.slice(2));
  const config = loadConfig(process.cwd());
  if (!config.cp932.enabled) {
    return 0;
  }
  const allowedChars = new Set([...config.cp932.allowedChars]);
  const allowedRanges = config.cp932.allowedCodePointRanges.map(parseCodePointRange);
  const isAllowed = (character, codePoint) =>
    allowedChars.has(character) || allowedRanges.some(([from, to]) => codePoint >= from && codePoint <= to);

  const violations = [];
  const decoder = new TextDecoder('utf-8', { fatal: true });
  const isTarget = (path) =>
    matchesAnyPattern(path, config.cp932.include) && !matchesAnyPattern(path, config.cp932.exclude);

  const scanFile = (path, content) => {
    if (content.includes(0)) {
      return;
    }
    let text;
    try {
      text = decoder.decode(content);
    } catch {
      violations.push(`${path}:1: (UTF-8 として読めないファイル)`);
      return;
    }
    text.split('\n').forEach((line, index) => {
      for (const character of line) {
        const codePoint = character.codePointAt(0);
        if (isCp932Encodable(codePoint) || isAllowed(character, codePoint)) {
          continue;
        }
        violations.push(`${path}:${index + 1}: ${character} (U+${codePoint.toString(16).toUpperCase().padStart(4, '0')})`);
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
  console.error('CP932 (Windows-31J) で表現できない文字を検出しました。簡体字や環境依存文字の混入の可能性があります。');
  for (const violation of violations) {
    console.error(`  ${violation}`);
  }
  return 1;
};

try {
  process.exit(await main());
} catch (error) {
  console.error(error.message);
  process.exit(error instanceof ConfigError ? 2 : 1);
}
