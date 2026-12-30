// lint-rules.config.json の読込と検証。設定ファイルが無い場合は既定値を返す。
import { existsSync, readFileSync } from 'node:fs';
import { dirname, join, parse } from 'node:path';

export const DEFAULT_CONFIG = {
  forbiddenWords: {
    enabled: true,
    extra: [],
    include: ['*.md', '*.php', '*.ts', '*.tsx', '*.js', '*.jsx', '*.mjs', '*.cjs', '*.css', '*.yml', '*.yaml', '*.sh', '*.tf', '*.tpl'],
    exclude: ['lint-rules.config.json', '.coderabbit.yaml'],
  },
  cp932: {
    enabled: true,
    allowedChars: '',
    allowedCodePointRanges: [],
    include: ['*.php', '*.ts', '*.tsx', '*.js', '*.jsx', '*.md'],
    exclude: [],
  },
  commitlint: {
    forbiddenWords: true,
    ignoreWords: [],
    noParens: false,
  },
  markdown: {
    enabled: true,
    fileSizeCheck: {
      enabled: true,
      maxChars: 10000,
      agentsMaxLines: 150,
      exclude: ['vendor/**', 'node_modules/**', '.agents/**'],
    },
  },
  guards: {
    suppressions: {
      enabled: false,
      patterns: [],
      include: ['*.js', '*.jsx', '*.ts', '*.tsx', '*.mjs', '*.cjs'],
      exclude: [],
    },
    fileNames: {
      enabled: false,
      patterns: [],
      include: ['*.js', '*.jsx', '*.ts', '*.tsx', '*.mjs', '*.cjs'],
      exclude: [],
    },
  },
};

const SCHEMA = {
  forbiddenWords: { enabled: 'boolean', extra: 'stringArray', include: 'stringArray', exclude: 'stringArray' },
  cp932: {
    enabled: 'boolean',
    allowedChars: 'string',
    allowedCodePointRanges: 'codePointRanges',
    include: 'stringArray',
    exclude: 'stringArray',
  },
  commitlint: { forbiddenWords: 'boolean', ignoreWords: 'stringArray', noParens: 'boolean' },
  markdown: { enabled: 'boolean', fileSizeCheck: 'object' },
  guards: { suppressions: 'object', fileNames: 'object' },
};

const GUARDS_SECTION_SCHEMA = {
  enabled: 'boolean',
  patterns: 'stringArray',
  include: 'stringArray',
  exclude: 'stringArray',
};

const FILE_SIZE_CHECK_SCHEMA = {
  enabled: 'boolean',
  maxChars: 'positiveInteger',
  agentsMaxLines: 'positiveInteger',
  exclude: 'stringArray',
};

export class ConfigError extends Error {
  constructor(message) {
    super(message);
    this.name = 'ConfigError';
    this.exitCode = 2;
  }
}

const fail = (message) => {
  throw new ConfigError(`lint-rules.config.json: ${message}`);
};

const isPlainObject = (value) => typeof value === 'object' && value !== null && !Array.isArray(value);

const checkType = (path, value, type) => {
  if (type === 'boolean' && typeof value !== 'boolean') {
    fail(`${path} は boolean で指定してください`);
  }
  if (type === 'string' && typeof value !== 'string') {
    fail(`${path} は string で指定してください`);
  }
  if (type === 'stringArray' && (!Array.isArray(value) || value.some((item) => typeof item !== 'string'))) {
    fail(`${path} は string の配列で指定してください`);
  }
  if (type === 'positiveInteger' && (!Number.isInteger(value) || value <= 0)) {
    fail(`${path} は正の整数で指定してください`);
  }
  if (type === 'codePointRanges') {
    const valid =
      Array.isArray(value) &&
      value.every(
        (range) =>
          Array.isArray(range) &&
          range.length === 2 &&
          range.every((item) => typeof item === 'string' && /^U\+[0-9A-Fa-f]+$/.test(item)),
      );
    if (!valid) {
      fail(`${path} は [["U+XXXX", "U+YYYY"], ...] 形式で指定してください`);
    }
  }
};

const validateSection = (sectionName, value, schema) => {
  if (value === undefined) {
    return;
  }
  if (!isPlainObject(value)) {
    fail(`${sectionName} はオブジェクトで指定してください`);
  }
  for (const [key, entry] of Object.entries(value)) {
    const type = schema[key];
    if (type === undefined) {
      fail(`未知のキー ${sectionName}.${key} が指定されています`);
    }
    if (type !== 'object') {
      checkType(`${sectionName}.${key}`, entry, type);
    }
  }
};

