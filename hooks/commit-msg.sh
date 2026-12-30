#!/bin/sh
set -e

if [ -z "${1:-}" ]; then
    printf '[lint-rules] commit-msg 検査失敗: コミットメッセージファイルのパスが引数に指定されていません。\n' >&2
    exit 1
fi

case "$1" in
    /*) MSG_FILE=$1 ;;
    *)  MSG_FILE=$(pwd)/$1 ;;
esac

PKG_ROOT=$(CDPATH= cd -- "$(dirname -- "$0")/.." && pwd)
ROOT=$(git rev-parse --show-toplevel)
cd "$ROOT"

HOOK_TMP=$(mktemp -d "${TMPDIR:-/tmp}/lint-rules-commit-msg.XXXXXX")
cleanup() {
    rm -rf "$HOOK_TMP"
}
trap cleanup EXIT INT TERM

STEP_LOG="$HOOK_TMP/commitlint.log"

COMMITLINT_CONFIG="$PKG_ROOT/js/commitlint/commitlint.config.mjs"
if [ -f "$ROOT/commitlint.config.mjs" ]; then
    COMMITLINT_CONFIG="$ROOT/commitlint.config.mjs"
fi

if [ ! -x "$ROOT/node_modules/.bin/commitlint" ]; then
    printf '\n[lint-rules] commit-msg 検査失敗: @commitlint/cli 実行環境\n' >&2
    printf '対処方針: 利用元リポジトリの devDependencies に @commitlint/cli を追加し、npm ci 等でインストールしてから再コミットしてください。\n' >&2
    exit 1
fi

if ! "$ROOT/node_modules/.bin/commitlint" --config "$COMMITLINT_CONFIG" --edit "$MSG_FILE" >"$STEP_LOG" 2>&1; then
    printf '\n[lint-rules] commit-msg 検査失敗: コミットメッセージ規約違反\n' >&2
    if [ -s "$STEP_LOG" ]; then
        cat "$STEP_LOG" >&2
    fi
    printf '対処方針: コミットメッセージから禁止語や違反表現を取り除き、仕様として正しい記述で再コミットしてください。\n' >&2
    exit 1
fi

exit 0
