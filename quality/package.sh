#!/usr/bin/env bash
# Copy to tools/quality in the package and pin the reviewed Duct Tape commit.
set -euo pipefail

revision=DUCT_TAPE_SHA
[[ "$revision" =~ ^[0-9a-f]{40}$ ]] || { echo "Pin Duct Tape to a full commit SHA" >&2; exit 1; }
bundle=$(mktemp -d)
trap 'rm -rf "$bundle"' EXIT
curl -fsSL --retry 3 "https://codeload.github.com/brightnucleus/duct-tape/tar.gz/$revision" |
    tar -xz -C "$bundle" --strip-components=1 "duct-tape-$revision/quality"
bash "$bundle/quality/install.sh" >&2
php "$bundle/quality/check.php" "$@"
