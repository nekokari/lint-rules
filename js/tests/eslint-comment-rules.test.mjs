import assert from 'node:assert/strict';
import { describe, it } from 'node:test';
import { Linter } from 'eslint';
import { parser } from 'typescript-eslint';
import plugin from '../eslint/index.mjs';

const linter = new Linter();

const verify = (code, ruleKey, ruleOptions) =>
  linter.verify(
    code,
    [
      {
        files: ['**/*.ts'],
        languageOptions: {
          ecmaVersion: 'latest',
          parser,
          sourceType: 'module',
        },
        plugins: { '@nekokari/lint-rules': plugin },
        rules: {
          [`@nekokari/lint-rules/${ruleKey}`]:
            ruleOptions === undefined ? 'error' : ['error', ruleOptions],
        },
      },
    ],
    { filename: 'test.ts' },
  );

const assertLines = (messages, expectedLines, expectedMessageId) => {
  assert.deepEqual(
    messages.map((message) => message.line),
    expectedLines,
  );
  assert.ok(messages.every((message) => message.messageId === expectedMessageId));
};

describe('comment-max-line-length rule', () => {
  const filler = (length) => 'a'.repeat(length);

  it('120 文字を超えるコメント行を検出する', () => {
    const first = verify(
      [`// ${filler(118)}`, 'const value = 1'].join('\n'),
      'comment-max-line-length',
    );
    assertLines(first, [1], 'tooLong');
    assert.equal(
      first[0].message,
      'コメント行は 120 文字以内にしてください。長い文は文を分割してください',
    );

    assertLines(
      verify(
        ['/*', ` * ${filler(118)}`, ' */'].join('\n'),
        'comment-max-line-length',
      ),
      [2],
      'tooLong',
    );

    assertLines(
      verify(
        `/* ${filler(58)} */ /* ${filler(58)} */`,
        'comment-max-line-length',
      ),
      [1],
      'tooLong',
    );
  });

  it('120 文字以内のコメント行と長いコード行は通過する', () => {
    assert.equal(
      verify(
        [`// ${filler(117)}`, 'const value = 1'].join('\n'),
        'comment-max-line-length',
      ).length,
      0,
    );
    assert.equal(
      verify(
        ['/*', ` * ${filler(117)}`, ' */'].join('\n'),
        'comment-max-line-length',
      ).length,
      0,
    );
    assert.equal(
      verify(`const value = '${filler(200)}'`, 'comment-max-line-length').length,
      0,
    );
  });

  it('maxLength オプションで最大長を変えられる', () => {
    const messages = verify(
      `// ${filler(8)}`,
      'comment-max-line-length',
      { maxLength: 10 },
    );
    assertLines(messages, [1], 'tooLong');
    assert.equal(
      messages[0].message,
      'コメント行は 10 文字以内にしてください。長い文は文を分割してください',
    );
    assert.equal(
      verify(`// ${filler(7)}`, 'comment-max-line-length', { maxLength: 10 })
        .length,
      0,
    );
  });
});

describe('comment-multi-line-endings rule', () => {
  it('2 行以上連続する行コメントの文末なしの行を検出する', () => {
    assertLines(
      verify(
        [
          '// 1 行目は終わらない',
          '// 2 行目も終わらない',
          'const value = 1',
        ].join('\n'),
        'comment-multi-line-endings',
      ),
      [1, 2],
      'missingSentenceEnd',
    );
    assertLines(
      verify(
        [
          '// 1 行目は句点で終わる。',
          '// 2 行目は終わらない',
          'const value = 1',
        ].join('\n'),
        'comment-multi-line-endings',
      ),
      [2],
      'missingSentenceEnd',
    );
  });

  it('句点で終わる連続行コメントと分断されたコメントは通過する', () => {
    const validCodes = [
      ['// 1 行目は句点で終わる。', '// 2 行目も句点で終わる。', 'const value = 1'],
      ['// 1 行だけの行コメントで終端記号なし', 'const value = 1'],
      ['// 空行で分断された 1 行目', '', '// 空行で分断された 2 行目', 'const value = 1'],
      ['// コード行で分断された 1 行目', 'const value = 1', '// コード行で分断された 2 行目'],
      ['// 1 行目はピリオドで終わる.', '// 2 行目もピリオドで終わる.', 'const value = 1'],
    ];
    for (const lines of validCodes) {
      assert.equal(
        verify(lines.join('\n'), 'comment-multi-line-endings').length,
        0,
        lines.join('\n'),
      );
    }
  });
});

