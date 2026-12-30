import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { Linter } from 'eslint';
import { parser } from 'typescript-eslint';
import {
  styleFileExportRestrictedSyntax,
  styleRestrictedSyntax,
} from '../eslint/style-restricted-syntax.mjs';

const linter = new Linter({ configType: 'flat' });

const parserConfig = {
  files: ['**/*.{ts,tsx,mjs}'],
  languageOptions: {
    ecmaVersion: 'latest',
    parser,
    parserOptions: { jsx: true, sourceType: 'module' },
    sourceType: 'module',
  },
};

const verifySyntax = (code, selectors, filename) =>
  linter.verify(
    code,
    [
      parserConfig,
      {
        files: ['**/*'],
        rules: { 'no-restricted-syntax': ['error', ...selectors] },
      },
    ],
    filename,
  );

describe('styleRestrictedSyntax', () => {
  it('セレクタとメッセージの組の配列である', () => {
    assert.ok(Array.isArray(styleRestrictedSyntax));
    assert.ok(styleRestrictedSyntax.length > 0);
    for (const entry of styleRestrictedSyntax) {
      assert.equal(typeof entry.selector, 'string');
      assert.equal(typeof entry.message, 'string');
    }
  });

  it('class リテラルと cn へのリテラルと tv の配置とインライン style を検出する', () => {
    const deniedCases = [
      ["<div className={styles.root({ class: 'p-2' })} />", 'Feature.tsx'],
      ["const cls = styles.root({ class: 'p-2' })", 'Feature.ts'],
      ['<div className={styles.root({ class: `p-2` })} />', 'Feature.tsx'],
      ["const value = cn('p-2')", 'Feature.ts'],
      ['const value = cn(`p-2 ${width}`)', 'Feature.ts'],
      ["const styles = tv({ slots: { root: ['flex'] } })", 'Feature.ts'],
      ["const styles = cva({ base: 'flex' })", 'Feature.ts'],
      ["<div style={{ color: 'red' }} />", 'Feature.tsx'],
      ["const cls = styles.root({ 'class': 'p-2' })", 'Feature.ts'],
      [
        "const cls = styles.root({ class: active ? 'p-2' : className })",
        'Feature.ts',
      ],
      [
        "<div className={styles.root({ 'class': active ? 'p-2' : className })} />",
        'Feature.tsx',
      ],
      [
        'const cls = styles.root({ class: active ? `p-2` : \'p-3\' })',
        'Feature.ts',
      ],
    ];
    for (const [code, filename] of deniedCases) {
      const messages = verifySyntax(code, styleRestrictedSyntax, filename);
      assert.equal(messages.length, 1, code);
      assert.equal(messages[0].ruleId, 'no-restricted-syntax');
    }
  });

  it('変数で渡す class と slot 呼び出しと通常の部品は通過する', () => {
    const allowedCases = [
      ['<div className={styles.root({ class: className })} />', 'Feature.tsx'],
      [
        "<div className={style.root({ align: align ?? 'left' })} />",
        'Feature.tsx',
      ],
      ['<div className={styles.root()} />', 'Feature.tsx'],
      ["const cls = styles.root({ 'class': className })", 'Feature.ts'],
      [
        'const cls = styles.root({ class: active ? className : undefined })',
        'Feature.ts',
      ],
      ['const value = cn(className)', 'Feature.ts'],
      ["<PageHeader title={'タイトル'} />", 'Feature.tsx'],
    ];
    for (const [code, filename] of allowedCases) {
      assert.deepEqual(
        verifySyntax(code, styleRestrictedSyntax, filename),
        [],
        code,
      );
    }
  });
});

describe('styleFileExportRestrictedSyntax', () => {
  it('*.style.ts の値 export は tv の戻り値だけを許す', () => {
    const deniedCases = [
      "export const styles = 'flex'",
      'export const styles = { root: \'flex\' }',
      'export const calc = () => 1',
      "export const value = 'flex' as string",
      "export const styles = defineStyles({ root: 'flex' })",
    ];
    for (const code of deniedCases) {
      const messages = verifySyntax(
        code,
        styleFileExportRestrictedSyntax,
        'Foo.style.ts',
      );
      assert.ok(messages.length > 0, code);
    }

    const allowedCases = [
      "export const styles = tv({ slots: { root: 'flex' } })",
      "export const styles = tv({ slots: { root: 'flex' } }) as Styles",
      "export const styles = tv({ slots: { root: 'flex' } }) satisfies Styles",
      "export const styles = (<Styles>tv({ slots: { root: 'flex' } }))",
      'export type Styles = { root: string }',
      'export interface Styles { root: string }',
    ];
    for (const code of allowedCases) {
      assert.deepEqual(
        verifySyntax(code, styleFileExportRestrictedSyntax, 'Foo.style.ts'),
        [],
        code,
      );
    }
  });
});
