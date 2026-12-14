#!/usr/bin/env bash
#
# Dipasang di VPS sebagai /usr/local/sbin/netbill-deploy (root:root 0755).
# Dipanggil oleh sshd lewat forced command pada deploy key GitHub Actions.
#
# Hanya perintah berikut yang diterima:
#   deploy <commit-sha>  (SHA-1 40 karakter atau SHA-256 64 karakter)
#
# Script ini melakukan fast-forward ke commit target, lalu menjalankan
# deploy/remote-deploy.sh dari commit tersebut.

set -euo pipefail

REPO="/root/project/wifi-billing"
LOG="$REPO/storage/logs/deploy.log"
REQUESTED="${SSH_ORIGINAL_COMMAND:-}"

if [[ ! "$REQUESTED" =~ ^deploy\ ([0-9a-f]{40}|[0-9a-f]{64})$ ]]; then
    echo "refusing command; expected: deploy <commit-sha>" >&2
    exit 64
fi

TARGET_SHA="${BASH_REMATCH[1]}"

mkdir -p "$REPO/storage/logs"
cd "$REPO"

printf '[%s] SSH deploy request: %s\n' "$(date -Is)" "$TARGET_SHA" >> "$LOG"

if [[ -n "$(git status --porcelain)" ]]; then
    echo "working tree is dirty; refusing deploy" >&2
    exit 1
fi

git fetch --quiet origin main
git merge --ff-only --quiet "$TARGET_SHA"

CURRENT_SHA="$(git rev-parse HEAD)"
if [[ "$CURRENT_SHA" != "$TARGET_SHA" ]]; then
    echo "HEAD mismatch: expected $TARGET_SHA, got $CURRENT_SHA" >&2
    exit 1
fi

exec bash "$REPO/deploy/remote-deploy.sh" "$TARGET_SHA"
