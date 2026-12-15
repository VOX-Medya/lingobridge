# Changelog

## Unreleased
- The author's name ("Mehmet Aksoy") on the Plugins screen, the support card and the footer links to Lingobridge's project page: https://mehmetaksoy.dev/open-source/#lingobridge (`LINGOBRIDGE_AUTHOR_URL`).
- "Support the project" links open Buy Me a Coffee (buymeacoffee.com/mehmetaksoy): `LINGOBRIDGE_DONATE_URL`, readme.txt's Donate link and the READMEs. The author's name links to mehmetaksoy.dev on the Plugins screen, the support card and the footer, and opens in a new tab; `LINGOBRIDGE_AUTHOR_URL` or the `lingobridge_author_url` filter changes that address in one place.

## 2.0.0
- First stable release. Same code as 2.0.0-alpha.7; the version number, readme and documentation no longer call it an alpha. `readme.txt` names the WordPress.org contributor and has a stable tag.

## 2.0.0-alpha.7
- Change: plugin name is now "Lingobridge – AI Translator for WPML" (product name first, "for WPML" last, as WordPress.org's trademark guideline asks); the descriptions and every README state at the top that WPML is required.
- New: plugin language setting (Settings → Plugin language). The plugin's screens can be shown in another language than WordPress; with no choice they follow the user's WordPress language as before. Right-to-left languages get `dir="rtl"` on the plugin's screens.
- New: interface translations for German, French, Spanish, Italian, Brazilian Portuguese, Russian and Arabic, next to English and Turkish (PHP and JavaScript strings, .po/.mo/.l10n.php/.json).
- New: filter `lingobridge_interface_languages`.
- Change: the plugin's admin screens use the full width of the screen instead of a 1180 px maximum.
- Docs: README in nine languages; hooks reference, architecture, testing guide, known issues, contributing and security policy.

## 2.0.0-alpha.6
- New: Translation memory screen. Every stored translation can be searched, filtered by language pair, edited and deleted. Edited texts keep their markup placeholders and are used by later translations.
- New: "English slug" option. Pages, posts and categories in any language (for example Arabic or Russian) get English words in their URL: the slug of the existing English translation, or the title translated into English.
- New: choice cards show their explanation in a small info pop-up instead of inside the card; the support card on the settings screen sits in its own column. "About your site" is now "Site description and translation instructions", with an example, a character counter and a note on which services use it.
- Fix: published translations keep their URL slug on "Update outdated ones" and "Translate again"; only an unpublished translation whose slug is still the original's gets a new one. Category slugs are kept.
- Fix: WPML duplicates are translated instead of skipped, and their duplicate mark is removed so WPML no longer copies the original over them.
- Fix: Rank Math `%variables%` are kept in site texts.
- Fix: pages whose links were repaired at the end of a job are no longer taken for hand edits on the next "Update outdated ones".
- Fix: change detection now includes shop and form fields for translations written by this version (older translations are still recognised), and every text of an image (title, alt text, caption, description).
- Fix: an empty alt text or caption of a WPML image copy is translated, while texts written by hand on the copy are kept, also on later updates.
- Fix: memory entries edited by hand are used by "Translate again" too, and a new service answer never replaces them.
- Change: products and forms translated by an older version are translated once more on the first "Update outdated ones" (unless edited by hand), because the older change detection did not cover their shop and form fields.
- Fix: ACF text fields that WPML copies or ignores are left to WPML.
- Fix: images are only pointed at their language's copies for users who may edit the translation.
- Fix: images of gallery blocks point at the images of the language.
- Fix: site texts whose translation equals the original are saved, so they are not sent again on every run; records of parallel runs are merged instead of overwritten.
- Fix: a note in the report when WooCommerce Multilingual did not create a product's variations.

## 2.0.0-alpha.5
- New: images (WPML Media Translation). The title, alternative text, caption and description of the images the translated content uses (featured image, block editor and Elementor images, product images and galleries) are translated into WPML's copy of each image. Titles made from file names are left alone. Translated pages, products and Elementor widgets point at the images of their language. New choice "Images" in the wizard, `--[no-]media` in WP-CLI.
- New: WooCommerce with WooCommerce Multilingual. Products are synchronised by WooCommerce Multilingual right after translation (variations, prices, stock, global attributes), then the names and values of a product's own attributes and the descriptions of its variations are translated. Variations are no longer separate job items. Global attribute names and shop texts (emails, checkout notes) are translated as site texts; address endpoints and slugs are not.
- New: forms. Contact Form 7: labels, button texts and placeholders, messages, and the subject and body of the emails, with form tags and mail tags kept. WPForms and Ninja Forms: labels, choices, descriptions, buttons, confirmation and email texts as site texts; redirect addresses and email addresses stay, and texts of deleted forms are skipped.
- Fix: `{placeholders}` of WooCommerce emails and form plugins (`{site_title}`, `{field:name}`, `{field_id="1"}`) are kept and templates made only of them are not sent.

## 2.0.0-alpha.4
- New: site texts of WPML String Translation are translated in the same job (new choice "Site texts" in the wizard, `--[no-]strings` in WP-CLI): SEO title templates and breadcrumb texts (Yoast SEO, All in One SEO), ACF field labels and choices, content type names, widget titles and the site tagline. Date and time formats, URL slugs, addresses, brand names and templates made only of placeholders are left alone; `%%placeholders%%` are kept. Texts are written through String Translation itself, and the rule for existing translations applies as for pages: hand edits stay unless "Translate again" is chosen.
- New: support banner on the plugin's own screens, shown after a finished site translation and closable for good; a support link in the footer of the plugin's screens and on the Plugins screen. All link to https://mehmetaksoy.dev/ and can be hidden with `LINGOBRIDGE_DONATE_URL` set to an empty string.

## 2.0.0-alpha.3
- Fix: menus were read together with the language switcher items WPML adds at display time, and those were saved into the translated menus, where they showed as empty links. Only stored items are copied now, and "Update outdated ones" removes the copies an older version saved.

## 2.0.0-alpha.2
- Fix: with WPML String Translation active, WPML's page builder integration rebuilt Elementor translations from the original, so translated pages showed the original language. Written translations are now marked as edited with the WordPress editor, which WPML leaves alone.
- "Update outdated ones" repairs translations whose Elementor texts were put back to the original, from the translation memory without new service calls.

## 2.0.0-alpha.1
- Complete rewrite as a free, open-source plugin (formerly a private, paid plugin).
- HTML-safe translation pipeline with placeholder validation; failed items are never written.
- Background jobs with pause, resume, retry and report; WP-CLI commands.
- Elementor, Gutenberg block settings, ACF (nested), WPML custom fields, Yoast SEO, All in One SEO, Rank Math, slugs, categories, menus.
- New admin screens with local MX Icons (MIT), mobile and right-to-left support, accessible dialogs instead of browser pop-ups.
- Licensing, remote updates, Tailwind CDN and IP lookup calls removed.
