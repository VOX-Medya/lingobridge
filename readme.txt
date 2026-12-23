=== Lingobridge – AI Translator for WPML ===
Contributors: mehmetaksoyq
Donate link: https://buymeacoffee.com/mehmetaksoy
Tags: translation, wpml, multilingual, seo, elementor
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 2.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

AI translation add-on for WPML: translate a finished WPML site in one go, with Elementor, ACF, SEO fields, slugs and menus. Your own API key.

== Description ==

**Requires WPML Multilingual CMS.** Lingobridge is a translation add-on for WPML: it translates a whole WordPress site with your own translation API key and stores the result in your WPML installation. It is built for the moment a site is finished and needs to go multilingual: one wizard, background processing, a clear report, and nothing written unless it translated correctly.

**What gets translated**

* Pages, posts and every post type WPML translates
* Gutenberg and classic content, translated as HTML so markup, links, shortcodes and block comments stay intact
* Text inside block settings (labels, placeholders, alt texts…)
* Elementor widgets, templates and global widget references
* ACF text, textarea, WYSIWYG and link fields, including repeaters, groups and flexible content
* Custom fields set to "Translate" in WPML
* Yoast SEO: SEO title, meta description, focus and related keyphrases, Open Graph and X texts, breadcrumb title, primary category, term SEO data
* All in One SEO: SEO title, description, keyphrases and social texts
* Rank Math: title, description, keywords and social texts
* URL slugs, from the translated title (optionally in Latin letters)
* Categories, tags and custom taxonomies with hierarchy and descriptions
* Menus, with links pointing to the translated pages and categories
* Site texts kept by WPML String Translation: SEO title templates and breadcrumb texts, ACF field labels and choices, content type names, widget titles, the site tagline, shop emails and WPForms / Ninja Forms texts
* Images with WPML Media Translation: title, alternative text, caption and description of the images your pages and products use
* WooCommerce products with WooCommerce Multilingual, including the product's own attributes and variation descriptions
* Contact Form 7 forms: labels, buttons, messages and emails, with form tags kept

**How it works**

1. Check: the wizard confirms WPML, your languages and your translation service are ready.
2. Choose languages and content. You see how much text will be translated.
3. Optionally translate one page first to check quality.
4. Start. Categories and images are translated first, then pages and posts (parents before children), then menus and site texts. You can close the screen; the job continues in the background, and you can pause, resume or retry failed items.
5. Review the drafts and publish them in one click.

**Safe by design**

