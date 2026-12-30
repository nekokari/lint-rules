# lint-rules

共有リンティング規則のリポジトリである。呼び出し側リポジトリは `main` ブランチを `.cache/lint-rules` へ浅くクローンし、禁止語検査と CP932 検査と Markdown 検査とコミットメッセージ検査と PHPStan コメント規則を同一の定義で実行する。

## 使い方

呼び出し側は `scripts/sync-lint-rules.sh` を `bin/sync-lint-rules.sh` として配置し、初回はホストまたは CI ランナーで実行して `.cache/lint-rules` を取得する。取得後は `git` なしの実行環境からも `.cache/lint-rules` 配下を参照でき、PHPStan の結果キャッシュは生成される `php/revision.neon` のリビジョン値で自動的に破棄される。

- 禁止語検査は `node .cache/lint-rules/js/cli/check-forbidden-words.mjs` で実行し、ステージ済み内容の検査には `--staged` を付ける。
- CP932 検査は `node .cache/lint-rules/js/cli/check-cp932.mjs` で実行し、ステージ済み内容の検査には `--staged` を付ける。
- Markdown 検査は `node .cache/lint-rules/js/cli/run-markdownlint.mjs` で実行し、サイズ上限は `node .cache/lint-rules/js/cli/md-file-size-check.mjs` で検査する。
- コミットメッセージ検査は初回の同期後に `npm ci --prefix .cache/lint-rules --ignore-scripts --no-audit --no-fund` を実行して用意する `.cache/lint-rules/node_modules/.bin/commitlint` と `.cache/lint-rules/js/commitlint/commitlint.config.mjs` を使う。
- PHPStan では次の NEON 設定例のように `revision.neon` と各プリセットを `includes` へ追加する。`revision.neon` を読み込むと、main の HEAD SHA が更新されるたびに PHPStan の結果キャッシュが破棄され、同期した最新の規則で解析される。

```neon
includes:
    - .cache/lint-rules/php/revision.neon
    - .cache/lint-rules/php/extensions/comment-rules.neon
    - .cache/lint-rules/php/extensions/migration-no-down.neon
```

呼び出し側の `composer.json` の `autoload-dev.psr-4` に `"Nekokari\\LintRules\\"` への対応付けとして `".cache/lint-rules/php/src/"` を登録し、`autoload-dev.exclude-from-classmap` に `".cache/lint-rules/"` を追加して `composer dump-autoload` を実行する。`exclude-from-classmap` により、2 回目以降の `.cache/lint-rules` 更新では `composer dump-autoload` が不要で最新クラスが読み込まれる。

## 設定

リポジトリごとの設定はルートの `lint-rules.config.json` に集約する。判らないキーはエラーとして報告され、値の型が要件と異なる場合もエラーとして報告される。

| 設定 | 既定値の要点 |
| --- | --- |
| `forbiddenWords.extra` | 共通禁止語へ追加する語と正規表現の一覧である。 |
| `forbiddenWords.include` と `forbiddenWords.exclude` | 検査対象と除外対象のパスである。 |
| `cp932.allowedChars` | CP932 で表現できないが許容する文字の一覧である。 |
| `cp932.allowedCodePointRanges` | 許容するコードポイント範囲の一覧である。 |
| `commitlint.noParens` | コミットメッセージでのカッコ禁止の有効化である。 |
| `markdown.fileSizeCheck.maxChars` | Markdown ファイルの最大文字数である。 |
| `markdown.fileSizeCheck.agentsMaxLines` | `AGENTS.md` の最大行数である。 |

PHPStan 側の規則の有効化はプリセットの `includes` 単位で選択する。`comment-rules.neon` はコメント系 6 ルール、`migration-no-down.neon` はマイグレーションの `down` 禁止ルールを登録する。除外パスと対象名前空間と参照文書名と説明文の最大文字数は `phpstan.neon` の `parameters.lintRules` で指定する。既定の対象名前空間は `App\`、既定の除外パスは `/build/`、DocBlock 説明文の最大文字数は 100 である。

## 構成

- `rules-base/forbidden-words.json` は全リポジトリ共通の禁止語マスタであり、分類と書き換え誘導文を保持する。
- `rules-base/cp932-bitmap.mjs` は Python 3 の `cp932` で表現できる文字のビットマップを保持する。
- `php/src` と `php/extensions` は PHPStan のコメント規則七件と共通ヘルパーと規則登録用の NEON プリセットを保持する。
- `js/cli` と `js/lib` は依存なしの Node 製検査コマンドと共通ライブラリを保持する。
- `js/markdownlint` は Markdown カスタム規則五件を保持する。
- `js/commitlint` は共通の commitlint 設定を保持する。
- `scripts/sync-lint-rules.sh` は呼び出し側へ配布する同期スクリプトである。

## CI

呼び出し側は次のジョブを追加するだけで、禁止語検査と CP932 検査と Markdown 検査とコミットメッセージ検査が実行される。親ジョブの `name` を `Shared Lint` とすると、チェック名は `Shared Lint / Lint Rules` になる。

```yaml
jobs:
  shared-lint:
    name: Shared Lint
    uses: nekokari/lint-rules/.github/workflows/lint.yml@main
```

このリポジトリ自身は同一ワークフローを相対参照で呼び出し、規則変更を含む差分でも変更後の規則で自己検査する。

## テスト

- Node テストは `npm test` で実行する。
- PHP テストは `vendor/bin/phpunit` で実行し、静的解析は `vendor/bin/phpstan analyse` で実行する。
- 依存導入は `npm ci` と `composer install` で行う。
