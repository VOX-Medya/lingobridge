# Lingobridge – AI Translator for WPML

**English** · [Türkçe](README.tr.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Español](README.es.md) · [Italiano](README.it.md) · [Português (Brasil)](README.pt-BR.md) · [Русский](README.ru.md) · [العربية](README.ar.md)

**[Download from WordPress.org](https://wordpress.org/plugins/lingobridge/)**

> **Requires WPML.** Lingobridge is a translation add-on for the WPML Multilingual CMS plugin. It fills the languages of your WPML site with AI or machine translations and does not work without WPML, which you install and license yourself.

Translate a finished WordPress site into new languages in one go: pages and posts, Elementor, Gutenberg blocks, ACF fields, Yoast SEO / All in One SEO / Rank Math data, URL slugs, categories, menus, images, WooCommerce products, forms and the site texts of WPML String Translation. Lingobridge uses your own WPML installation and your own translation API key. It is free and open source (GPL-2.0-or-later): every feature is included and there is no paid version.

> **Version 2.0.0.** Take a full backup before you translate a live site, and translate one page as a trial first.

---

## Contents

- [Why Lingobridge](#why-lingobridge)
- [What gets translated](#what-gets-translated)
- [Translation services](#translation-services)
- [Requirements](#requirements)
- [Installation](#installation)
- [Quick start](#quick-start)
- [Settings](#settings)
- [Existing translations and URL slugs](#existing-translations-and-url-slugs)
- [Translation memory](#translation-memory)
- [WP-CLI](#wp-cli)
- [Configuration in wp-config.php](#configuration-in-wp-configphp)
- [Safety and privacy](#safety-and-privacy)
- [Interface languages](#interface-languages)
- [Known issues and limits](#known-issues-and-limits)
- [Extending Lingobridge](#extending-lingobridge)
- [Development](#development)
- [Project structure](#project-structure)
- [Contributing, security, support](#contributing-security-support)
- [License and trademarks](#license-and-trademarks)

---

## Why Lingobridge

WPML is very good at storing and serving translations: language switchers, hreflang tags, translated URLs and sitemaps. Getting a finished site *into* a new language is the slow part. Lingobridge does that part:

- **One wizard.** Check the setup → choose languages and content → translate one page as a trial → translate the whole site in the background → publish the drafts in one click.
- **Nothing broken is ever written.** Markup, links, shortcodes, block comments, SEO variables and your protected words are replaced by placeholders before translation and checked afterwards. If anything is missing or added, the item fails and the page stays as it was.
- **Your keys, your costs.** Content goes straight from your server to the service you choose. No account, no credits, no data sent to the plugin author.
- **Built for real sites.** Elementor layouts, nested ACF fields, SEO plugins, shops, forms and menus are handled by dedicated adapters, not by translating raw HTML and hoping for the best.

## What gets translated

| Area | Details |
| --- | --- |
| Posts and pages | Every post type WPML translates: title, content, excerpt. Parents before children, so the page tree stays intact. |
| Block editor | Content is translated as HTML; text inside block settings (labels, placeholders, alt texts, buttons) is translated too. |
| Elementor | Widgets, templates, global widgets, Elementor 4 atomic widgets; internal links point to the translated pages. |
| ACF | Text, textarea, WYSIWYG and link fields, also inside repeaters, groups and flexible content. Fields WPML copies or ignores are left to WPML. |
| Custom fields | Fields set to *Translate* in WPML. |
| Yoast SEO | SEO title, meta description, focus and related keyphrases, Open Graph and X texts, breadcrumb title, primary category, term SEO data. |
| All in One SEO | SEO title, description, keyphrases, social texts. |
| Rank Math | Title, description, keywords, social texts; `%variables%` are kept. |
| URL slugs | From the translated title, in Latin letters, English words for every language, or the original slug. Published URLs are never changed. |
| Taxonomies | Categories, tags and custom taxonomies with hierarchy, descriptions and SEO data. |
| Menus | Items point to the translated pages and categories; WPML's language switcher items are not copied. |
| Site texts | WPML String Translation: SEO title templates, breadcrumbs, ACF labels and choices, post type names, widget titles, tagline, shop emails, WPForms and Ninja Forms texts. |
| Images | WPML Media Translation: title, alternative text, caption and description of the images your content uses; pages point to the image copy of their language. |
| WooCommerce | With WooCommerce Multilingual: products, the product's own attributes and variation descriptions after WCML's sync. |
| Forms | Contact Form 7 labels, buttons, messages and emails (form tags and mail tags kept), WPForms and Ninja Forms. |

## Translation services

| Service | Type | Notes |
| --- | --- | --- |
| OpenAI | AI model | Default model `gpt-4.1-mini`; any chat model can be entered. |
| Anthropic Claude | AI model | Default `claude-haiku-4-5`. |
| Google Gemini | AI model | Default `gemini-2.5-flash`. |
| OpenRouter | AI gateway | Many models with one key. |
| DeepSeek, Mistral, Groq | AI model | OpenAI-compatible APIs. |
| Custom endpoint | AI model | Any OpenAI-compatible server, e.g. Ollama or LM Studio (local models, no API cost). |
| DeepL | Translation engine | Free and Pro API; formality supported. |
| Google Cloud Translation | Translation engine | API v2. |
| LibreTranslate | Translation engine | Public or self-hosted server. |

AI models also receive your site description and translation instructions, so they can follow your tone and terminology. DeepL uses them only as background; Google and LibreTranslate ignore them.

## Requirements

- WordPress 6.5 or newer (tested up to 7.2), PHP 7.4 or newer (tested with 8.1 and 8.3)
- **WPML Multilingual CMS**, installed, set up and licensed by you. Lingobridge uses WPML's public API and contains no WPML code.
- Recommended WPML add-ons, depending on what your site uses: String Translation (site texts), Media Translation (images), WooCommerce Multilingual (shop), Yoast SEO Multilingual, ACFML.
- An API key for one of the services above, or a local OpenAI-compatible server.
- PHP `sodium` extension (bundled with PHP 7.2+) for encrypted key storage.

## Installation

**From WordPress.org (recommended).** Go to *Plugins → Add New*, search for *Lingobridge*, install and activate it. You can also download it from its [WordPress.org page](https://wordpress.org/plugins/lingobridge/).

**From a release ZIP.** Download the ZIP, go to *Plugins → Add New → Upload Plugin*, upload it and activate.

**From this repository.**

```bash
cd wp-content/plugins
git clone https://github.com/VOX-Medya/lingobridge.git
wp plugin activate lingobridge
```

The plugin has no runtime dependencies; `composer install` is only needed for development tools.

**Build a clean ZIP** (without tests and development files, using `.distignore`):

```bash
wp dist-archive . ../lingobridge.zip
```

## Quick start

1. Set up WPML and add your languages.
2. Open **Lingobridge → Settings**, choose a translation service, enter your API key and press **Test saved connection**.
3. Optionally describe your site (readers, tone, preferred terms) and list words that must never be translated (brand and product names).
4. Open **Lingobridge → Translate site**:
   1. The check shows whether WPML, your languages and the service are ready.
   2. Choose target languages and content. You see how many characters will be sent.
   3. Translate one page first and look at it (preview and edit links are shown).
   4. Start the job. Categories and images come first, then pages and posts, then menus and site texts. You can close the screen; the job continues in the background. Pause, resume, stop and retry are always available.
5. Open **Jobs & reports**, check every item and press **Publish all drafts**.

## Settings

| Section | Setting | What it does |
| --- | --- | --- |
| Translation service | Service, API key, model, endpoint URL | Which service translates. Keys are stored encrypted; the screen only shows the last characters. |
| | Local servers | Allows endpoints on this server or the local network (off by default, protects against SSRF). |
| Translation style | Site description and translation instructions | Up to 2,000 characters sent to AI services with every request. |
| | Never translate | Brand, product and place names, one per line; they stay exactly as written. |
| | Form of address | Formal, informal or let the translator decide. |
| Defaults for new jobs | Save translations as | Drafts (default), like the original, or published. |
| | Existing translations | Keep them, update outdated ones, or translate again (see below). |
| | URL slugs | Translated, translated in Latin letters, English slug, or original. |
| | Which originals | Published, private, scheduled and/or draft originals. |
| Plugin language | Show Lingobridge in | Language of the plugin's own screens, independent of the WordPress language. |
| Advanced | Translation memory | Reuse earlier translations of the same text (saves cost). |
| | Debug log | Writes errors to the PHP error log when `WP_DEBUG_LOG` is on. No content or keys are logged. |
| | Clean up when uninstalling | Deletes settings, keys, jobs and memory. Translated pages always stay. |

## Existing translations and URL slugs

**Existing translations**

- **Keep them** (default): only missing translations are created.
- **Update outdated ones:** a translation is updated when its original changed since Lingobridge wrote it. Pages and menus that were edited by hand are kept. WPML duplicates are translated and lose their duplicate mark.
- **Translate again:** every translation is written again, also hand-edited ones.

**URL slugs**

- **Translated slug** from the translated title, **Latin letters** for Russian, Arabic, Chinese and others, **English slug** (English words in the URL of every language: the slug of the English translation, or the title translated into English), or **Original**.
- The slug of a published translation is never changed, so existing URLs keep working. Only an unpublished draft that still carries the original's slug gets a new one.

## Translation memory

Every text a service returns is stored with its language pair and reused, so the same sentence is never paid for twice. The **Memory** screen (administrators only) lets you search, filter by language pair, edit and delete entries. An edited entry must keep its markup placeholders (`<x1/>`); it is then used by every later translation, also by *Translate again*, and a new service answer never replaces it. Translated pages change only when they are translated again.

## WP-CLI

```bash
# Translate the whole site into English and German as user "admin"
wp lingobridge translate --langs=en,de --user=admin

# Only pages and products, leave menus out, publish at once, update outdated translations
wp lingobridge translate --langs=fr --post-types=page,product --no-menus --status=publish --existing=outdated --user=admin

# Process queued jobs (useful from a server cron instead of WP-Cron)
wp lingobridge run

# Show recent jobs or one job
wp lingobridge status
wp lingobridge status 12
```

Options of `translate`: `--langs` (required, WPML codes), `--post-types`, `--taxonomies`, `--[no-]menus`, `--[no-]strings` (site texts), `--[no-]media` (image texts), `--status=draft|publish|source`, `--existing=skip|outdated|overwrite`, `--user`. The command exits with code 1 if any item failed.

## Configuration in wp-config.php

```php
// API keys (always win over keys saved in the settings screen)
define( 'LINGOBRIDGE_API_KEY_OPENAI', 'sk-...' );
define( 'LINGOBRIDGE_API_KEY_ANTHROPIC', '...' );
define( 'LINGOBRIDGE_API_KEY_DEEPL', '...' );
// Other services: LINGOBRIDGE_API_KEY_GEMINI, _GOOGLE, _OPENROUTER, _DEEPSEEK, _MISTRAL, _GROQ, _CUSTOM, _LIBRETRANSLATE

// Own encryption key for stored API keys (default: derived from your WordPress salts)
define( 'LINGOBRIDGE_ENCRYPTION_KEY', 'a-long-random-string' );

// Hide every support link and the support banner
define( 'LINGOBRIDGE_DONATE_URL', '' );
```

## Safety and privacy

- **Placeholders and validation.** HTML tags, comments and block comments, shortcodes, URLs, e-mail addresses, `%%yoast%%`, `#aioseo`, `%rankmath%`, `{placeholders}` and protected terms become `<x1/>`-style placeholders. Each must come back exactly once. A service answer that adds HTML, attributes or shortcodes that were not in the original is rejected, so a service cannot inject `<script>` or `onerror=` into your pages.
- **No half results.** Failed items are never written, and the source text is never saved as a "translation". Long pages are split at block boundaries, and items that keep crashing are marked failed after five attempts.
- **Permissions.** All REST routes check capabilities (`lingobridge_translate` or `manage_options`, plus `edit_post` for single pages). Users who may not publish only produce drafts.
- **Keys.** Stored encrypted with libsodium `secretbox`, never printed, never logged, or defined in `wp-config.php`.
- **Data flow.** Nothing is sent until you start a translation or test the connection. Only the selected text, language pair and your optional site description go to the service you chose; your key goes only to that service. Nothing is sent to the plugin author. No tracking, no remote updates, no external scripts, fonts or styles.

The full list of services with their terms and privacy policies is in [readme.txt](readme.txt) under *External services*.

## Interface languages

The plugin's screens are available in **English, Turkish, German, French, Spanish, Italian, Portuguese (Brazil), Russian and Arabic**. By default they follow the WordPress language of the user. Under **Settings → Plugin language** you can show Lingobridge in another language than WordPress, for example in English on a Turkish site. Arabic is shown right to left.

To add a language, copy `languages/lingobridge.pot` to `lingobridge-{locale}.po`, translate it, then build the binary and JavaScript files:

```bash
wp i18n make-mo languages
wp i18n make-php languages
wp i18n make-json languages --no-purge
```

and add the locale with the `lingobridge_interface_languages` filter (or send a pull request).

## Known issues and limits

Known open points, with their workarounds, are listed in **[docs/KNOWN-ISSUES.md](docs/KNOWN-ISSUES.md)**. The most important ones:

- Category translations edited by hand can be overwritten by *Update outdated ones* (pages and menus are protected).
- Choosing *Drafts* does not turn an already published translation back into a draft when it is updated.
- A trial translation and a WP-CLI run started at the same moment can translate the same page twice.
- Not yet tested with WPML String Translation, Yoast SEO Multilingual, ACF Pro and Elementor Pro on a full test matrix, and not on WordPress multisite networks.

## Extending Lingobridge

Filters:

| Filter | Purpose |
| --- | --- |
| `lingobridge_post_adapters` | Add a `Content\PostAdapter` for another page builder, SEO or field plugin. |
| `lingobridge_elementor_widgets` | Map Elementor widget types to their text settings. |
| `lingobridge_block_attributes` | Block attributes to translate, per block name. |
| `lingobridge_translated_custom_fields` | Custom field keys to translate. |
| `lingobridge_meta_denylist` | Meta keys that are never copied to translations. |
| `lingobridge_post_segments` | Change the segments of a post before translation. |
| `lingobridge_job_units` | Change the list of items of a job. |
| `lingobridge_provider_definitions`, `lingobridge_make_provider` | Add or replace a translation service. |
| `lingobridge_deepl_target_code` | Map a WPML language code to a DeepL target code. |
| `lingobridge_interface_languages` | Languages offered for the plugin's screens. |
| `lingobridge_donate_url` | Support page URL; an empty string hides all support links. |

Actions: `lingobridge_post_translated` (after a post was written), `lingobridge_job_finished` (after a job ended).

Signatures and examples: **[docs/HOOKS.md](docs/HOOKS.md)**.

## Development

```bash
composer install                                   # PHPUnit 9, PHPCS + WordPress Coding Standards
vendor/bin/phpcs                                   # coding standards (phpcs.xml.dist)
LINGOBRIDGE_WP_DIR=/path/to/wordpress vendor/bin/phpunit
```

Unit and integration tests run against a real WordPress installation with a WPML test double (`tests/fixtures/wpml-mock.php`) and a fake translation service, because WPML cannot be downloaded in CI. End-to-end tests with your own licensed WPML, Elementor, ACF, WooCommerce and SEO plugins run in Docker: see [tests/e2e/README.md](tests/e2e/README.md). Architecture notes are in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), the testing guide in [docs/TESTING.md](docs/TESTING.md).

Icons are built into `views/icons.php` with `php bin/build-icons.php /path/to/mx-icons/assets/icons`.

## Project structure

```
lingobridge.php        Plugin header, constants, autoloader
uninstall.php          Clean-up (only when chosen in Settings)
src/
  Text/                Segment, Masker (placeholders), Markup, HtmlChunker, SlugMaker
  Translation/         Pipeline (batch, validate, split, retry), Memory
  Providers/           OpenAI-compatible, Anthropic, Gemini, DeepL, Google, LibreTranslate, Registry
  Content/             PostAdapter, Context, Links, Media, BlockAttributes, Adapters/*
  Writer/              PostWriter, TermWriter, MenuWriter, MediaWriter, StringWriter, MetaCopier
  Jobs/                JobRepository, Inventory, Runner, Scheduler, JobService
  Wpml/                The only class that talks to WPML
  Rest/                REST API for the admin screens and the memory screen
  Admin/               Screens, icons, support card
  Cli/                 WP-CLI commands
  I18n.php             Interface language of the plugin's screens
assets/                Admin JavaScript (no build step) and CSS
views/                 Settings screen, icon sprite
languages/             POT, translations (.po/.mo/.l10n.php) and JavaScript translations (.json)
tests/                 unit/, integration/, fixtures/, e2e/ (Docker)
docs/                  Architecture, hooks, testing guide, known issues
```

## Contributing, security, support

- Read **[CONTRIBUTING.md](CONTRIBUTING.md)** before sending a pull request.
- Report security problems privately as described in **[SECURITY.md](SECURITY.md)**, not in public issues.
- Lingobridge is free. If it saves you time, you can support its development at [Buy Me a Coffee](https://buymeacoffee.com/mehmetaksoy).

## License and trademarks

GPL-2.0-or-later, see [LICENSE](LICENSE). Icons: [MX Icons](https://github.com/ig-imanish/mx-icons), MIT License ([licenses/mx-icons.txt](licenses/mx-icons.txt)).

WPML, Yoast SEO, All in One SEO, Rank Math, Elementor, ACF, WooCommerce, Contact Form 7, WPForms, Ninja Forms and the names of the translation services are trademarks of their owners. Lingobridge is not affiliated with or endorsed by them and contains none of their code.
