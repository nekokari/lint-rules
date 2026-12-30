import { describe, it } from 'node:test';
import { RuleTester } from 'eslint';
import { parser } from 'typescript-eslint';
import enforceClassGroups from '../eslint/enforce-class-groups.mjs';

// RuleTester のテスト登録を node:test に繋ぐ。
RuleTester.describe = describe;
RuleTester.it = it;
RuleTester.itOnly = it.only;

const ruleTester = new RuleTester({
  languageOptions: {
    ecmaVersion: 'latest',
    parser,
    sourceType: 'module',
  },
});

// spacingAny とメディア系プレフィックスの追加指定で実行するケース群である。
const spacingOptions = [
  { spacingAny: true, extraMediaVariantPrefixes: ['3xl', 'tablet'] },
];

// 単一カテゴリで 80 字を超えるトークン列。p-1 を 21 連ねた長さ 83 の文字列
const LONG_SPACING_TOKENS = Array.from({ length: 21 }, () => 'p-1');
const LONG_SPACING_LINE = LONG_SPACING_TOKENS.slice(0, 20).join(' ');

/** ちょうど80字のクラス文字列 */
const EXACTLY_80_CHARS = `flex ${'a'.repeat(41)} ${'b'.repeat(33)}`;

describe('tv/enforce-class-groups rule', () => {
  ruleTester.run('tv/enforce-class-groups', enforceClassGroups, {
    invalid: [
      {
        // 80 字超の単一文字列は 8 カテゴリ固定順の配列へ autofix される
        code: `const style = tv({ slots: { root: 'z-50 flex w-10 h-10 p-2 m-2 bg-red-500 text-sm rounded-md transition-opacity hover:bg-red-600' } })`,
        errors: [{ messageId: 'long' }],
        output: [
          'const style = tv({ slots: { root: [',
          "  'z-50 flex',",
          "  'w-10 h-10',",
          "  'p-2 m-2',",
          "  'bg-red-500 rounded-md',",
          "  'text-sm',",
          "  'transition-opacity',",
          "  'hover:bg-red-600',",
          '] } })',
        ].join('\n'),
      },
      {
        // カテゴリ順が崩れた配列は固定順へ autofix される
        code: `const style = tv({ slots: { root: ['text-sm', 'flex', 'p-2'] } })`,
        errors: [{ messageId: 'grouped' }],
        output: `const style = tv({ slots: { root: ['flex', 'p-2', 'text-sm'] } })`,
      },
      {
        // 単一カテゴリでも 80 字を超えたら同カテゴリ内で 80 字折り返しする
        code: `const style = tv({ slots: { root: '${LONG_SPACING_TOKENS.join(' ')}' } })`,
        errors: [{ messageId: 'long' }],
        output: [
          'const style = tv({ slots: { root: [',
          `  '${LONG_SPACING_LINE}',`,
          "  'p-1',",
          '] } })',
        ].join('\n'),
      },
      {
        // variant プレフィックスは状態系・属性系・メディア系の順で独立グループ化する
        code: `const style = tv({ slots: { root: ['md:flex', 'flex', 'hover:flex', 'data-[active=true]:flex'] } })`,
        errors: [{ messageId: 'grouped' }],
        output: `const style = tv({ slots: { root: ['flex', 'hover:flex', 'data-[active=true]:flex', 'md:flex'] } })`,
      },
      {
        // 単一引用符を含む任意値の要素は Biome の選択に従い二重引用符になる
        code: `const style = tv({ slots: { root: ["content-['*']", 'flex'] } })`,
        errors: [{ messageId: 'grouped' }],
        output: `const style = tv({ slots: { root: ['flex', "content-['*']"] } })`,
      },
      {
        // 配列内にコメントがある場合は設計意図を消さないため報告のみで修正しない
        code: [
          'const style = tv({',
          '  slots: {',
          '    root: [',
          '      // コメント付きの要素',
          "      'text-sm',",
          "      'flex',",
          '    ],',
          '  },',
          '})',
        ].join('\n'),
        errors: [{ messageId: 'groupedWithComments' }],
      },
    ],
    valid: [
      {
        // 80 字以下の単一文字列は順序問わず許容する
        code: `const style = tv({ slots: { root: 'p-2 text-sm flex' } })`,
      },
      {
        // カテゴリ順に整列済みの配列は報告しない
        code: `const style = tv({ slots: { root: ['flex', 'p-2', 'text-sm'] } })`,
      },
      {
        // 単一引用符を含む任意セレクタを含む整列済み配列は報告しない
        code: `const style = tv({ slots: { root: ['flex', "[&_svg:not([class*='size-'])]:size-4"] } })`,
      },
      {
        // defaultVariants の値はクラス値ではないため対象外
        code: `const style = tv({ slots: { root: ['flex'] }, variants: { tone: { primary: { root: ['p-2'] } } }, defaultVariants: { tone: 'p-2 text-sm' } })`,
      },
      {
        // compoundVariants の class・className は整列済みなら報告しない
        code: `const style = tv({ slots: { root: ['flex'] }, compoundVariants: [{ tone: 'primary', class: ['flex', 'p-2'] }] })`,
      },
      {
        // variants 配下の slot 値も整列済みなら報告しない
        code: `const style = tv({ variants: { tone: { primary: { root: ['flex', 'p-2'] } } } })`,
      },
    ],
  })
})