describe('docblock-line-endings rule', () => {
  it('複数行 JSDoc の説明文で文末なしの行を検出する', () => {
    const cases = [
      {
        code: [
          '/**',
          ' * 説明の 1 文目がこの行で',
          ' * 折り返して終わっている',
          ' */',
          'class Value {}',
        ].join('\n'),
        lines: [2, 3],
      },
      {
        code: [
          '/**',
          ' * 1 行目は句点で終わる。',
          ' * 2 行目は文の途中で折り返し',
          ' * @param value パラメータの',
          ' * 継続行もタグ行以降なので対象外',
          ' */',
          'function fn(value) {}',
        ].join('\n'),
        lines: [3],
      },
      {
        code: [
          '/**',
          ' * 一覧ページの描画を担う。データ取得は',
          ' * loader が担う',
          ' */',
          'const Page = () => null',
        ].join('\n'),
        lines: [2, 3],
      },
      {
        code: [
          '/**',
          ' * 体言止めの 1 行目',
          ' * 2 行目も体言止めで終わる',
          ' */',
          'const Card = () => null',
        ].join('\n'),
        lines: [2, 3],
      },
      {
        code: [
          'class Store {',
          '  /**',
          '   * 状態をリセットする。',
          '   * 内部キャッシュも破棄する',
          '   */',
          '  reset() {}',
          '}',
        ].join('\n'),
        lines: [4],
      },
      {
        code: [
          '/**',
          ' * エクスポートされた interface の説明 1 行目',
          ' * 2 行目も文の途中で折り返している',
          ' */',
          'export interface I { a: string }',
        ].join('\n'),
        lines: [2, 3],
      },
      {
        code: [
          '/**',
          ' * 浮遊 DocBlock も対象である。この行は',
          ' * 文の途中で折り返している',
          ' */',
          'const value = 1',
        ].join('\n'),
        lines: [2, 3],
      },
      {
        code: [
          '/**',
          ' * 値を固定する const の docblock も複数行なら対象。この行は',
          ' * 文の途中で折り返している',
          ' */',
          'const value = { a: 1 }',
        ].join('\n'),
        lines: [2, 3],
      },
      {
        code: [
          '/**',
          ' * 型エイリアスも複数行なら対象。この行は',
          ' * 文の途中で折り返している',
          ' */',
          'type Props = { a: 1 }',
        ].join('\n'),
        lines: [2, 3],
      },
      {
        code: [
          'interface I {',
          '  /**',
          '   * interface メンバーの docblock も複数行なら対象。この行は',
          '   * 文の途中で折り返している',
          '   */',
          '  a: string',
          '}',
        ].join('\n'),
        lines: [3, 4],
      },
    ];
    for (const { code, lines } of cases) {
      assertLines(
        verify(code, 'docblock-line-endings'),
        lines,
        'missingSentenceEnd',
      );
    }
  });

  it('単一行の説明文と句点で終わる複数行の説明文は通過する', () => {
    const validCodes = [
      '/** 単一行の説明。 */\nconst value = 1',
      '/** 単一行のラベルは句点なしで適合する */\nconst value = 1',
      [
        '/**',
        ' * 説明文が 1 行だけの docblock もラベルとして句点なしで適合する',
        ' */',
        'const Card = () => null',
      ].join('\n'),
      [
        '/**',
        ' * 複数行の説明 1 行目。',
        ' * 複数行の説明 2 行目。',
        ' */',
        'const Card = () => null',
      ].join('\n'),
      [
        '/**',
        ' * 関数の説明 1 行目。',
        ' * 関数の説明 2 行目。',
        ' */',
        'function fn() {}',
      ].join('\n'),
      [
        '/**',
        ' * 段落 1 の説明。',
        ' *',
        ' * 段落 2 の説明。空行は skip される。',
        ' */',
        'const Card = () => null',
      ].join('\n'),
      '/** ASCII のピリオドで終える説明。 */\nfunction fn() {}',
      [
        '/**',
        ' * 関数の説明。',
        ' * @param value パラメータの',
        ' * 説明が折り返していてもタグ行以降は対象外',
        ' */',
        'function fn(value) {}',
      ].join('\n'),
      '/** 体言止めの概要。 */\nconst value = 1',
      '/** */\nconst value = 1',
      "const text = '/** 文字列リテラル中はコメントではない。 */'",
    ];
    for (const code of validCodes) {
      assert.equal(verify(code, 'docblock-line-endings').length, 0, code);
    }
  });
});

describe('docblock-text-length rule', () => {
  const text = (length) => 'あ'.repeat(length);

  it('100 文字を超える説明文を検出する', () => {
    const cases = [
      ['/**', ` * ${text(101)}`, ' */', 'const value = 1'].join('\n'),
      [
        '/**',
        ` * ${text(51)}`,
        ` * ${text(50)}`,
        ' */',
        'const value = 1',
      ].join('\n'),
      `/** ${text(101)} */\nconst value = 1`,
    ];
    for (const code of cases) {
      const messages = verify(code, 'docblock-text-length');
      assertLines(messages, [1], 'tooLong');
      assert.equal(
        messages[0].message,
        'JSDoc の説明文は 100 文字以内にしてください。詳細は docs へ、責務が多ければ関数を分割してください',
      );
    }
  });

  it('100 文字以内の説明文とタグ行の長い説明は通過する', () => {
    const validCodes = [
      ['/**', ` * ${text(100)}`, ' */', 'const value = 1'].join('\n'),
      [
        '/**',
        ` * ${text(50)}`,
        ` * ${text(50)}`,
        ' */',
        'const value = 1',
      ].join('\n'),
      [
        '/**',
        ' * 説明。',
        ` * @param value ${text(200)}`,
        ' */',
        'function fn(value) {}',
      ].join('\n'),
      [`/** ${text(100)} */`, 'const value = 1'].join('\n'),
    ];
    for (const code of validCodes) {
      assert.equal(verify(code, 'docblock-text-length').length, 0, code);
    }
  });

  it('maxLength オプションで最大長を変えられる', () => {
    const messages = verify(`/** ${text(11)} */\nconst value = 1`, 'docblock-text-length', {
      maxLength: 10,
    });
    assertLines(messages, [1], 'tooLong');
    assert.equal(
      messages[0].message,
      'JSDoc の説明文は 10 文字以内にしてください。詳細は docs へ、責務が多ければ関数を分割してください',
    );
    assert.equal(
      verify(`/** ${text(10)} */\nconst value = 1`, 'docblock-text-length', {
        maxLength: 10,
      }).length,
      0,
    );
  });
});