export const resolveConfig = (raw) => {
  if (!isPlainObject(raw)) {
    fail('ルートはオブジェクトで指定してください');
  }
  for (const key of Object.keys(raw)) {
    if (SCHEMA[key] === undefined) {
      fail(`未知のキー ${key} が指定されています`);
    }
  }
  for (const [section, schema] of Object.entries(SCHEMA)) {
    validateSection(section, raw[section], schema);
  }
  validateSection('markdown.fileSizeCheck', raw.markdown?.fileSizeCheck, FILE_SIZE_CHECK_SCHEMA);
  validateSection('guards.suppressions', raw.guards?.suppressions, GUARDS_SECTION_SCHEMA);
  validateSection('guards.fileNames', raw.guards?.fileNames, GUARDS_SECTION_SCHEMA);

  const config = structuredClone(DEFAULT_CONFIG);
  for (const section of Object.keys(config)) {
    if (raw[section] === undefined) {
      continue;
    }
    if (section === 'markdown') {
      config.markdown.enabled = raw.markdown.enabled ?? config.markdown.enabled;
      if (raw.markdown.fileSizeCheck !== undefined) {
        Object.assign(config.markdown.fileSizeCheck, raw.markdown.fileSizeCheck);
      }
    } else if (section === 'guards') {
      if (raw.guards.suppressions !== undefined) {
        Object.assign(config.guards.suppressions, raw.guards.suppressions);
      }
      if (raw.guards.fileNames !== undefined) {
        Object.assign(config.guards.fileNames, raw.guards.fileNames);
      }
    } else {
      Object.assign(config[section], raw[section]);
    }
  }
  return config;
};

export const findConfigPath = (cwd) => {
  let dir = cwd;
  const root = parse(dir).root;
  while (true) {
    const candidate = join(dir, 'lint-rules.config.json');
    if (existsSync(candidate)) {
      return candidate;
    }
    if (dir === root) {
      return null;
    }
    dir = dirname(dir);
  }
};

export const loadConfig = (cwd = process.cwd()) => {
  const configPath = findConfigPath(cwd);
  if (configPath === null) {
    return structuredClone(DEFAULT_CONFIG);
  }
  let raw;
  try {
    raw = JSON.parse(readFileSync(configPath, 'utf8'));
  } catch (error) {
    fail(`設定ファイルを JSON として読み取れません(${error.message})`);
  }
  return resolveConfig(raw);
};

export const parseCodePointRange = (range) => [parseInt(range[0].slice(2), 16), parseInt(range[1].slice(2), 16)];

const globToRegExp = (pattern) => {
  let body = '';
  let index = 0;
  while (index < pattern.length) {
    if (pattern.startsWith('**/', index)) {
      body += '(?:.*/)?';
      index += 3;
      continue;
    }
    if (pattern.startsWith('**', index)) {
      body += '.*';
      index += 2;
      continue;
    }
    const character = pattern[index];
    body += character === '*' ? '[^/]*' : '.+^${}()|[]\\?'.includes(character) ? `\\${character}` : character;
    index += 1;
  }
  return new RegExp(`^${body}$`);
};

/**
 * リポジトリ相対パスが glob パターン一覧のいずれかに一致するかを判定する。
 * ディレクトリ指定は前方一致とし、両端ワイルドカード指定は中間一致とし、スラッシュを含まないパターンはファイル名一致とし、それ以外は完全一致とする。
 */
export const matchesAnyPattern = (filePath, patterns) => {
  for (const pattern of patterns) {
    if (pattern.endsWith('/**')) {
      const prefix = pattern.slice(0, -3);
      const rest = prefix.startsWith('**/') ? prefix.slice(3) : prefix;
      if (rest.includes('*')) {
        if (filePath === prefix || globToRegExp(pattern).test(filePath) || globToRegExp(prefix).test(filePath)) {
          return true;
        }
      } else if (prefix.startsWith('**/')) {
        const name = prefix.slice(3);
        if (filePath === name || filePath.startsWith(`${name}/`) || filePath.includes(`/${name}/`)) {
          return true;
        }
      } else if (filePath === prefix || filePath.startsWith(`${prefix}/`)) {
        return true;
      }
      continue;
    }
    if (!pattern.includes('/')) {
      const fileName = filePath.split('/').at(-1);
      if (globToRegExp(pattern).test(fileName)) {
        return true;
      }
      continue;
    }
    if (pattern.includes('*') ? globToRegExp(pattern).test(filePath) : pattern === filePath) {
      return true;
    }
  }
  return false;
};
