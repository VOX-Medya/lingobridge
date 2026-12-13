#!/usr/bin/env bash
# Thin CLI around env.sh so every shell can use it: run.sh sync e2e | run.sh wp e2e plugin list | run.sh dc ps
source "$(dirname "$0")/env.sh"
c="$1"; shift
# run.sh php <site> <file.php>: run a script from this folder as admin
php_file() { local s="$1" f="$2"; shift 2; dc cp "$E2E_DIR/$f" "$s:/tmp/$f" >/dev/null 2>&1; dc exec -T "$s" chmod 644 "/tmp/$f"; site_wp "$s" eval-file "/tmp/$f" "$@" --user=admin; }
case "$c" in sync) sync_plugin "$@";; wp) site_wp "$@";; dc) dc "$@";; php) php_file "$@";; *) echo "sync|wp|dc"; exit 1;; esac
