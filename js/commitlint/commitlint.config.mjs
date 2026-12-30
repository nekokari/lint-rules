// 共通 commitlint 設定。形式ルールは持たず、禁止語とカッコ禁止のみを登録する。
// 設定は process.cwd() から上方へ探索した lint-rules.config.json を読む。
import { readFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { loadConfig } from '../lib/load-config.mjs';

const here = dirname(fileURLToPath(import.meta.url));
const config = loadConfig(process.cwd());
const master = JSON.parse(readFileSync(join(here, '..', '..', 'rules-base', 'forbidden-words.json'), 'utf8'));

const toRegExp = (pattern) => {
  const source = typeof pattern === 'string' ? pattern : pattern.source;
  const flags = typeof pattern === 'string' ? 'u' : (pattern.flags ?? 'u');
  return new RegExp(source, flags.includes('g') ? flags : `${flags}g`);
};

const basePatterns = master.categories.flatMap((category) =>
  category.patterns.map((pattern) => ({ pattern, label: category.label })),
);

const ignoreWords = new Set(config.commitlint.ignoreWords);
const forbiddenPatterns = [
  ...basePatterns.filter(({ pattern }) => {
    const source = typeof pattern === 'string' ? pattern : pattern.source;
    return !ignoreWords.has(source);
  }),
  ...config.forbiddenWords.extra
    .filter((extra) => !ignoreWords.has(extra))
    .map((extra) => ({ pattern: extra, label: 'リポジトリ固有の語' })),
].map(({ pattern, label }) => ({ regex: toRegExp(pattern), label }));

const SCISSOR_LINE = /^#\s*-{8,}\s*>8\b/;

const stripCommitMessage = (message) => {
  const kept = [];
  for (const line of message.split('\n')) {
    if (SCISSOR_LINE.test(line)) {
      break;
    }
    if (line.startsWith('#')) {
      continue;
    }
    kept.push(line);
  }
  return kept.join('\n');
};

const findForbiddenWords = (text) => {
  const found = new Map();
  for (const { regex, label } of forbiddenPatterns) {
    regex.lastIndex = 0;
    let match;
    while ((match = regex.exec(text)) !== null) {
      if (!found.has(match[0])) {
        found.set(match[0], label);
      }
      if (match[0] === '') {
        const codePoint = text.codePointAt(regex.lastIndex);
        regex.lastIndex += codePoint !== undefined && codePoint > 0xffff ? 2 : 1;
      }
    }
  }
  return found;
};

const messageText = (parsed) => {
  const raw = parsed.raw ?? [parsed.header, parsed.body, parsed.footer].filter(Boolean).join('\n');
  return stripCommitMessage(raw);
};

const forbiddenWordsRule = (parsed) => {
  if (!config.commitlint.forbiddenWords || !config.forbiddenWords.enabled) {
    return [true];
  }
  const found = findForbiddenWords(messageText(parsed));
  if (found.size === 0) {
    return [true];
  }
  const words = [...found.keys()].join('、');
  return [false, `禁止語が含まれています: ${words}。仕様として正しい記述に書き換えるか削除してください`];
};

const stripCodeSpansAndUrls = (text) =>
  text
    .replace(/(?<!`)(`+)(?!`)[\s\S]*?(?<!`)\1(?!`)/g, (span) => ' '.repeat(span.length))
    .replace(/https?:\/\/\S+/g, (url) => ' '.repeat(url.length));

const noParensRule = (parsed) => {
  if (!config.commitlint.noParens) {
    return [true];
  }
  const text = stripCodeSpansAndUrls(messageText(parsed));
  if (/[()（）]/.test(text)) {
    return [false, 'カッコは書けません。補足はカッコを使わず本文に統合するか、文を分割してください'];
  }
  return [true];
};

export default {
  plugins: [
    {
      rules: {
        'nekokari/forbidden-words': forbiddenWordsRule,
        'nekokari/no-parens': noParensRule,
      },
    },
  ],
  rules: {
    'nekokari/forbidden-words': [2, 'always'],
    'nekokari/no-parens': [config.commitlint.noParens ? 2 : 0, 'always'],
  },
};
