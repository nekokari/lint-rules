// 一般ファイルへ渡すスタイル制限のセレクタ集。class へのリテラルと cn へのリテラルと tv の配置を縛る。
// *.style.ts の値 export を縛るセレクタは適用範囲がそのファイルだけのため、別の配列に置く。

export const styleRestrictedSyntax = [
  {
    message:
      'インライン style 属性は使用できません。*.style.ts の tv slots と定義済みトークンを使用してください。',
    selector: 'JSXAttribute[name.name="style"]',
  },
  {
    message:
      'style.slot({ class }) に Tailwind 文字列を渡してはいけない（可変値のみ許可）。*.style.ts 側の variants で定義する。',
    selector:
      'JSXAttribute[name.name="className"] CallExpression > ObjectExpression > Property:matches([key.name="class"][value.type=/^(Literal|TemplateLiteral)$/], [key.value="class"][value.type=/^(Literal|TemplateLiteral)$/])',
  },
  {
    message:
      'style.slot({ class }) に Tailwind 文字列を渡してはいけない（可変値のみ許可）。*.style.ts 側の variants で定義する。',
    selector:
      'JSXAttribute[name.name="className"] CallExpression > ObjectExpression > Property:matches([key.name="class"][value.consequent.type=/^(Literal|TemplateLiteral)$/], [key.name="class"][value.alternate.type=/^(Literal|TemplateLiteral)$/], [key.value="class"][value.consequent.type=/^(Literal|TemplateLiteral)$/], [key.value="class"][value.alternate.type=/^(Literal|TemplateLiteral)$/])',
  },
  {
    message:
      "style.slot({ class: '...' }) に Tailwind 文字列を渡してはいけない。",
    selector:
      'CallExpression[callee.type="MemberExpression"]:not(JSXAttribute[name.name="className"] CallExpression) > ObjectExpression > Property:matches([key.name="class"][value.type=/^(Literal|TemplateLiteral)$/], [key.value="class"][value.type=/^(Literal|TemplateLiteral)$/])',
  },
  {
    message:
      "style.slot({ class: '...' }) に Tailwind 文字列を渡してはいけない。",
    selector:
      'CallExpression[callee.type="MemberExpression"]:not(JSXAttribute[name.name="className"] CallExpression) > ObjectExpression > Property:matches([key.name="class"][value.consequent.type=/^(Literal|TemplateLiteral)$/], [key.name="class"][value.alternate.type=/^(Literal|TemplateLiteral)$/], [key.value="class"][value.consequent.type=/^(Literal|TemplateLiteral)$/], [key.value="class"][value.alternate.type=/^(Literal|TemplateLiteral)$/])',
  },
  {
    message: 'cn() / clsx() / twMerge() に Tailwind 文字列を渡してはいけない。',
    selector: 'CallExpression[callee.name=/^(cn|clsx|twMerge)$/] Literal',
  },
  {
    message: 'cn() / clsx() / twMerge() に Tailwind 文字列を渡してはいけない。',
    selector:
      'CallExpression[callee.name=/^(cn|clsx|twMerge)$/] TemplateLiteral',
  },
  {
    message: 'tv() / cva() は *.style.ts にだけ書いてよい。',
    selector: 'CallExpression[callee.name=/^(tv|cva)$/]',
  },
];

export const styleFileExportRestrictedSyntax = [
  {
    message:
      '*.style.ts の値 export は tv() の戻り値だけにする。素の文字列・オブジェクト・関数は export せず、利用する ts へ分離する。',
    selector:
      'ExportNamedDeclaration > VariableDeclaration > VariableDeclarator:not(:matches([init.callee.name="tv"], [init.type="TSAsExpression"][init.expression.callee.name="tv"], [init.type="TSTypeAssertion"][init.expression.callee.name="tv"], [init.type="TSSatisfiesExpression"][init.expression.callee.name="tv"]))',
  },
];