describe('enforce-class-groups with spacingAny options', () => {
ruleTester.run('enforce-class-groups', enforceClassGroups, {
  invalid: [
    {
      code: [
        'export const styles = tv({',
        '  slots: {',
        "    root: 'flex items-center justify-center gap-sm rounded-md border px-lg py-sm text-md font-semibold outline-focus transition-colors',",
        '  },',
        '})',
      ].join('\n'),
      options: spacingOptions,
      errors: [{ messageId: 'long' }],
      output: [
        'export const styles = tv({',
        '  slots: {',
        '    root: [',
        "      'flex items-center justify-center',",
        "      'gap-sm px-lg py-sm',",
        "      'rounded-md border outline-focus',",
        "      'text-md font-semibold',",
        "      'transition-colors',",
        '    ],',
        '  },',
        '})',
      ].join('\n'),
    },
    {
      code: [
        'export const styles = tv({',
        '  slots: {',
        "    root: ['w-full p-md', 'flex'],",
        '  },',
        '})',
      ].join('\n'),
      options: spacingOptions,
      errors: [{ messageId: 'grouped' }],
      output: [
        'export const styles = tv({',
        '  slots: {',
        "    root: ['flex', 'w-full', 'p-md'],",
        '  },',
        '})',
      ].join('\n'),
    },
    {
      // 80 字超の単一カテゴリは同一カテゴリ内で 80 字以内へ連続分割する
      code: [
        'export const styles = tv({',
        '  variants: {',
        '    tone: {',
        '      primary: {',
        "        root: 'tablet:px-2xl tablet:py-2xl tablet:w-full tablet:h-full tablet:flex tablet:flex-col tablet:items-center',",
        '      },',
        '    },',
        '  },',
        '})',
      ].join('\n'),
      options: spacingOptions,
      errors: [{ messageId: 'long' }],
      output: [
        'export const styles = tv({',
        '  variants: {',
        '    tone: {',
        '      primary: {',
        '        root: [',
        "          'tablet:px-2xl tablet:py-2xl tablet:w-full tablet:h-full tablet:flex',",
        "          'tablet:flex-col tablet:items-center',",
        '        ],',
        '      },',
        '    },',
        '  },',
        '})',
      ].join('\n'),
    },
    {
      // variant はプレフィックスごとの独立グループへ分離し、辞書順で並べる
      code: [
        'export const styles = tv({',
        '  slots: {',
        "    root: 'hover:outline-2 hover:outline-offset-2 focus-visible:outline-2 focus-visible:outline-offset-2 transition-colors',",
        '  },',
        '})',
      ].join('\n'),
      options: spacingOptions,
      errors: [{ messageId: 'long' }],
      output: [
        'export const styles = tv({',
        '  slots: {',
        '    root: [',
        "      'transition-colors',",
        "      'focus-visible:outline-2 focus-visible:outline-offset-2',",
        "      'hover:outline-2 hover:outline-offset-2',",
        '    ],',
        '  },',
        '})',
      ].join('\n'),
    },
    {
      // compoundVariants の class の slot マップも対象
      code: [
        'export const styles = tv({',
        '  compoundVariants: [{',
        '    class: {',
        "      tableBodyCell: 'pl-xl pr-xl pt-xl pb-xl mx-xl my-xl ms-xl me-xl mt-xl mr-xl mb-xl ml-xl px-xl py-xl',",
        '    },',
        '  }],',
        '})',
      ].join('\n'),
      options: spacingOptions,
      errors: [{ messageId: 'long' }],
      output: [
        'export const styles = tv({',
        '  compoundVariants: [{',
        '    class: {',
        '      tableBodyCell: [',
        "        'pl-xl pr-xl pt-xl pb-xl mx-xl my-xl ms-xl me-xl mt-xl mr-xl mb-xl ml-xl px-xl',",
        "        'py-xl',",
        '      ],',
        '    },',
        '  }],',
        '})',
      ].join('\n'),
    },
    {
      // コメント付きの崩れた配列は自動修正せず報告だけする
      code: [
        'export const styles = tv({',
        '  slots: {',
        '    root: [',
        '      // 背景を先に固定する',
        "      'bg-card',",
        "      'flex',",
        '    ],',
        '  },',
        '})',
      ].join('\n'),
      options: spacingOptions,
      errors: [{ messageId: 'groupedWithComments' }],
    },
  ],
  valid: [
    // 短い単一文字列はそのまま許容する
    { code: "tv({ slots: { root: 'flex items-center gap-sm' } })", options: spacingOptions },
    { code: "tv({ slots: { root: 'reservation-scrollbar-none' } })", options: spacingOptions },
    // 80 字ちょうどの単一文字列
    { code: [
      'export const styles = tv({',
      '  slots: {',
      `    root: '${EXACTLY_80_CHARS}',`,
      '  },',
      '})',
    ].join('\n'), options: spacingOptions },
    // カテゴリ順に整列済みの配列
    { code: [
      'export const styles = tv({',
      '  slots: {',
      "    root: ['flex items-center', 'gap-sm px-lg py-sm', 'rounded-md border'],",
      '  },',
      '})',
    ].join('\n'), options: spacingOptions },
    // defaultVariants など通常のキーは対象外
    { code: [
      'export const styles = tv({',
      "  defaultVariants: { tone: 'primary' },",
      "  slots: { root: 'flex' },",
      '})',
    ].join('\n'), options: spacingOptions },
    // variants は状態系の辞書順で並ぶ
    { code: [
      'export const styles = tv({',
      '  slots: {',
      "    root: ['flex', 'active:flex', 'disabled:flex', 'hover:flex'],",
      '  },',
      '})',
    ].join('\n'), options: spacingOptions },
    // 状態系 → 属性系 → メディア・ブレークポイント系の固定順
    { code: [
      'export const styles = tv({',
      '  slots: {',
      '    root: [',
      "      'hover:flex',",
      "      'data-[state=checked]:flex',",
      "      'data-[state=open]:flex',",
      "      'motion-reduce:flex',",
      "      'tablet:flex',",
      '    ],',
      '  },',
      '})',
    ].join('\n'), options: spacingOptions },
    // コメント付きでもカテゴリ順なら許容する
    { code: [
      'export const styles = tv({',
      '  slots: {',
      '    root: [',
      "      'flex',",
      '      // 幅を先に固定する',
      "      'w-full',",
      '    ],',
      '  },',
      '})',
    ].join('\n'), options: spacingOptions },
    // 解決できないカスタムユーティリティは other の末尾に置く
    { code: [
      'export const styles = tv({',
      '  slots: {',
      "    root: ['flex', 'reservation-scrollbar-none'],",
      '  },',
      '})',
    ].join('\n'), options: spacingOptions },
    // スプレッド要素を含む配列は自動修正対象外
    { code: "tv({ slots: { root: ['flex', ...extraClasses] } })", options: spacingOptions },
    // 静的なテンプレート文字列も短ければ許容する
    { code: 'tv({ slots: { root: `flex items-center` } })', options: spacingOptions },
  ],
})
});

