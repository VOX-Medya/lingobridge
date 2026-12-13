# Contributing to Lingobridge

Thank you for helping. Lingobridge is free software under GPL-2.0-or-later; by contributing you agree that your contribution is released under the same license.

## Reporting a bug

Open an issue with the bug template. Include WordPress, PHP and WPML versions, the translation service and model, which plugins are involved (Elementor, ACF, SEO plugin, WooCommerce…), what you did, what you expected and what happened. A job report (Jobs & reports → item notes) helps most. Never post API keys or private content.

Security problems go to [SECURITY.md](SECURITY.md), not to public issues.

## Pull requests

1. Fork, create a branch from `main`, keep the change focused.
2. Follow the design rules in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md): never write a failed translation, never overwrite a hand edit outside *Translate again*, never change a published URL, only `src/Wpml` talks to WPML, no remote calls except the chosen service.
3. Add or update tests; a bug fix comes with a test that fails without the fix.
4. Run `vendor/bin/phpcs` and `vendor/bin/phpunit` (see [docs/TESTING.md](docs/TESTING.md)).
5. User-facing strings use the `lingobridge` text domain and are short, plain English. Add a `translators:` comment for every placeholder.
6. Update `CHANGELOG.md` under *Unreleased*.

## Translations

Interface translations live in `languages/`. To improve one, edit `lingobridge-{locale}.po` and rebuild:

```bash
wp i18n make-pot . languages/lingobridge.pot --domain=lingobridge --exclude=tests,bin,vendor,node_modules
wp i18n update-po languages/lingobridge.pot languages/
wp i18n make-mo languages && wp i18n make-php languages && wp i18n make-json languages
```

Keep every placeholder (`%s`, `%1$s`, `<x1/>`, `{token}`) and product names unchanged.

## Code style

WordPress Coding Standards (tabs, Yoda conditions, escaping late, `$wpdb->prepare` for every value), PHP 7.4 compatible syntax, no new runtime dependencies, JavaScript without a build step and without `innerHTML`.
