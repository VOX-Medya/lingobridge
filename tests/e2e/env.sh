#!/usr/bin/env bash
# Helpers for the local test sites. Usage: source tests/e2e/env.sh
E2E_DIR="$(cd "$(dirname "${BASH_SOURCE[0]:-$0}")" && pwd)"
ROOT="$(cd "$E2E_DIR/../.." && pwd)"
dc() { docker compose -f "$E2E_DIR/docker-compose.yml" "$@"; }
# wp <site> <args...>   site = e2e | unit
site_wp() { local s="$1"; shift; dc exec -T -u www-data "$s" php -d memory_limit=1G /usr/local/bin/wp --path=/var/www/html "$@"; }
# Copy the plugin as it would be packaged (respects .distignore).
sync_plugin() {
  local s="$1" tmp; tmp="$(mktemp -d)"
  rsync -a --exclude-from=<(sed 's#^/##' "$ROOT/.distignore") --exclude .DS_Store "$ROOT/" "$tmp/lingobridge/"
  dc exec -T "$s" rm -rf /var/www/html/wp-content/plugins/lingobridge
  dc cp -q "$tmp/lingobridge" "$s:/var/www/html/wp-content/plugins/lingobridge" 2>/dev/null || dc cp "$tmp/lingobridge" "$s:/var/www/html/wp-content/plugins/lingobridge"
  dc exec -T "$s" chown -R www-data:www-data /var/www/html/wp-content/plugins/lingobridge
  rm -rf "$tmp"
}
