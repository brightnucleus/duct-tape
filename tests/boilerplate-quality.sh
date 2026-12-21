#!/usr/bin/env bash
# Keep the generator's quality fixtures outside the project copied by Composer.
set -euo pipefail
repo=$(cd "$(dirname "$0")/.." && pwd)
generator="$repo/../boilerplate"
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

git -C "$generator" archive HEAD | tar -xf - -C "$work"
cp -R "$repo/tests/fixtures/boilerplate/." "$work/"
bash "$repo/quality/install.sh"
cd "$work"
# Composer supplies these classes to its hooks, outside the package autoloader.
composer --no-plugins --no-scripts --no-interaction require --dev composer/composer:2.11.4 --prefer-dist --no-progress
php "$repo/quality/check.php"
