# lint-rules

PHPStan のコメント系ルールと markdownlint のカスタムルールと ESLint プラグインと commitlint 共通設定と禁止語・CP932・Markdown サイズの CLI を提供する公開パッケージリポジトリである。

## 提供するルール

- PHPStan のコメント系ルール6件とマイグレーションの `down` 禁止ルールと共通ヘルパーを `php/extensions` の NEON プリセットで提供する。
- markdownlint のカスタムルール5件を提供する。ルール名は短い名前と `md-` 接頭辞の両方で設定できる。
- ESLint の `comment-no-parens` プラグインを提供する。
- commitlint の共通設定を提供する。形式ルールは持たず、禁止語検査とカッコ禁止の検査だけを登録する。
- 禁止語検査と CP932 検査と Markdown サイズ検査の CLI を `node_modules/.bin` の実行ファイルとして提供する。

## バージョンと更新方針

バージョンはタグ `v1.0.0` の形式で管理する。各リポジトリは必要なときに `composer update` と `npm update` を実行して取り込み、取り込みのタイミングを選ぶ。

## Composer への導入

Packagist への登録は行っていないため、利用元の `composer.json` へ公開 VCS リポジトリとして参照先を追加する。

```json
{
  "repositories": [
    { "type": "vcs", "url": "https://github.com/nekokari/lint-rules" }
  ],
  "require-dev": {
    "nekokari/lint-rules": "^1.0"
  }
}
```

`composer update nekokari/lint-rules` を実行すると `vendor/nekokari/lint-rules` へ入り、`vendor/autoload.php` でクラスが自動オートロードされる。

## PHPStan への登録

`phpstan.neon` の `includes` へ使うプリセットを追加する。`comment-rules.neon` はコメント系6ルールを登録し、`migration-no-down.neon` はマイグレーションの `down` 禁止ルールを登録するため、使う側だけを含める。

```neon
includes:
    - vendor/nekokari/lint-rules/php/extensions/comment-rules.neon
    - vendor/nekokari/lint-rules/php/extensions/migration-no-down.neon
```

設定できる項目は `excludedPaths` と `targetNamespaces` と `requireDocBlockDoc` と `maxDocBlockTextLengthDoc` と `maxDocBlockTextLength` と `noParenthesisDoc` と `noAdjacentDocBlockDoc` と `docBlockSentenceEndDoc` と `migrationPaths` であり、既定値は各プリセットファイルの `parameters.lintRules` に定義されている。

## JavaScript への導入

利用元の `package.json` の `devDependencies` へ次を指定し、`npm install` または `pnpm install` を実行する。`semver:` 付きの指定では `npm update` で範囲内の新しい版へ移動でき、固定したい場合はタグを直接指定する。

```json
{
  "devDependencies": {
    "@nekokari/lint-rules": "github:nekokari/lint-rules#semver:^1.0.0"
  }
}
```

### markdownlint

`.markdownlint-cli2.jsonc` の `customRules` へパッケージ内ファイルのパスを書く。設定名には短い名前と `md-` 接頭辞の名前の両方が使える。

```json
{
  "config": {
    "default": false,
    "no-parens": true,
    "md-no-soft-wrap": true,
    "bullet-list-limit": true,
    "broken-inline-link": true,
    "table-integrity": true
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

flat config でプラグインを登録する。オプションは `allowCodeSpans` と `allowUrls` と `allowDirectives` であり、既定値は順に `false` と `false` と `true` である。`allowDirectives` が `true` の間はディレクティブ行と JSDoc の型記法の中のカッコを許可する。

```js
import lintRules from '@nekokari/lint-rules/eslint';

export default [
  {
    plugins: {
      '@nekokari/lint-rules': lintRules,
    },
    rules: {
      '@nekokari/lint-rules/comment-no-parens': [
        'error',
        { allowCodeSpans: true, allowUrls: true, allowDirectives: true },
      ],
    },
  },
];
```

### commitlint

利用元の `commitlint.config.mjs` で共通設定を読み込んでそのまま使う。共通設定は既定で形式の強制なしで禁止語検査が有効であり、利用元の `lint-rules.config.json` の `forbiddenWords.extra` も禁止語検査の対象になる。カッコの禁止は `commitlint.noParens` を `true` にすると有効になる。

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

| 設定 | 既定値 | 要点 |
| --- | --- | --- |
| `forbiddenWords.enabled` | `true` | 禁止語検査の有効化である。 |
| `forbiddenWords.extra` | `[]` | 共通禁止語へ追加する語と正規表現である。 |
| `forbiddenWords.include` | `["*.md", "*.php", "*.ts", "*.tsx", "*.js", "*.jsx", "*.mjs", "*.cjs", "*.css", "*.yml", "*.yaml", "*.sh", "*.tf", "*.tpl"]` | 禁止語検査の対象である。 |
| `forbiddenWords.exclude` | `["lint-rules.config.json", ".coderabbit.yaml"]` | 禁止語検査の除外である。 |
| `cp932.enabled` | `true` | CP932 文字種検査の有効化である。 |
| `cp932.allowedChars` | `""` | CP932 で表現できないが許容する文字である。 |
| `cp932.allowedCodePointRanges` | `[]` | 許容するコードポイント範囲である。 |
| `cp932.include` | `["*.php", "*.ts", "*.tsx", "*.js", "*.jsx", "*.md"]` | 文字種検査の対象である。 |
| `cp932.exclude` | `[]` | 文字種検査の除外である。 |
| `commitlint.forbiddenWords` | `true` | コミットメッセージへの禁止語適用である。 |
| `commitlint.ignoreWords` | `[]` | コミットメッセージ検査から外す追加語である。 |
| `commitlint.noParens` | `false` | コミットメッセージでのカッコ禁止である。 |
| `markdown.enabled` | `true` | Markdown 検査の有効化である。 |
| `markdown.fileSizeCheck.enabled` | `true` | サイズ検査の有効化である。 |
| `markdown.fileSizeCheck.maxChars` | `10000` | Markdown ファイルの最大文字数である。 |
| `markdown.fileSizeCheck.agentsMaxLines` | `150` | AGENTS.md の最大行数である。 |
| `markdown.fileSizeCheck.exclude` | `["vendor/**", "node_modules/**", ".agents/**"]` | サイズ検査の除外である。 |

## pre-commit への組み込み

初期準備として `composer install` と `npm ci` または `pnpm install` を実行し、`vendor` と `node_modules` を用意する。組み込みの主戦場は pre-commit であり、CI では既存の実行へ拡張として乗せる形にする。

```yaml
pre-commit:
  commands:
    forbidden-words:
      run: node_modules/.bin/lint-rules-forbidden-words --staged
    cp932:
      run: node_modules/.bin/lint-rules-cp932 --staged
    phpstan:
      run: vendor/bin/phpstan analyse
commit-msg:
  commands:
    commitlint:
      run: node_modules/.bin/commitlint --edit {1}
```

`@commitlint/cli` が未導入の場合は `npx --yes @commitlint/cli@21` で実行できる。`.githooks` から呼ぶ場合も同じコマンドを使う。

```sh
#!/bin/sh
set -e
node_modules/.bin/lint-rules-forbidden-words --staged
node_modules/.bin/lint-rules-cp932 --staged
vendor/bin/phpstan analyse
```

```sh
#!/bin/sh
exec npx --yes @commitlint/cli@21 --edit "$1"
```

## 開発

- Node テストは `npm test` で実行する。
- PHP の依存導入は `composer update` で行い、静的解析は `vendor/bin/phpstan analyse` で実行する。
- PHP テストは `vendor/bin/phpunit` で実行する。
