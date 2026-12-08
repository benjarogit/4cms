#!/usr/bin/env bash
set -euo pipefail

root=$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.." && pwd)
site="$root/.local/site"
php_image=${1:-fourcms-dev-web:latest}
db_image=$(docker compose --file "$root/compose.yaml" config --images | awk '/^mariadb:/')
export FOURCMS_FIXTURE_PASSWORD
FOURCMS_FIXTURE_PASSWORD=$(openssl rand -hex 24)
export MARIADB_PASSWORD="$FOURCMS_FIXTURE_PASSWORD"
export MARIADB_ROOT_PASSWORD
MARIADB_ROOT_PASSWORD=$(openssl rand -hex 24)

database=$(docker run --pull=never --rm --detach --network none --tmpfs /var/lib/mysql \
    --env MARIADB_PASSWORD --env MARIADB_ROOT_PASSWORD \
    --env MARIADB_USER=fourcms --env MARIADB_DATABASE=fresh_schema \
    "$db_image" --character-set-server=utf8mb3 --collation-server=utf8mb3_general_ci)
trap 'docker stop --time 2 "$database" >/dev/null' EXIT

for attempt in {1..30}; do
    if docker exec "$database" healthcheck.sh --connect --innodb_initialized >/dev/null 2>&1; then
        result=$(docker run --pull=never --rm --interactive --network "container:$database" \
            --env FOURCMS_FIXTURE_PASSWORD --entrypoint php \
            --mount "type=bind,source=$site/includes/db_mysqli.php,target=/fixture/db_mysqli.php,readonly" \
            --mount "type=bind,source=$site/includes/db_utils.php,target=/fixture/db_utils.php,readonly" \
            --mount "type=bind,source=$site/data/database/default/mysqli_default.sql,target=/fixture/mysqli_default.sql,readonly" \
            "$php_image" -d error_reporting=-1 < "$root/dev/tests/fresh-schema.php")
        printf '%s\n' "$result"
        [[ "$result" == "PHP "*" / MariaDB "*": 16 tables, Pages/user-language schema, full indexes and four-byte Unicode checks passed." ]]
        exit
    fi
    sleep 1
done
printf 'The disposable MariaDB fixture did not become ready.\n' >&2
exit 1
