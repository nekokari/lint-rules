# lint-rules

PHPStan ルールと markdownlint カスタムルールと ESLint プラグインと commitlint 共通設定と禁止語・CP932・Markdown サイズ・guards の CLI を提供する公開パッケージである。

## 提供するルール

- PHPStan ルールと属性 Visitor と部分解析設定と共通ヘルパーを `php/extensions` の NEON プリセットで提供する。
- markdownlint のカスタムルールを提供する。ルール名は短い名前と `md-` 接頭辞の両方で設定できる。
- ESLint プラグインを提供する。コメントの規約と `className` の形を検査する。
- commitlint の共通設定を提供する。形式ルールは持たず、禁止語検査とカッコ禁止の検査だけを登録する。
- 禁止語検査と CP932 検査と Markdown サイズ検査と guards 検査の CLI および共通 Git フック `hooks/pre-commit.sh`・`hooks/commit-msg.sh` を同梱する。

## バージョンと更新方針

バージョンはタグ `v0.0.1` の形式で管理する。各リポジトリは必要なときに `composer update` と `npm update` を実行して取り込み、取り込みのタイミングを選ぶ。

## Composer への導入

Packagist への登録は行っていないため、利用元の `composer.json` へ公開 VCS リポジトリとして参照先を追加する。

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/nekokari/lint-rules" }
  ],
  "require-dev": {
    "nekokari/lint-rules": "^0.0"
  }
}
```

`composer update nekokari/lint-rules` で `vendor/nekokari/lint-rules` へ導入され自動オートロードされる。Laravel・Carbon・OpenAPI 系ルールを使う際は `composer.json` の `suggest` 対象を利用元で導入する。

## PHPStan への登録

`phpstan.neon` の `includes` へ使うプリセットを列挙する。プリセット間でサービスは重複しない。

pre-commit の部分解析は利用元の `phpstan.neon` と `phpstan-partial-run.neon` を別ファイルで `includes` に並べて `method.unused`・`property.unused`・`constant.unused` を除外する。

```neon
includes:
    - vendor/nekokari/lint-rules/php/extensions/comment-rules.neon
    - vendor/nekokari/lint-rules/php/extensions/migration-no-down.neon
    - vendor/nekokari/lint-rules/php/extensions/coding-conventions.neon
    - vendor/nekokari/lint-rules/php/extensions/migration-rules.neon
    - vendor/nekokari/lint-rules/php/extensions/architecture-rules.neon
    - vendor/nekokari/lint-rules/php/extensions/openapi-rules.neon
```

提供する PHPStan ルールは `php/extensions` 配下の各プリセット NEON ファイルに定義されている。

| プリセット | 概要 |
| --- | --- |
| `comment-rules.neon` | DocBlock・長さ・カッコ・連続・文末のコメント規約 |
| `migration-no-down.neon` | マイグレーションの `down` 禁止 |
| `coding-conventions.neon` | 記述・言語・PSR-4・テスト規約と `AttributeContextVisitor` |
| `migration-rules.neon` | マイグレーションのコンテナ・データ操作・列型・時刻列の規約 |
| `architecture-rules.neon` | DB 分離・層責務・Model・Data のアーキテクチャ規約 |
| `openapi-rules.neon` | OpenAPI 属性の契約と日本語テキストの規約 |
| `phpstan-partial-run.neon` | 部分解析の未使用誤検出の除外設定 |

各ルールのパラメータは `parameters.lintRules` で上書きできる。キー・型・既定値は各プリセット NEON の `parametersSchema` と `parameters` を正とする。リストを置換する場合は末尾へ `!` を付けた `excludedPaths!` を使う。

```neon
parameters:
    lintRules:
        excludedPaths!: ['/build/', '/vendor/']
        maxDocBlockTextLength: 80
