#!/usr/bin/env bash

# Copies the verse analysis of the Hebrew text to the private storage of production. Run it again
# whenever scripts/generate-hebrew-verse-analysis.py has made new chapters.

set -euo pipefail

SCRIPT_DIRECTORY="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)"
DEPLOY_CONFIG_FILE="${DEPLOY_CONFIG_FILE:-$SCRIPT_DIRECTORY/.env.deploy}"

if [[ ! -f "$DEPLOY_CONFIG_FILE" ]]; then
    echo "Error: deployment configuration not found: $DEPLOY_CONFIG_FILE"
    exit 1
fi

source "$DEPLOY_CONFIG_FILE"

DEPLOY_SERVER="${DEPLOY_SERVER:-szentiras.eu}"
DEPLOY_PORT="${DEPLOY_PORT:-22}"
DEPLOY_USER="${DEPLOY_USER:-deploy}"
DEPLOY_REMOTE_PATH="${DEPLOY_REMOTE_PATH:-/tmp/}"
SSH_KEY_PATH="${SSH_KEY_PATH:-$HOME/.ssh/deploy}"
STORAGE_DIRECTORY="storage/app/private"
ANALYSIS_DIRECTORY="hebrew/verse-analysis/WLC/hu/v1"
SOURCE_DIRECTORY="${HEBREW_VERSE_ANALYSIS_SOURCE_DIRECTORY:-$SCRIPT_DIRECTORY/$STORAGE_DIRECTORY/$ANALYSIS_DIRECTORY}"

if [[ -z "$(find "$SOURCE_DIRECTORY" -maxdepth 1 -type f -name '*.json' -print -quit 2> /dev/null)" ]]; then
    echo "Error: no verse-analysis JSON files found in $SOURCE_DIRECTORY."
    exit 1
fi

SSH_COMMAND=(ssh -p "$DEPLOY_PORT")
if [[ -f "$SSH_KEY_PATH" ]]; then
    SSH_COMMAND+=(-i "$SSH_KEY_PATH")
fi

SSH_TARGET="$DEPLOY_USER@$DEPLOY_SERVER"
printf -v QUOTED_REMOTE_PATH '%q' "$DEPLOY_REMOTE_PATH"
# The web server reads the files, so they belong to its user.
REMOTE_APP="cd $QUOTED_REMOTE_PATH && docker compose -f docker-compose.prod.yml --env-file .env.prod exec -T -u www-data app"
REMOTE_DIRECTORY="$STORAGE_DIRECTORY/$ANALYSIS_DIRECTORY"

cd "$SOURCE_DIRECTORY"
CHECKSUMS="$(md5sum -- *.json)"

echo "=== Deploy Hebrew verse analysis ==="
echo "Source : $SOURCE_DIRECTORY ($(wc -l <<< "$CHECKSUMS") chapters)"
echo "Server : $DEPLOY_SERVER:$DEPLOY_PORT"
echo

echo "1. Copying the files..."
tar -czf - -- *.json | "${SSH_COMMAND[@]}" "$SSH_TARGET" \
    "$REMOTE_APP sh -c 'mkdir -p $REMOTE_DIRECTORY && tar -xzf - -C $REMOTE_DIRECTORY'"

echo "2. Verifying the files..."
"${SSH_COMMAND[@]}" "$SSH_TARGET" \
    "$REMOTE_APP sh -c 'cd $REMOTE_DIRECTORY && md5sum -c --quiet -'" <<< "$CHECKSUMS"

echo "3. Purging the CDN cache..."
"${SSH_COMMAND[@]}" "$SSH_TARGET" "$REMOTE_APP php artisan cdn:purge"

echo
echo "=== Hebrew verse analysis deployed successfully ==="
