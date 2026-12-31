# lint-rules 開発規約

## 概要

このリポジトリは公開の lint パッケージであり、Composer 経由の PHPStan ルール拡張と npm 経由の markdownlint ルール・ESLint プラグイン・commitlint 設定・依存ゼロ CLI を配布する。

利用手順と導入方法は README を参照する。

## 実行コマンド

- PHP の依存導入は `composer update` とする。
- 静的解析は `vendor/bin/phpstan analyse` で実行する。
- PHP テストは `vendor/bin/phpunit` で実行する。
- JavaScript の依存導入は `npm ci` とする。
- JavaScript テストは `npm test` で実行する。

## ディレクトリ構成

- `php/src` は PHPStan ルールと共通ヘルパーの実装である。
- `php/extensions` はプリセット NEON であり、提供するルールとパラメータを定義する。
- `php/tests` は PHPUnit テストと fixture である。
- `js/cli` は禁止語検査と CP932 検査と Markdown サイズ検査と guards 検査の CLI である。
- `js/markdownlint` と `js/eslint` と `js/commitlint` は各ツールの提供物である。
- `hooks` は共通 Git フックスクリプトである。
- `rules-base` は禁止語などの基礎データである。

## ドキュメントと設定の定義

提供するルールと `parameters.lintRules` のキー・型・既定値は、`php/extensions` の NEON プリセットとその `parametersSchema` が定義する。

README にはルールの件数やパラメータの全キーを転記せず、プリセット名と担当分野と NEON への参照と代表的な上書き例だけを書く。

- 件数の固定値や全件の一覧や設定値の複製を手書きしない。
- 説明は定義のある NEON ファイルを参照する形にする。
- コードとドキュメントには現在の仕様と構成だけを書く。
- markdownlint は組み込み `MD013` と `js/markdownlint` のカスタムルールを併用し、行長は `MD013` の設定で検査する。

## 品質チェック

- コミット前に PHPStan と PHPUnit と `npm test` を実行する。
- コミット前に `js/cli` の dogfooding として禁止語検査と CP932 検査と markdownlint と Markdown サイズ検査を実行する。
- コミットメッセージは `commitlint` の検査を通す。禁止語だけを検査し形式は強制しない。
- 検査で問題が出た場合は指摘箇所を修正してから再実行する。