```

## JavaScript への導入

利用元の `package.json` の `devDependencies` へ次を指定し、`npm install` または `pnpm install` を実行する。`semver:` 付きの指定では `npm update` で範囲内の新しい版へ移動でき、固定したい場合はタグを直接指定する。

```json
{
  "devDependencies": {
    "@nekokari/lint-rules": "github:nekokari/lint-rules#semver:^0.0.1"
  }
}
```

### markdownlint

`.markdownlint-cli2.jsonc` の `customRules` へパッケージ内ファイルのパスを書く。設定名には短い名前と `md-` 接頭辞の名前の両方が使える。

行長は組み込みの `MD013` を併用する。`strict: true` では空白を含まない日本語の行にも `line_length` の上限を適用する。

```json
{
  "config": {
    "default": false,
    "no-parens": true,
    "md-no-soft-wrap": true,
    "bullet-list-limit": true,
    "broken-inline-link": true,
    "table-integrity": true,
    "MD013": { "line_length": 160, "strict": true, "code_blocks": false, "tables": false, "heading_line_length": 160 }
  },
  "customRules": [
    "./node_modules/@nekokari/lint-rules/js/markdownlint/md-no-parens-rule.mjs",
    "./node_modules/@nekokari/lint-rules/js/markdownlint/md-no-soft-wrap-rule.mjs",
    "./node_modules/@nekokari/lint-rules/js/markdownlint/md-bullet-list-limit-rule.mjs",
    "./node_modules/@nekokari/lint-rules/js/markdownlint/md-broken-inline-link-rule.mjs",
    "./node_modules/@nekokari/lint-rules/js/markdownlint/md-table-integrity-rule.mjs"
  ]
}
```

### ESLint

flat config でプラグインを登録する。`comment-no-parens` のオプションは `allowCodeSpans` と `allowUrls` と `allowDirectives` であり、既定値は順に `false` と `false` と `true` である。

`allowDirectives` が `true` の間はディレクティブ行と JSDoc の型記法の中のカッコを許可する。

コメント行の長さと連続する行コメントの文末と JSDoc の説明文の文末と長さを検査するルールを提供する。最大長は `maxLength` オプションで変えられる。`className` へ渡せる値の形は `restricted-class-name` が制限する。

```js
import lintRules, {
  styleFileExportRestrictedSyntax,
  styleRestrictedSyntax,
} from '@nekokari/lint-rules/eslint';

const localSelectors = [
  {
    message: 'リポジトリ固有の制限をここへ書く。',
    selector: 'JSXOpeningElement[name.name="h1"]',
  },
];