describe('enforce-class-groups static values and token order', () => {
  ruleTester.run('enforce-class-groups static values', enforceClassGroups, {
    invalid: [
      {
        // 補間のないテンプレートリテラル要素も文字列と同じように分類して整列する
        code: "const style = tv({ slots: { root: [`text-sm`, 'flex'] } })",
        errors: [{ messageId: 'grouped' }],
        output: "const style = tv({ slots: { root: ['flex', 'text-sm'] } })",
      },
      {
        // 修飾子の並びだけが異なる競合トークンがある箇所は報告だけして autofix しない
        code: "const style = tv({ base: ['hover:focus:p-2', 'focus:hover:p-4'] })",
        errors: [{ messageId: 'grouped' }],
      },
      {
        // important マーカー付きトークンは分類のときだけマーカーを外し、出力には残す
        code: "const style = tv({ slots: { root: ['bg-red-500', '!p-2'] } })",
        errors: [{ messageId: 'grouped' }],
        output: "const style = tv({ slots: { root: ['!p-2', 'bg-red-500'] } })",
      },
    ],
    valid: [
      {
        // 計算プロパティキーは固定キーと誤認せず、値を整列対象にしない
        code: "const style = tv({ compoundVariants: [{ [className]: ['p-2', 'flex'], class: ['flex'] }] })",
      },
      {
        // 補間を含むテンプレートリテラル要素がある配列は検査対象外にする
        code: "const style = tv({ slots: { root: [`text-${size}`, 'flex'] } })",
      },
    ],
  })
})
