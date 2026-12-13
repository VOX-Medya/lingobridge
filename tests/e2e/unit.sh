#!/usr/bin/env bash
# Run PHPUnit inside the "unit" site (or the container named in $1). Needs PHPUNIT_VENDOR = folder with a composer vendor/ that has phpunit 9.6.
source "$(dirname "$0")/env.sh"
s="${SITE:-unit}"
sync_plugin "$s" >/dev/null 2>&1
dc exec -T "$s" sh -c 'rm -rf /tmp/lb && mkdir -p /tmp/lb /var/www/html/wp-content/mu-plugins && cp -r /tmp/lb-vendor /tmp/lb/vendor 2>/dev/null || true'
dc exec -T "$s" test -d /tmp/lb-vendor || { dc cp "$PHPUNIT_VENDOR" "$s:/tmp/lb-vendor" >/dev/null 2>&1; dc exec -T "$s" cp -r /tmp/lb-vendor /tmp/lb/vendor; }
COPYFILE_DISABLE=1 tar --no-mac-metadata --no-xattrs -C "$ROOT" -cf - --exclude tests/e2e tests assets languages views src phpunit.xml.dist | dc exec -T "$s" tar -C /tmp/lb -xf -
dc exec -T "$s" cp /tmp/lb/tests/fixtures/wpml-mock.php /var/www/html/wp-content/mu-plugins/wpml-mock.php
dc exec -T -e LINGOBRIDGE_WP_DIR=/var/www/html -w /tmp/lb "$s" php -d memory_limit=1G vendor/phpunit/phpunit/phpunit -c phpunit.xml.dist --do-not-cache-result "$@"
