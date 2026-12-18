#!/usr/bin/env bash
# Install into the bundle, independently of the caller's dependency graph.
set -euo pipefail

root=$(cd "$(dirname "$0")" && pwd)
for project in "$root" "$root/wordpress"; do
    [[ -s "$project/composer.lock" ]] || { echo "Missing $project/composer.lock" >&2; exit 1; }
    composer --working-dir="$project" --no-plugins --no-scripts --no-interaction validate --strict
    composer --working-dir="$project" --no-plugins --no-scripts --no-interaction install --prefer-dist --no-progress
done
