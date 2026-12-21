#!/usr/bin/env bash
# Run the real WordPress consumer and optionally save a benchmark comparison.
set -euo pipefail

repo=$(cd "$(dirname "$0")/../.." && pwd)
root=$(dirname "$repo")
targets=(minimum current)
local_package=
collection=
benchmark=
printf -v invocation '%q ' "$0" "$@"
usage() {
    echo 'Usage: tests/wordpress/run.sh [--minimum|--current] [--root DIR] [--local PACKAGE[=VERSION]] [--collection]'
    echo '       PACKAGE is config, invoker, view, dependencies, custom-content, shortcodes or settings (without --collection)'
    echo '       tests/wordpress/run.sh --benchmark NEW_DIR [--root DIR] [--local view[=VERSION]]'
}
while (($#)); do
    case "$1" in
        --minimum|--current)
            [[ ${#targets[@]} == 2 ]] || { usage >&2; exit 2; }
            targets=("${1#--}") ;;
        --root) root=${2:?Missing workspace root}; shift ;;
        --local)
            [[ -z "$local_package" && ${2:-} =~ ^(config|invoker|view|dependencies|custom-content|shortcodes|settings)(=v?[0-9]+\.[0-9]+\.[0-9]+)?$ ]] || { usage >&2; exit 2; }
            local_package=$2; shift ;;
        --collection) collection=1 ;;
        --benchmark)
            [[ -z "$benchmark" && -n ${2:-} && $2 != -* ]] || { usage >&2; exit 2; }
            benchmark=$2; shift ;;
        --help) usage; exit 0 ;;
        *) usage >&2; exit 2 ;;
    esac
    shift
done

build_args=()
if [[ ${local_package%%=*} == settings ]]; then
    [[ -z "$collection" ]] || { usage >&2; exit 2; }
    build_args+=(--build-arg WITH_SETTINGS=1)
fi
mounts=()
for dir in src catalog tests/wordpress; do
    mounts+=(--mount "type=bind,src=$repo/$dir,dst=/duct/$dir,readonly")
done
mount_package() {
    [[ -d "$root/$1" && ! -L "$root/$1" ]] || { echo "Run bin/duct-tape sync $1 or check --root" >&2; exit 1; }
    mounts+=(--mount "type=bind,src=$(cd "$root/$1" && pwd -P),dst=/workspace/$1,readonly")
}
if [[ -n "$benchmark" ]]; then
    [[ -z "$collection" && ${targets[*]} != minimum ]] || { usage >&2; exit 2; }
    [[ -z "$local_package" || ${local_package%%=*} == view ]] || { usage >&2; exit 2; }
    [[ ! -e "$benchmark" && ! -L "$benchmark" ]] || { echo 'Supply a new output directory.' >&2; exit 2; }
    targets=(current)
    revision=$(git -C "$repo" rev-parse HEAD)
    changes=$(git -C "$repo" status --porcelain)
    dirty=0
    if [[ -n "$changes" ]]; then dirty=1; fi
    mounts+=(--mount "type=bind,src=$repo/benchmarks,dst=/duct/benchmarks,readonly"
        -e BN_BENCHMARK=1 -e "BN_COMMAND=$invocation" -e "BN_COMMIT=$revision" -e "BN_DIRTY=$dirty")
fi
if [[ -n "$local_package" ]]; then mount_package "${local_package%%=*}"; fi
if [[ -n "$collection" ]]; then mount_package collection; fi

mysql=mysql@sha256:7dcddc01f13bab2f15cde676d44d01f61fc9f99fe7785e86196dfc07d358ae2b
run_pair() (
    set -e
    case "$1" in
        minimum)
            php=php@sha256:76e563191d1ade120313a8736df24154d21da5155c0756f147c0b01bd19d9087
            wp=6.0.19 ;;
        current)
            php=php@sha256:f147b01a2bd734fd4e08e17dc2d94af736910522e9e6f7a7e36b404bbfc8859a
            wp=7.2.0 ;;
    esac
    echo "Preparing $1 WordPress $wp"
    started=$SECONDS
    image=$(docker build --quiet --build-arg "PHP_IMAGE=$php" --build-arg "WP_VERSION=$wp" "${build_args[@]}" "$repo/tests/wordpress")
    if [[ -n "$benchmark" ]] && ! docker image inspect "$mysql" >/dev/null 2>&1; then
        docker pull --quiet "$mysql"
    fi
    built=$SECONDS
    state=$(mktemp -d)
    cleanup() {
        local status=$?
        if [[ -s "$state/test" ]]; then
            docker rm -fv "$(cat "$state/test")" >/dev/null || status=1
        fi
        if [[ -s "$state/mysql" ]]; then
            # Ask MySQL to stop first. Some rootless daemons cannot signal mysqld.
            local id
            id=$(cat "$state/mysql")
            if docker exec "$id" sh -c 'MYSQL_PWD="$MYSQL_ROOT_PASSWORD" mysqladmin -h127.0.0.1 -uroot --wait=15 shutdown' 2>/dev/null; then
                docker wait "$id" >/dev/null || status=1
            fi
            docker rm -fv "$id" >/dev/null || status=1
        fi
        rm -rf "$state"
        exit "$status"
    }
    trap cleanup EXIT
    trap 'exit 130' INT
    trap 'exit 143' TERM
    if [[ -n "$benchmark" ]]; then
        # A stopped rootless container cannot always remount read-only checkouts for docker cp.
        mkdir "$state/results"
        mounts+=(--mount "type=bind,src=$state/results,dst=/suite/results")
    fi
    db=$(docker run --detach --cidfile "$state/mysql" --network none --tmpfs /var/lib/mysql \
        -e "MYSQL_ROOT_PASSWORD=${state##*/}" -e MYSQL_DATABASE=wordpress \
        -e MYSQL_USER=wordpress -e MYSQL_PASSWORD=wordpress "$mysql")
    for attempt in {1..60}; do
        if docker exec -e MYSQL_PWD=wordpress "$db" mysql -h127.0.0.1 -uwordpress wordpress \
            -e 'SELECT VERSION() AS MySQL' 2>/dev/null; then break; fi
        if ((attempt == 60)); then echo 'MySQL did not become ready' >&2; exit 1; fi
        sleep 1
    done
    docker run --cidfile "$state/test" --network "container:$db" "${mounts[@]}" \
        -e "BN_BUILD_SECONDS=$((built - started))" -e "BN_DB_SECONDS=$((SECONDS - built))" \
        -e "WP_TESTS_DIR=${WP_TESTS_DIR-/suite/core/vendor/wp-phpunit/wp-phpunit}" \
        -e COMPOSER_DISABLE_NETWORK=1 -e "BN_LOCAL=$local_package" -e "BN_COLLECTION=$collection" \
        "$image" php /duct/tests/wordpress/run.php
    if [[ -n "$benchmark" ]]; then
        [[ -s "$state/results/results.json" && -s "$state/results/summary.md" ]]
        mkdir -p -- "$(dirname "$benchmark")"
        mkdir -- "$benchmark"
        cp -- "$state/results/results.json" "$state/results/summary.md" "$benchmark/"
    fi
)

for target in "${targets[@]}"; do run_pair "$target"; done
