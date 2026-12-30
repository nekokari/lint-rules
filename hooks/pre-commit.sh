#!/bin/sh
set -e

PKG_ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
ROOT=$(git rev-parse --show-toplevel)
cd "$ROOT"

HOOK_TMP=$(mktemp -d "${TMPDIR:-/tmp}/lint-rules-pre-commit.XXXXXX")
cleanup() {
    rm -rf "$HOOK_TMP"
}
trap cleanup EXIT INT TERM

STEP_LOG="$HOOK_TMP/step.log"

report_failure() {
    step_title=$1
    log_file=$2
    guidance=$3
    printf '\n[lint-rules] pre-commit 検査失敗: %s\n' "$step_title" >&2
    if [ -s "$log_file" ]; then
        cat "$log_file" >&2
    fi
    printf '対処方針: %s\n' "$guidance" >&2
    exit 1
}

if ! command -v node >/dev/null 2>&1; then
    : >"$STEP_LOG"
    report_failure \
        "Node.js 実行環境" \
        "$STEP_LOG" \
        "Node.js が PATH に見つかりません。Node.js を導入してから再コミットしてください。"
fi

# 1. 禁止語検査
if ! node "$PKG_ROOT/js/cli/check-forbidden-words.mjs" --staged >"$STEP_LOG" 2>&1; then
    report_failure \
        "禁止語検査" \
        "$STEP_LOG" \
        "検出された禁止語を仕様として正しい記述へ書き換えるか削除し、git add し直してから再コミットしてください。"
fi

# 2. CP932 文字種検査
if ! node "$PKG_ROOT/js/cli/check-cp932.mjs" --staged >"$STEP_LOG" 2>&1; then
    report_failure \
        "CP932 文字種検査" \
        "$STEP_LOG" \
        "CP932 で表現できない文字を通常の日本語表記へ置き換えるか、許容対象であれば lint-rules.config.json の cp932 設定を見直してください。"
fi

# 3. Markdown 検査
STAGED_MD_NUL="$HOOK_TMP/staged-md.nul"
git diff --cached --name-only -z --no-renames --diff-filter=ACMR -- '*.md' >"$STAGED_MD_NUL"

