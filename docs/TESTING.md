# Testing

## Automated tests (PHPUnit)

`tests/unit` and `tests/integration` run inside a real WordPress installation. WPML cannot be downloaded in CI, so a test double (`tests/fixtures/wpml-mock.php`) provides the WPML functions and tables the plugin uses, and a fake provider (`tests/fixtures/FakeProvider.php`) "translates" by adding a language prefix.

```bash
composer install
# A WordPress install with a database, Lingobridge in wp-content/plugins/lingobridge
# and tests/fixtures/wpml-mock.php linked into wp-content/mu-plugins/
LINGOBRIDGE_WP_DIR=/path/to/wordpress vendor/bin/phpunit
```

| Test file | Covers |
| --- | --- |
| `unit/TextTest.php` | Masking, placeholders, chunking, slugs. |
| `unit/SafetyTest.php` | Markup a service adds is rejected (script, event handlers, shortcodes). |
| `unit/PipelineTest.php` | Batching, memory, retries, cut-off answers. |
| `unit/ProvidersHttpTest.php` | Request and response shapes of every service (HTTP mocked). |
| `unit/StringWriterTest.php` | Site texts, placeholders of SEO plugins, shops and forms. |
| `unit/MediaTest.php` | Image texts and image ID mapping. |
| `unit/AdminAssetsTest.php` | Admin JavaScript never uses `innerHTML`, assets are local. |
| `unit/I18nTest.php` | Plugin language setting, file presence for every bundled language, right to left. |
| `integration/SiteTranslationTest.php` | A whole site: posts, Elementor, ACF, SEO fields, terms, menus. |
| `integration/JobEngineTest.php` | Job claiming, pause/resume, retries, permissions, key handling. |

Coding standards and compatibility:

```bash
vendor/bin/phpcs                     # WordPress Coding Standards + PHPCompatibilityWP 7.4-
find . -name '*.php' -not -path './vendor/*' -print0 | xargs -0 -n1 php -l
node --check assets/js/admin.js assets/js/memory.js
```

## End-to-end tests (Docker, real WPML)

`tests/e2e` builds a WordPress 7.2 site with your own licensed WPML and the plugins you provide as ZIP files (Elementor, ACF, Yoast SEO, AIOSEO, Rank Math, WooCommerce…), a mock OpenAI-compatible service that can fail on purpose, and scripts that seed content, translate, verify and test edge cases. See [tests/e2e/README.md](../tests/e2e/README.md).

## Manual checklist before a release

1. Fresh install on WordPress 6.5 and the latest version; PHP 7.4 and 8.3.
2. Settings: every service connects with a real key (*Test saved connection*).
3. Trial translation of one Elementor page and one block page with a real service; check layout, links, SEO fields, slug.
4. Full job on a staging copy with two languages, one of them right to left; pause, resume, stop, retry a failed item.
5. *Update outdated ones* after editing an original and hand-editing a translation: the hand edit stays.
6. Publish all drafts; check the language switcher, hreflang and sitemap of the SEO plugin.
7. Switch *Plugin language* to a few languages, including Arabic.
8. Uninstall with and without *Clean up when uninstalling*.
9. Plugin Check (`wp plugin check lingobridge`) shows no errors.
