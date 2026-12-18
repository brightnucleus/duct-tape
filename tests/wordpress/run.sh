#!/usr/bin/env bash
# Run only the real WordPress consumer. All writes stay in disposable containers.
set -euo pipefail

repo=$(cd "$(dirname "$0")/../.." && pwd)
root=$(dirname "$repo")
targets=(minimum current)
local_view=
collection=
usage() {
    echo 'Usage: tests/wordpress/run.sh [--minimum|--current] [--root DIR] [--local view[=VERSION]] [--collection]'
}
while (($#)); do
    case "$1" in
        --minimum|--current)
            [[ ${#targets[@]} == 2 ]] || { usage >&2; exit 2; }
            targets=("${1#--}") ;;
        --root) root=${2:?Missing workspace root}; shift ;;
        --local)
            [[ ${2:-} =~ ^view(=v?[0-9]+\.[0-9]+\.[0-9]+)?$ ]] || { usage >&2; exit 2; }
            local_view=$2; shift ;;
        --collection) collection=1 ;;
        --help) usage; exit 0 ;;
        *) usage >&2; exit 2 ;;
    esac
    shift
done

mounts=()
for dir in src catalog tests/wordpress; do
    mounts+=(--mount "type=bind,src=$repo/$dir,dst=/duct/$dir,readonly")
done
mount_package() {
    [[ -d "$root/$1" && ! -L "$root/$1" ]] || { echo "Run bin/duct-tape sync $1 or check --root" >&2; exit 1; }
    mounts+=(--mount "type=bind,src=$(cd "$root/$1" && pwd -P),dst=/workspace/$1,readonly")
}
if [[ -n "$local_view" ]]; then mount_package view; fi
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
    image=$(docker build --quiet --build-arg "PHP_IMAGE=$php" --build-arg "WP_VERSION=$wp" "$repo/tests/wordpress")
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
        -e "WP_TESTS_DIR=${WP_TESTS_DIR-/suite/core/vendor/wp-phpunit/wp-phpunit}" \
        -e COMPOSER_DISABLE_NETWORK=1 -e "BN_LOCAL=$local_view" -e "BN_COLLECTION=$collection" \
        "$image" php /duct/tests/wordpress/run.php
)

for target in "${targets[@]}"; do run_pair "$target"; done