export default [
  {
    files: ['src/**/*.{ts,tsx}'],
    ignores: ['**/*.style.ts'],
    plugins: {
      '@nekokari/lint-rules': lintRules,
    },
    rules: {
      '@nekokari/lint-rules/comment-no-parens': 'error',
      '@nekokari/lint-rules/comment-max-line-length': ['error', { maxLength: 100 }],
      '@nekokari/lint-rules/comment-multi-line-endings': 'error',
      '@nekokari/lint-rules/docblock-line-endings': 'error',
      '@nekokari/lint-rules/docblock-text-length': ['error', { maxLength: 80 }],
      '@nekokari/lint-rules/restricted-class-name': 'error',
      'no-restricted-syntax': ['error', ...styleRestrictedSyntax, ...localSelectors],
    },
  },
  {
    files: ['**/*.style.ts'],
    rules: {
      'no-restricted-syntax': ['error', ...styleFileExportRestrictedSyntax],
    },
  },
];
```

`styleRestrictedSyntax` は一般ファイル向けである。`tv()` と `cva()` は `*.style.ts` にだけ書ける制限を含むため、この配列を渡すブロックでは `**/*.style.ts` を `ignores` で対象外にする。

`*.style.ts` の値 export の制限は `styleFileExportRestrictedSyntax` として同じエントリから読み込める。`*.style.ts` のブロックでのみ `no-restricted-syntax` へ渡す。

リポジトリ固有のセレクタは利用元の配列に置き、上の例のように結合する。

### lint-rules-guards

`lint-rules-guards` は lint の回避コメントと対象になるファイル名を検査する CLI である。`--staged` を付けると Git インデックスの内容を検査し、付けない場合は追跡ファイルを検査する。設定は `lint-rules.config.json` の `guards` へ書く。

```json
{
  "guards": {
    "suppressions": {
      "enabled": true,
      "patterns": ["biome-ignore|eslint-disable|react-doctor-disable"],
      "exclude": ["src/generated/**"]
    },
    "fileNames": {
      "enabled": true,
      "patterns": ["Regression\\.(test|spec)\\."]
    }
  }
}
```

`node_modules/.bin/lint-rules-guards --staged` のように実行する。`guards.fileNames` の `patterns` はリポジトリ相対パスではなくファイルの基本名へ適用する。

`enabled` が `true` で `patterns` が空なら設定エラーとして終了コード `2` で終わる。違反は `guards.suppressions` と `guards.fileNames` の別が分かる形で標準エラーへ出し、終了コード `1` で終わる。

### commitlint

利用元の `commitlint.config.mjs` で共通設定を読み込んでそのまま使う。

共通設定は既定で形式の強制なしで禁止語検査が有効である。利用元の `lint-rules.config.json` の `forbiddenWords.extra` も禁止語検査の対象になる。

カッコの禁止は `commitlint.noParens` を `true` にすると有効になる。

```js
import sharedConfig from '@nekokari/lint-rules/commitlint';

export default sharedConfig;
```

### lint-rules.config.json

リポジトリ固有の設定はルートの `lint-rules.config.json` に書く。

```json
{
  "forbiddenWords": {
    "extra": ["WordPress"],
    "exclude": ["lint-rules.config.json", ".coderabbit.yaml", "docs/generated/**"]
  },
  "cp932": {
    "allowedChars": "―",
    "allowedCodePointRanges": [["U+1F1E6", "U+1F1FF"]]
  },
  "commitlint": {
    "forbiddenWords": true,
    "ignoreWords": [],
    "noParens": false
  },
  "markdown": {
    "fileSizeCheck": {
      "maxChars": 10000,
      "agentsMaxLines": 150
    }
  }
}
```

禁止語のベースパターンはパッケージ内の `rules-base/forbidden-words.json` を正とし、リポジトリ固有の語は `forbiddenWords.extra` へ書く。

設定キーの型と既定値は `js/lib/load-config.mjs` のスキーマ定義と `DEFAULT_CONFIG` を正とする。

## pre-commit への組み込み

初期準備として `composer install` や `npm ci` または `pnpm install` を実行しておく。

利用元の `devDependencies` には、Markdown 検査を行う場合は `markdownlint-cli2` を、コミット文検査を行う場合は `@commitlint/cli` を追加しておく。

フックが実行するコマンドは利用元の `node_modules/.bin` にインストールされたものだけであり、未導入の場合はエラーで終了する。

PHPStan は `vendor/bin/phpstan` と `phpstan.neon` が存在し、かつ staged な `.php` ファイルがある場合に実行する。どちらかのファイルが無いリポジトリでは PHPStan のステップは実行されない。

`.githooks/pre-commit` は共通スクリプトを呼ぶ数行だけにするのが推奨形であり、フロント系リポジトリではパスを `node_modules/@nekokari/lint-rules/hooks/pre-commit.sh` に読み替える。

利用元の固有チェックを併用する場合は `set -e` の下で共通スクリプトを先に呼び、`exec` でプロセスを置換すると後続行が実行されないため `sh` で呼び出して後ろへ固有コマンドを続ける。

```sh
#!/bin/sh
set -e
sh vendor/nekokari/lint-rules/hooks/pre-commit.sh
# 固有チェックを続ける例: vendor/bin/pint --test
```

`.githooks/commit-msg` も共通スクリプトへ引数を渡すだけでよく、パッケージ内蔵設定を使うため利用元に `commitlint.config.mjs` を置く必要はない。利用元ルートに `commitlint.config.mjs` を置いた場合はそちらが優先される。

```sh
#!/bin/sh
set -e
sh vendor/nekokari/lint-rules/hooks/commit-msg.sh "$@"
```

`lefthook.yml` を使うリポジトリでも同じスクリプトを呼び出す。

```yaml
pre-commit:
  commands:
    lint-rules:
      run: sh node_modules/@nekokari/lint-rules/hooks/pre-commit.sh
commit-msg:
  commands:
    commitlint:
      run: sh node_modules/@nekokari/lint-rules/hooks/commit-msg.sh {1}
```

## 開発

- Node テストは `npm test` で実行する。
- PHP の依存導入は `composer update` で行い、静的解析は `vendor/bin/phpstan analyse` で実行する。
- PHP テストは `vendor/bin/phpunit` で実行する。
