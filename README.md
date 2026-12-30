# lint-rules

PHPStan ルール53件と markdownlint カスタムルールと ESLint プラグインと commitlint 共通設定と禁止語・CP932・Markdown サイズの CLI を提供する公開パッケージである。

## 提供するルール

- PHPStan ルール53件と属性 Visitor と部分解析設定と共通ヘルパーを `php/extensions` の NEON プリセットで提供する。
- markdownlint のカスタムルール5件を提供する。ルール名は短い名前と `md-` 接頭辞の両方で設定できる。
- ESLint の `comment-no-parens` プラグインを提供する。
- commitlint の共通設定を提供する。形式ルールは持たず、禁止語検査とカッコ禁止の検査だけを登録する。
- 禁止語検査と CP932 検査と Markdown サイズ検査の CLI および共通 Git フック `hooks/pre-commit.sh`・`hooks/commit-msg.sh` を同梱する。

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

`composer update nekokari/lint-rules` で `vendor/nekokari/lint-rules` へ導入され自動オートロードされる。Laravel・Carbon・OpenAPI 系ルールを使う際は `composer.json` の `suggest` 対象を利用元で導入する。

## PHPStan への登録

`phpstan.neon` の `includes` へ使うプリセットを列挙する。プリセット間でサービスは重複しない。pre-commit の部分解析は利用元の `phpstan.neon` と `phpstan-partial-run.neon` を別ファイルで `includes` に並べて `method.unused`・`property.unused`・`constant.unused` を除外する。

```neon
includes:
    - vendor/nekokari/lint-rules/php/extensions/comment-rules.neon
    - vendor/nekokari/lint-rules/php/extensions/migration-no-down.neon
    - vendor/nekokari/lint-rules/php/extensions/coding-conventions.neon
    - vendor/nekokari/lint-rules/php/extensions/migration-rules.neon
    - vendor/nekokari/lint-rules/php/extensions/architecture-rules.neon
    - vendor/nekokari/lint-rules/php/extensions/openapi-rules.neon
```

| プリセット | 概要 | 所有サービス |
| --- | --- | --- |
| `comment-rules.neon` | DocBlock・長さ・カッコ・連続・文末の6件 | `RequireDocBlockRule, MaxDocBlockTextLengthRule, NoParenthesisInCommentRule, NoAdjacentDocBlockRule, RequireDocBlockSentenceEndRule, RequireLineCommentSentenceEndRule` |
| `migration-no-down.neon` | マイグレーション `down` 禁止1件 | `NoDownMethodInMigrationRule` |
| `coding-conventions.neon` | 記述・言語・PSR-4・テスト18件と Visitor | `AttributeContextVisitor, NoFunctionCallInConditionOrArgumentRule, NoCoverageIgnoreRule, RequireNamedMultilineArgumentsRule, NoDynamicMethodCallRule, MaxLineLengthRule, MaxFileLinesRule, NoByReferenceParameterRule, NoPsr4NamespaceMismatchRule, NoUnnecessaryInterpolationBracesRule, NoUselessUseRule, NoMethodsInEnumRule, NoDefaultArmInEnumMatchRule, NoTimezoneArgumentInCarbonCreationRule, NoReflectionToBehaviorOrStateInTestRule, NoHardcodedUrlInTestRule, DisallowConfigFunctionReadRule, RequireMakeForContainerResolutionRule, NoHardcodedTableNameInValidationRule` |
| `migration-rules.neon` | コンテナ・データ操作・列型・時刻列の5件 | `NoAppContainerInMigrationRule, NoDataManipulationInMigrationRule, NoRestrictedColumnDefinitionInMigrationRule, NoMultipleDropIfExistsInUpMigrationRule, RequireNotNullTimestampsInMigrationRule` |
| `architecture-rules.neon` | DB 分離・層責務・Model・Data・表示順の16件 | `NoEloquentInControllerOrInteractorRule, NoEloquentInDataRule, NoModelPropertyAssignmentInControllerOrInteractorRule, RestrictInteractorPublicMethodRule, NoInteractorDependencyInInteractorRule, NoCrudVerbMethodInRepositoryRule, NoGenericArrayParameterInRepositoryRule, NoMassAssignmentInRepositoryRule, NoTimezoneConversionInRepositoryRule, RequireDatetimeCastForAtColumnRule, RequireMergeValidationRulesOnDataWithRulesRule, NoDateTimePublishedAtRule, RequireRowScopeOnFindOrFailWithRule, RestrictFrontViewableConditionRule, NoRawSortOrderOrderingRule, RestrictSeqOrderUsageRule` |
| `openapi-rules.neon` | OpenAPI 属性契約・日本語・認証の7件 | `RequireOpenApiPropertyFormatRule, RequireOpenApiExampleRule, RequireOpenApiEnumClassStringRule, RequireOpenApiOperationIdRule, RequireOpenApiJapaneseTextRule, RequireOpenApiRequestBodyRule, RequireOpenApiSecurityRule` |
| `phpstan-partial-run.neon` | 部分解析の未使用誤検出3件の除外設定 | なし |

`parameters.lintRules` で上書き可能なキーは `excludedPaths, targetNamespaces, requireDocBlockDoc, maxDocBlockTextLengthDoc, maxDocBlockTextLength, noParenthesisDoc, noAdjacentDocBlockDoc, docBlockSentenceEndDoc, migrationPaths, apiConventionsDoc, migrationDoc, adminApiDoc, testingDoc, testPaths, fixtureDataPaths, noCallExcludedPaths, noCallAllowedFunctions, helperFileSuffixes, disallowConfigReadExcludedPaths, minNewAttributeArguments, minCallArguments, maxLineLength, maxLineLengthExcludedPaths, maxLineLengthStringExemptPaths, maxFileLines, maxFileLinesExcludedPaths, streamWrapperClassSuffix, streamWrapperPaths, enumResolverDirectory, httpTestMethods, oneTimeCommandDir, migrationTimestampMinDate, migrationRequiredTimestampLines, controllerAndServiceDirs, servicesDirs, interactorSuffix, dataDirs, repositoryDirs, modelsNamespaces, autoDatetimeColumns, publishedAtField, rowScopeQueryClass, rowScopeAllowedCallerClasses, frontViewableConditionClass, frontViewableAllowedHttpDirs, frontViewableAllowedInteractorSuffix, seqOrderServiceClass, sortOrderExemptClasses, sortOrderColumns, openApiPropertyFormatEnum, openApiAllowedFormats, openApiDummyRequestBodyClass, openApiEmptyRequestBodyClass, openApiAdminControllerDirs, openApiSecurityRefClass` であり、リスト置換は `targetNamespaces!: ['Domain\\']` を使う。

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

初期準備として `composer install` や `npm ci` または `pnpm install` を実行しておく。`.githooks/pre-commit` は共通スクリプトを呼ぶ数行だけにするのが推奨形であり、フロント系リポジトリではパスを `node_modules/@nekokari/lint-rules/hooks/pre-commit.sh` に読み替える。利用元の固有チェックを併用する場合は `set -e` の下で共通スクリプトを先に呼び、`exec` でプロセスを置換すると後続行が実行されないため `sh` で呼び出して後ろへ固有コマンドを続ける。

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
