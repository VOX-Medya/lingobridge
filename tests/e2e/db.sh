#!/usr/bin/env bash
# Run SQL in the end-to-end site's database: db.sh "select 1"
docker exec lingobridge-e2e-db-1 sh -c 'mariadb -uroot -p"$MARIADB_ROOT_PASSWORD" --default-character-set=utf8mb4 -N "$MARIADB_DATABASE" -e "$1"' _ "$1"
