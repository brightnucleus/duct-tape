#!/usr/bin/env bash
# Exercise the real generator without writing to either sibling checkout.
set -euo pipefail
repo=$(cd "$(dirname "$0")/.." && pwd)
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
export GIT_AUTHOR_NAME=Fixture GIT_AUTHOR_EMAIL=fixture@example.org
export GIT_COMMITTER_NAME=$GIT_AUTHOR_NAME GIT_COMMITTER_EMAIL=$GIT_AUTHOR_EMAIL
example="$work/example-library"
generator="$work/boilerplate"
for name in boilerplate example-library; do
    git init --quiet "$work/$name"
    git -C "$work/$name" remote add origin "https://github.com/brightnucleus/$name.git"
done
git -C "$repo/../boilerplate" archive HEAD | tar -xf - -C "$generator"
git -C "$generator" add .
git -C "$generator" commit -qm Generator
echo '{"name":"brightnucleus/example-library"}' > "$example/composer.json"
echo 'old' > "$example/obsolete"
git -C "$example" add .
git -C "$example" commit -qm Example

generate() {
    "$repo/bin/example-patch" "$work" "$work/$1.patch" > "$work/$1.log" 2>&1 || {
        cat "$work/$1.log"
        return 1
    }
    grep -E '^(Comparing example|Generated changes|Example Library|OK \(|PHP lint|PHPCS |PHPCompatibility |PHPStan )' "$work/$1.log"
}

generate initial
git -C "$example" diff --exit-code HEAD
git -C "$example" apply --index "$work/initial.patch"
test ! -e "$example/obsolete"
test ! -e "$example/.github/workflows/refresh-example.yml"
test -f "$example/.github/workflows/testing.yml"
test -f "$example/.github/workflows/code-quality.yml"
test -f "$example/.editorconfig"
test ! -e "$example/composer.lock"
test ! -e "$example/vendor"
grep -q '2026-12-21' "$example/CHANGELOG.md"
grep -q 'https://github.com/brightnucleus/boilerplate' "$example/README.md"
echo 'ok - Include hidden files and remove obsolete output without shipping generator automation'

if "$repo/bin/example-patch" "$work" "$work/dirty.patch" > "$work/dirty.log" 2>&1; then exit 1; fi
grep -q 'Use clean' "$work/dirty.log"
test ! -e "$work/dirty.patch"
git -C "$example" commit -qm Generated
echo 'ok - Refuse a modified checkout'
generate repeat
test ! -s "$work/repeat.patch"
echo 'ok - Repeating generation produces no changes'

echo 'New template' > "$generator/_templates/extra.txt.template"
git -C "$generator" add .
git -C "$generator" commit -qm 'Add a template'
generate changed
git -C "$example" apply --index "$work/changed.patch"
test "$(git -C "$example" diff --cached --name-only)" = extra.txt
test "$(cat "$example/extra.txt")" = 'New template'
echo 'ok - A generator change produces only the expected change'
