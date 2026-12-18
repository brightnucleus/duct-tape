#!/usr/bin/env bash
# Prove the consumer detects a broken checkout and a missing WordPress library.
set -euo pipefail

cd "$(dirname "$0")/../.."
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT
runner=tests/wordpress/run.sh
bin/duct-tape sync view collection --root "$work"
git -C "$work/view" switch --quiet --detach v0.5.1
git -C "$work/collection" switch --quiet --detach 0ae839e8e30a0684a0bb0f0c348908641e3e5441

expect_failure() {
    local status=0
    "$@" >"$work/result" 2>&1 || status=$?
    cat "$work/result"
    [[ $status == 1 ]] || { echo "Expected exit 1, got $status" >&2; exit 1; }
}
expect_twice() {
    [[ $(grep -Fc "$1" "$work/result") == 2 ]] || { echo "Expected twice: $1" >&2; exit 1; }
}

expect_failure env WP_TESTS_DIR=/missing "$runner" --current
expect_twice 'Missing WordPress test library file /missing/includes/functions.php'
echo 'ok - both load orders reject a missing WordPress test library'

file="$work/view/src/View/View/AbstractView.php"
cp "$file" "$work/original"
sed 's/\$output = \$closure();/$output = "T3 broken " . $closure();/' "$work/original" >"$file"
expect_failure "$runner" --current --root "$work" --local view=0.5.1 --collection
expect_twice 'OK (1 test,'
expect_twice 'ViewBuilder from /workspace/view/'
expect_twice 'T3 broken <p class="bright">Hello &amp; welcome</p>'
expect_twice 'Failed local,'
echo 'ok - the rendering regression affects both local orders and neither release'

cp "$work/original" "$file"
"$runner" --root "$work" --local view --collection | tee "$work/clean"
grep -qF 'verified tag v0.5.1' "$work/clean"
[[ $(grep -c '^OK (1 test,' "$work/clean") == 8 ]]
echo 'ok - all eight cases pass again after restoring view'
