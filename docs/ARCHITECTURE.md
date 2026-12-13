# Architecture

Lingobridge is a plain PHP plugin (PHP 7.4+, no Composer runtime dependencies, PSR-4-style autoloader in `src/Autoloader.php`) with vanilla JavaScript admin screens (no build step).

## Flow of a translation job

```
Wizard / WP-CLI ──► JobService::create()
                      └─ Inventory: terms, images, posts (parents first), menus, site texts ──► job items (DB)
Scheduler (Action Scheduler or WP-Cron, plus REST "tick" while the screen is open, or `wp lingobridge run`)
  └─ Runner: claims items atomically (lock token), runs them as the job's creator, time-boxed
       └─ Writer (Term/Post/Menu/Media/String)
            ├─ Adapters extract Segments  (core fields, blocks, Elementor, ACF, SEO plugins, Woo, forms…)
            ├─ Pipeline: memory lookup → dedupe → mask → batch → Provider → validate → unmask → retry/split
            └─ write translation through WPML (or String Translation / Media Translation), keep hashes for change detection
  └─ Links::finish(): repair links between pages translated in the same job
JobService: pause / resume / stop / retry, "publish all drafts", report
```

## Main parts

| Folder | Responsibility |
| --- | --- |
| `src/Text` | `Segment` (one text with format, context, limits), `Masker` (turns markup, URLs, shortcodes, variables and protected terms into `<x1/>` placeholders and checks them on the way back), `Markup` (rejects markup the service added), `HtmlChunker` (splits long HTML at block boundaries), `SlugMaker`. |
| `src/Translation` | `Pipeline` batches segments per provider limits, uses the translation memory, retries single items, splits answers that were cut off and never returns the source as a translation. `Memory` / `MemoryStore` keep translations per language pair (own table). |
| `src/Providers` | One class per service family; `AbstractLlm` builds the prompt (rules, site description, formality) for AI models. Errors are typed (`ProviderError`): auth and quota pause the job, rate limit / server / network errors retry with back-off. `Registry` holds definitions and builds providers. |
| `src/Content` | `PostAdapter` interface and adapters: Elementor, ACF, Yoast, Rank Math, AIOSEO, WPML custom fields, WooCommerce, Contact Form 7. `Context` maps IDs and URLs to the target language, `Links` repairs links, `Media` maps image IDs. |
| `src/Writer` | Writes posts, terms, menus, image texts and site texts. Decides skip / update / overwrite from source and target hashes (hand edits are kept), checks capabilities, copies other meta (`MetaCopier`). |
| `src/Jobs` | Tables `lingobridge_jobs`, `lingobridge_job_items`; `Inventory`, `Runner`, `Scheduler`, `JobService`. |
| `src/Wpml` | The only class that talks to WPML (public hooks and reads of `icl_translations`). |
| `src/Rest` | REST API (`lingobridge/v1`) for the wizard, jobs, report, trial, connection test and memory screen. Every route has a `permission_callback`. |
| `src/Admin`, `views/`, `assets/` | Screens, icon sprite, support card; JavaScript uses `wp-api-fetch` and `wp-i18n`, renders with `textContent` only. |
| `src/Cli` | `wp lingobridge translate|run|status`. |
| `src/I18n.php` | Interface language of the plugin's screens, independent of the WordPress language. |
| `src/Secrets.php` | API keys encrypted with libsodium `secretbox`, or from `wp-config.php` constants. |

## Data

| Storage | Content |
| --- | --- |
| Option `lingobridge_settings` | Settings (service, models, style, defaults, plugin language…). |
| Option `lingobridge_secrets` | Encrypted API keys. |
| Table `{prefix}lingobridge_jobs` / `_job_items` | Jobs, items, status, attempts, notes. |
| Table `{prefix}lingobridge_tm` | Translation memory. |
| Post / term meta `_lingobridge_*` | Source and target hashes, hash version, kept image fields. |
| Option `lingobridge_string_records` | Hashes of site texts written by the plugin. |

Uninstall removes all of this only when *Clean up when uninstalling* is on. Translated content is never deleted.

## Design rules

1. Never write something that did not translate correctly; a failed item leaves the target untouched.
2. Never overwrite a hand edit unless the user chose *Translate again*.
3. Never change a published URL.
4. Only `src/Wpml` knows WPML internals; adapters use its methods.
5. No remote calls except to the chosen translation service; no tracking, no remote assets.