if [ -s "$STAGED_MD_NUL" ]; then
    if ! MD_FLAGS=$(PKG_ROOT="$PKG_ROOT" node --input-type=module -e '
        import { pathToFileURL } from "node:url";
        const modUrl = pathToFileURL(process.env.PKG_ROOT + "/js/lib/load-config.mjs").href;
        const { loadConfig } = await import(modUrl);
        const cfg = loadConfig(process.cwd());
        const md = cfg.markdown.enabled ? "1" : "0";
        const size = cfg.markdown.enabled && cfg.markdown.fileSizeCheck.enabled ? "1" : "0";
        process.stdout.write(md + ":" + size);
    ' 2>"$STEP_LOG"); then
        report_failure \
            "設定ファイル読込" \
            "$STEP_LOG" \
            "lint-rules.config.json の記述内容を確認して修正してください。"
    fi

    MD_ENABLED=${MD_FLAGS%:*}
    MD_SIZE_ENABLED=${MD_FLAGS#*:}

    if [ "$MD_ENABLED" = "1" ]; then
        MD_TMP="$HOOK_TMP/markdown-staged"
        EXTRACTED_MD_NUL="$HOOK_TMP/extracted-md.nul"
        mkdir -p "$MD_TMP"
        : >"$EXTRACTED_MD_NUL"

        if ! xargs -0 -I{} sh -c '
            parent=${3%/*}
            [ "$parent" = "$3" ] && parent=.
            mkdir -p "$1/$parent" || exit 1
            git show ":$3" > "$1/$3" || exit 1
            printf "%s/%s\0" "$1" "$3" >> "$2"
        ' sh "$MD_TMP" "$EXTRACTED_MD_NUL" {} <"$STAGED_MD_NUL" >"$STEP_LOG" 2>&1; then
            report_failure \
                "staged Markdown の一時展開" \
                "$STEP_LOG" \
                "ステージ済みの Markdown ファイルの状態を git status で確認してください。"
        fi

        MD_CONFIG=""
        for candidate in \
            "$ROOT/.markdownlint-cli2.jsonc" \
            "$ROOT/.markdownlint-cli2.yaml" \
            "$ROOT/.markdownlint-cli2.cjs" \
            "$ROOT/.markdownlint-cli2.mjs"
        do
            if [ -f "$candidate" ]; then
                MD_CONFIG=$candidate
                break
            fi
        done

        if [ -n "$MD_CONFIG" ]; then
            if [ -x "$ROOT/node_modules/.bin/markdownlint-cli2" ]; then
                if ! (
                    cd "$MD_TMP" &&
                    xargs -0 "$ROOT/node_modules/.bin/markdownlint-cli2" --config "$MD_CONFIG" --no-globs <"$STAGED_MD_NUL"
                ) >"$STEP_LOG" 2>&1; then
                    report_failure \
                        "Markdown 規約検査" \
                        "$STEP_LOG" \
                        "指摘された Markdown 行を修正し、git add し直してから再コミットしてください。"
                fi
            elif [ -x "$PKG_ROOT/node_modules/.bin/markdownlint-cli2" ]; then
                if ! (
                    cd "$MD_TMP" &&
                    xargs -0 "$PKG_ROOT/node_modules/.bin/markdownlint-cli2" --config "$MD_CONFIG" --no-globs <"$STAGED_MD_NUL"
                ) >"$STEP_LOG" 2>&1; then
                    report_failure \
                        "Markdown 規約検査" \
                        "$STEP_LOG" \
                        "指摘された Markdown 行を修正し、git add し直してから再コミットしてください。"
                fi
            elif command -v markdownlint-cli2 >/dev/null 2>&1; then
                if ! (
                    cd "$MD_TMP" &&
                    xargs -0 markdownlint-cli2 --config "$MD_CONFIG" --no-globs <"$STAGED_MD_NUL"
                ) >"$STEP_LOG" 2>&1; then
                    report_failure \
                        "Markdown 規約検査" \
                        "$STEP_LOG" \
                        "指摘された Markdown 行を修正し、git add し直してから再コミットしてください。"
                fi
            elif command -v npx >/dev/null 2>&1; then
                if ! (
                    cd "$MD_TMP" &&
                    xargs -0 npx --yes markdownlint-cli2@0.24.2 --config "$MD_CONFIG" --no-globs <"$STAGED_MD_NUL"
                ) >"$STEP_LOG" 2>&1; then
                    report_failure \
                        "Markdown 規約検査" \
                        "$STEP_LOG" \
                        "指摘された Markdown 行を修正し、git add し直してから再コミットしてください。"
                fi
            else
                : >"$STEP_LOG"
                report_failure \
                    "markdownlint-cli2 実行環境" \
                    "$STEP_LOG" \
                    "node_modules/.bin/markdownlint-cli2 が見つかりません。npm ci または pnpm install を実行してください。"
            fi
        fi

        if [ "$MD_SIZE_ENABLED" = "1" ] && [ -s "$EXTRACTED_MD_NUL" ]; then
            if ! xargs -0 node "$PKG_ROOT/js/cli/md-file-size-check.mjs" --strip "$MD_TMP/" <"$EXTRACTED_MD_NUL" >"$STEP_LOG" 2>&1; then
                report_failure \
                    "Markdown ファイルサイズ検査" \
                    "$STEP_LOG" \
                    "上限を超えた Markdown ファイルから重複記述を削るかファイルを分割し、git add し直してから再コミットしてください。"
            fi
        fi
    fi
fi

# 4. PHPStan 部分解析
if [ -x "$ROOT/vendor/bin/phpstan" ] && [ -f "$ROOT/phpstan.neon" ]; then
    STAGED_PHP_NUL="$HOOK_TMP/staged-php.nul"
    git diff --cached --name-only -z --no-renames --diff-filter=ACMR -- '*.php' >"$STAGED_PHP_NUL"

    if [ -s "$STAGED_PHP_NUL" ]; then
        PARTIAL_PRESET="$PKG_ROOT/php/extensions/phpstan-partial-run.neon"
        if [ ! -f "$PARTIAL_PRESET" ]; then
            : >"$STEP_LOG"
            report_failure \
                "PHPStan 部分解析プリセット" \
                "$STEP_LOG" \
                "パッケージ内に php/extensions/phpstan-partial-run.neon が見つかりません。パッケージの導入状態を確認してください。"
        fi

        TEMP_NEON="$HOOK_TMP/phpstan-partial.neon"
        ROOT_NEON="$ROOT/phpstan.neon" \
        PARTIAL_PRESET="$PARTIAL_PRESET" \
        TEMP_NEON="$TEMP_NEON" \
        node -e '
            const fs = require("node:fs");
            const q = (s) => "\x27" + s.replace(/\x27/g, "\x27\x27") + "\x27";
            const neon = "includes:\n    - " + q(process.env.ROOT_NEON) + "\n    - " + q(process.env.PARTIAL_PRESET) + "\n";
            fs.writeFileSync(process.env.TEMP_NEON, neon, "utf8");
        '

        if [ -n "${PHPSTAN_MEMORY_LIMIT:-}" ]; then
            set -- analyse --configuration "$TEMP_NEON" --memory-limit="$PHPSTAN_MEMORY_LIMIT" --no-progress --no-interaction --
        else
            set -- analyse --configuration "$TEMP_NEON" --no-progress --no-interaction --
        fi

        if ! xargs -0 "$ROOT/vendor/bin/phpstan" "$@" <"$STAGED_PHP_NUL" >"$STEP_LOG" 2>&1; then
            if ! grep -q 'No files found to analyse\.' "$STEP_LOG"; then
                report_failure \
                    "PHPStan 部分解析" \
                    "$STEP_LOG" \
                    "型定義・PHPDoc・実装を修正して git add し直してから再コミットしてください。全件解析は vendor/bin/phpstan analyse または make analyse 等で確認できます。"
            fi
        fi
    fi
fi

exit 0
