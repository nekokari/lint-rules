#!/usr/bin/env node
// markdownlint-cli2 のラッパー。実行ファイルと設定を解決してそのまま起動する。
// 設定ファイルがカレントディレクトリにない場合は共通設定を生成して使う。
import { spawnSync } from 'node:child_process';
import { existsSync, writeFileSync } from 'node:fs';
import { dirname, join } from 'node:path';
import { fileURLToPath } from 'node:url';
import { loadConfig } from '../lib/load-config.mjs';

const here = dirname(fileURLToPath(import.meta.url));
const lintRulesRoot = join(here, '..', '..');

const CONFIG_CANDIDATES = [
  '.markdownlint-cli2.jsonc',
  '.markdownlint-cli2.yaml',
  '.markdownlint-cli2.yml',
  '.markdownlint-cli2.json',
  '.markdownlint-cli2.cjs',
  '.markdownlint-cli2.mjs',
];

const findCallerConfig = (cwd) => {
  for (const name of CONFIG_CANDIDATES) {
    const candidate = join(cwd, name);
    if (existsSync(candidate)) {
      return candidate;
    }
  }
  return null;
};

const resolveExecutable = (cwd) => {
  const candidates = [
    join(lintRulesRoot, 'node_modules', '.bin', 'markdownlint-cli2'),
    join(cwd, 'node_modules', '.bin', 'markdownlint-cli2'),
    join(cwd, '.cache', 'lint-rules', 'node_modules', '.bin', 'markdownlint-cli2'),
  ];
  for (const candidate of candidates) {
    if (existsSync(candidate)) {
      return { command: candidate, prefixArgs: [] };
    }
  }
  return { command: 'npx', prefixArgs: ['markdownlint-cli2'] };
};

const generatedConfigPath = () => {
  const ruleFiles = [
    'md-table-integrity-rule.mjs',
    'md-no-soft-wrap-rule.mjs',
    'md-bullet-list-limit-rule.mjs',
    'md-broken-inline-link-rule.mjs',
    'md-no-parens-rule.mjs',
  ];
  const config = {
    config: {
      default: false,
      MD013: { line_length: 80 },
      'table-integrity': true,
      'no-soft-wrap': true,
      'broken-inline-link': true,
      'bullet-list-limit': true,
      'no-parens': true,
    },
    customRules: ruleFiles.map((file) => join(lintRulesRoot, 'js', 'markdownlint', file)),
    globs: ['**/*.md'],
    ignores: ['.cache/**', '**/node_modules/**', '**/vendor/**'],
  };
  const path = join(lintRulesRoot, '.markdownlint-generated.jsonc');
  writeFileSync(path, `${JSON.stringify(config, null, 2)}\n`, 'utf8');
  return path;
};

const main = () => {
  const cwd = process.cwd();
  const config = loadConfig(cwd);
  if (!config.markdown.enabled) {
    return 0;
  }
  const callerConfig = findCallerConfig(cwd);
  const configPath = callerConfig ?? generatedConfigPath();
  const { command, prefixArgs } = resolveExecutable(cwd);
  const args = [...prefixArgs, '--config', configPath, ...process.argv.slice(2)];
  const result = spawnSync(command, args, { cwd, stdio: 'inherit' });
  if (result.error) {
    console.error(`markdownlint-cli2 を起動できません(${result.error.message})`);
    return 1;
  }
  return result.status ?? 1;
};

process.exit(main());
