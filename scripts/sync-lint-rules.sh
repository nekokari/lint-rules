#!/bin/sh
set -eu

REPO_ROOT=$(CDPATH='' cd -- "$(dirname -- "$0")/.." && pwd)
CACHE_DIR="$REPO_ROOT/.cache/lint-rules"
REMOTE_URL="${LINT_RULES_REPO_URL:-https://github.com/nekokari/lint-rules.git}"
BRANCH="${LINT_RULES_BRANCH:-main}"
STAMP_FILE="$CACHE_DIR/.fetched_at"
TTL_SECONDS="${LINT_RULES_TTL_SECONDS:-300}"

mkdir -p "$REPO_ROOT/.cache"

if [ ! -d "$CACHE_DIR/.git" ]; then
    rm -rf "$CACHE_DIR"
    git clone --depth 1 --branch "$BRANCH" --quiet "$REMOTE_URL" "$CACHE_DIR"
    date +%s > "$STAMP_FILE"
else
    should_fetch=1
    if [ "${CI:-}" != "true" ] && [ "${LINT_RULES_FORCE_SYNC:-0}" != "1" ] && [ -f "$STAMP_FILE" ]; then
        now=$(date +%s)
        last=$(cat "$STAMP_FILE" 2>/dev/null || printf '0')
        if [ $((now - last)) -lt "$TTL_SECONDS" ]; then
            should_fetch=0
        fi
    fi
    if [ "$should_fetch" -eq 1 ]; then
        if git -C "$CACHE_DIR" fetch --depth 1 origin "$BRANCH" --quiet 2>/dev/null; then
            git -C "$CACHE_DIR" reset --hard FETCH_HEAD --quiet
            date +%s > "$STAMP_FILE"
        elif [ "${CI:-}" = "true" ]; then
            printf 'error: CI で nekokari/lint-rules (%s) の取得に失敗しました。\n' "$REMOTE_URL" >&2
            exit 1
        else
            printf 'warn: nekokari/lint-rules のリモート更新をスキップし、既存のローカルキャッシュを使用します。\n' >&2
        fi
    fi
fi

HEAD_SHA=$(git -C "$CACHE_DIR" rev-parse HEAD)
REV_FILE="$CACHE_DIR/php/revision.neon"
TMP_REV="$REV_FILE.tmp.$$"
cat > "$TMP_REV" <<EOF
parametersSchema:
    lintRulesRevision: string()

parameters:
    lintRulesRevision: '$HEAD_SHA'
EOF
if [ ! -f "$REV_FILE" ] || ! cmp -s "$TMP_REV" "$REV_FILE"; then
    mv "$TMP_REV" "$REV_FILE"
else
    rm -f "$TMP_REV"
fi