* Markup, URLs, e-mail addresses, shortcodes, SEO variables (%%title%%, #post_title) and your "never translate" terms are replaced by placeholders before translation and checked afterwards.
* If a translation comes back incomplete or broken, the item is marked as failed and nothing is written. Source text is never saved as a "translation".
* Existing translations are kept by default. You can update only outdated ones: pages and posts edited by hand and existing menus are kept, categories are updated when their original changed.
* API keys are stored encrypted, or can be defined in wp-config.php.

**Translation services**

OpenAI, Anthropic Claude, Google Gemini, DeepL, Google Cloud Translation, OpenRouter, DeepSeek, Mistral, Groq, LibreTranslate, and any OpenAI-compatible endpoint such as Ollama or LM Studio (local models, no API cost).

**Requirements**

WPML Multilingual CMS (installed and licensed by you). This plugin uses WPML's public API and does not include any WPML code. For Yoast SEO, WPML's free Yoast SEO Multilingual add-on is recommended.

Lingobridge screens are translated through translate.wordpress.org. They follow your WordPress language by default. To choose another language, go to Settings → Plugin language, which lists the languages installed on your site.

Lingobridge is free and open source. Every feature is included; there is no paid version.

The icons on the plugin's screens are from [MX Icons](https://github.com/ig-imanish/mx-icons) (MIT License, see licenses/mx-icons.txt). They ship with the plugin; no font, script or style is loaded from another server.

WPML, Yoast SEO, All in One SEO, Rank Math, Elementor and ACF are trademarks of their owners. This plugin is not affiliated with or endorsed by them.

== External services ==

Lingobridge sends the text you choose to translate to the translation service you select in Settings. Nothing is sent until you start a translation or press "Test saved connection". What is sent: the text of the selected content (titles, content, SEO fields, category names, menu labels, with markup replaced by placeholders), the source and target language, and the optional site description and tone you enter in Settings. Your API key is sent to that service only, to authenticate. No data is sent to the plugin author.

* OpenAI – https://api.openai.com – [Terms](https://openai.com/policies/terms-of-use/), [Privacy](https://openai.com/policies/privacy-policy/)
* Anthropic – https://api.anthropic.com – [Terms](https://www.anthropic.com/legal/commercial-terms), [Privacy](https://www.anthropic.com/legal/privacy)
* Google Gemini – https://generativelanguage.googleapis.com – [Terms](https://ai.google.dev/gemini-api/terms), [Privacy](https://policies.google.com/privacy)
* DeepL – https://api.deepl.com and https://api-free.deepl.com – [Terms](https://www.deepl.com/pro-license), [Privacy](https://www.deepl.com/privacy)
* Google Cloud Translation – https://translation.googleapis.com – [Terms](https://cloud.google.com/terms), [Privacy](https://policies.google.com/privacy)
* OpenRouter – https://openrouter.ai – [Terms](https://openrouter.ai/terms), [Privacy](https://openrouter.ai/privacy)
* DeepSeek – https://api.deepseek.com – [Terms](https://platform.deepseek.com/downloads/DeepSeek%20Open%20Platform%20Terms%20of%20Service.html), [Privacy](https://platform.deepseek.com/downloads/DeepSeek%20Privacy%20Policy.html)
* Mistral AI – https://api.mistral.ai – [Terms](https://mistral.ai/terms), [Privacy](https://mistral.ai/terms#privacy-policy)
* Groq – https://api.groq.com – [Terms](https://groq.com/terms-of-use/), [Privacy](https://groq.com/privacy-policy/)
* LibreTranslate – the server URL you enter (default https://libretranslate.com) – terms and privacy of the server you choose
* OpenAI-compatible endpoint – the URL you enter (for example a local Ollama server) – terms and privacy of that server

== Installation ==

1. Install and set up WPML and add your languages.
2. Install Lingobridge and activate it.
3. Go to Lingobridge → Settings, choose a translation service and enter your API key. Press "Test saved connection".
4. Optionally describe your site and list words that must never be translated.
5. Go to Lingobridge → Translate site and follow the wizard.

From the command line: `wp lingobridge translate --langs=en,de --user=admin`

== Frequently Asked Questions ==

= Do I need WPML? =

Yes. Lingobridge stores translations in WPML so language switchers, hreflang, sitemaps and language URLs keep working. You need your own WPML licence.

= Does it use WPML translation credits? =

No. You use your own translation service account and key.

= What happens to translations I already made? =

By default they are kept. You can choose to update only translations whose original changed (pages and posts edited by hand and existing menus are kept; categories follow their original), or translate everything again.

= Is my content safe if the translation service makes a mistake? =

Each item is checked: all placeholders for markup and protected words must come back exactly once. If anything is missing, the item fails and nothing is written for it.

= Can I add my own Elementor widgets or fields? =

Yes, with filters: `lingobridge_elementor_widgets`, `lingobridge_block_attributes`, `lingobridge_post_adapters`, `lingobridge_translated_custom_fields`, `lingobridge_provider_definitions` and `lingobridge_make_provider`.

== Screenshots ==

1. The wizard checks WPML, your languages and your translation service, shows how much text will be translated, and lets you choose the languages, the content and how translations are saved.
2. The whole site is translated in the background. You can pause, stop or leave the screen at any time.
3. The report lists every item with its language and status. Publish all drafts in one click, or retry the items that failed.
4. Translation memory: search, edit and delete earlier translations. Your corrections are reused by later translations.
5. Settings: choose a translation service and use your own API key, saved encrypted or defined in wp-config.php.
6. Translation style: describe your site, list the words that must never be translated and choose the form of address.

== Changelog ==

= 2.0.0 =
First release of the free, open-source rewrite.

* Translates pages, posts and every post type WPML translates, with Gutenberg blocks, Elementor, ACF, custom fields, Yoast SEO, All in One SEO and Rank Math data, URL slugs, categories, menus, images (WPML Media Translation), WooCommerce products (WooCommerce Multilingual), Contact Form 7, WPForms and Ninja Forms, and the site texts of WPML String Translation.
* HTML-safe translation pipeline with placeholder validation: nothing broken is ever written, and markup a service adds is rejected.
* Background jobs with pause, resume, stop, retry and a report; one-page trial; "publish all drafts"; WP-CLI commands.
* Existing translations: keep, update outdated ones (hand edits kept) or translate again. Published URLs are never changed; "English slug" option.
* Translation memory with a screen to search, edit and delete entries.
* Services: OpenAI, Anthropic, Gemini, DeepL, Google Cloud Translation, OpenRouter, DeepSeek, Mistral, Groq, LibreTranslate and any OpenAI-compatible endpoint.
* Full-width, mobile-friendly screens support right-to-left layouts. Translations come through translate.wordpress.org and follow the WordPress language or the "Plugin language" setting, which lists languages installed on the site.
* No licensing, no remote updates, no tracking; API keys stored encrypted.
