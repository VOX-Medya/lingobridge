# Lingobridge – KI-Übersetzer für WPML

[English](README.md) · [Türkçe](README.tr.md) · **Deutsch** · [Français](README.fr.md) · [Español](README.es.md) · [Italiano](README.it.md) · [Português (Brasil)](README.pt-BR.md) · [Русский](README.ru.md) · [العربية](README.ar.md)

**[Von WordPress.org herunterladen](https://wordpress.org/plugins/lingobridge/)**

> **Erfordert WPML.** Lingobridge ist eine Übersetzungserweiterung für das Plugin WPML Multilingual CMS. Es füllt die Sprachen Ihrer WPML-Website mit KI- oder maschinellen Übersetzungen und funktioniert nicht ohne WPML, das Sie selbst installieren und lizenzieren.

Übersetzen Sie eine fertige WordPress-Website in einem Durchgang in neue Sprachen: Seiten und Beiträge, Elementor, Gutenberg-Blöcke, ACF-Felder, Daten von Yoast SEO / All in One SEO / Rank Math, URL-Titelformen (Slugs), Kategorien, Menüs, Bilder, WooCommerce-Produkte, Formulare und die Website-Texte aus WPML String Translation. Lingobridge nutzt Ihre eigene WPML-Installation und Ihren eigenen API-Schlüssel für die Übersetzung. Das Plugin ist kostenlos und Open Source (GPL-2.0-or-later): Alle Funktionen sind enthalten, und es gibt keine kostenpflichtige Version.

> **Version 2.0.0.** Erstellen Sie ein vollständiges Backup, bevor Sie eine Live-Website übersetzen, und übersetzen Sie zuerst eine Seite zur Probe.

---

## Inhalt

- [Warum Lingobridge](#warum-lingobridge)
- [Was übersetzt wird](#was-übersetzt-wird)
- [Übersetzungsdienste](#übersetzungsdienste)
- [Voraussetzungen](#voraussetzungen)
- [Installation](#installation)
- [Schnellstart](#schnellstart)
- [Einstellungen](#einstellungen)
- [Vorhandene Übersetzungen und URL-Titelformen](#vorhandene-übersetzungen-und-url-titelformen)
- [Übersetzungsspeicher](#übersetzungsspeicher)
- [WP-CLI](#wp-cli)
- [Konfiguration in wp-config.php](#konfiguration-in-wp-configphp)
- [Sicherheit und Datenschutz](#sicherheit-und-datenschutz)
- [Sprachen der Oberfläche](#sprachen-der-oberfläche)
- [Bekannte Probleme und Grenzen](#bekannte-probleme-und-grenzen)
- [Lingobridge erweitern](#lingobridge-erweitern)
- [Entwicklung](#entwicklung)
- [Projektstruktur](#projektstruktur)
- [Mitwirken, Sicherheit, Support](#mitwirken-sicherheit-support)
- [Lizenz und Marken](#lizenz-und-marken)

---

## Warum Lingobridge

WPML ist sehr gut darin, Übersetzungen zu speichern und auszuliefern: Sprachumschalter, hreflang-Tags, übersetzte URLs und Sitemaps. Der langsame Teil ist es, eine fertige Website überhaupt erst *in* eine neue Sprache zu bringen. Genau diesen Teil übernimmt Lingobridge:

- **Ein Assistent.** Einrichtung prüfen → Sprachen und Inhalte wählen → eine Seite zur Probe übersetzen → die ganze Website im Hintergrund übersetzen → die Entwürfe mit einem Klick veröffentlichen.
- **Es wird nie etwas Kaputtes geschrieben.** Markup, Links, Shortcodes, Blockkommentare, SEO-Variablen und Ihre geschützten Wörter werden vor der Übersetzung durch Platzhalter ersetzt und danach geprüft. Fehlt etwas oder ist etwas hinzugekommen, schlägt das Element fehl, und die Seite bleibt, wie sie war.
- **Ihre Schlüssel, Ihre Kosten.** Inhalte gehen direkt von Ihrem Server an den Dienst, den Sie wählen. Kein Konto, keine Credits, keine Daten an den Plugin-Autor.
- **Für echte Websites gebaut.** Elementor-Layouts, verschachtelte ACF-Felder, SEO-Plugins, Shops, Formulare und Menüs werden von eigenen Adaptern verarbeitet, statt rohes HTML zu übersetzen und auf das Beste zu hoffen.

## Was übersetzt wird

| Bereich | Details |
| --- | --- |
| Beiträge und Seiten | Jeder Inhaltstyp, den WPML übersetzt: Titel, Inhalt, Textauszug. Übergeordnete Seiten vor untergeordneten, damit der Seitenbaum erhalten bleibt. |
| Block-Editor | Inhalte werden als HTML übersetzt; Texte in Blockeinstellungen (Beschriftungen, Platzhalter, Alternativtexte, Buttons) werden ebenfalls übersetzt. |
| Elementor | Widgets, Vorlagen, globale Widgets, Atomic Widgets von Elementor 4; interne Links verweisen auf die übersetzten Seiten. |
| ACF | Text-, Textbereich-, WYSIWYG- und Link-Felder, auch innerhalb von Repeatern, Gruppen und flexiblen Inhalten. Felder, die WPML kopiert oder ignoriert, bleiben WPML überlassen. |
| Individuelle Felder | Felder, die in WPML auf *Übersetzen* (*Translate*) gesetzt sind. |
| Yoast SEO | SEO-Titel, Meta-Beschreibung, Fokus- und verwandte Keyphrases, Open-Graph- und X-Texte, Breadcrumb-Titel, primäre Kategorie, SEO-Daten von Begriffen. |
| All in One SEO | SEO-Titel, Beschreibung, Keyphrases, Social-Media-Texte. |
| Rank Math | Titel, Beschreibung, Keywords, Social-Media-Texte; `%variables%` bleiben erhalten. |
| URL-Titelformen | Aus dem übersetzten Titel, in lateinischen Buchstaben, englische Wörter für jede Sprache oder die Titelform des Originals. Veröffentlichte URLs werden nie geändert. |
| Taxonomien | Kategorien, Schlagwörter und eigene Taxonomien mit Hierarchie, Beschreibungen und SEO-Daten. |
| Menüs | Einträge verweisen auf die übersetzten Seiten und Kategorien; die Sprachumschalter-Einträge von WPML werden nicht kopiert. |
| Website-Texte | WPML String Translation: SEO-Titelvorlagen, Breadcrumbs, ACF-Beschriftungen und -Auswahlwerte, Namen von Inhaltstypen, Widget-Titel, Untertitel, Shop-E-Mails, Texte von WPForms und Ninja Forms. |
| Bilder | WPML Media Translation: Titel, Alternativtext, Beschriftung und Beschreibung der Bilder, die Ihre Inhalte verwenden; Seiten verweisen auf die Bildkopie ihrer Sprache. |
| WooCommerce | Mit WooCommerce Multilingual: Produkte, die eigenen Eigenschaften des Produkts und Variantenbeschreibungen nach der Synchronisierung durch WCML. |
| Formulare | Beschriftungen, Buttons, Meldungen und E-Mails von Contact Form 7 (Formular-Tags und Mail-Tags bleiben erhalten), WPForms und Ninja Forms. |

## Übersetzungsdienste

| Dienst | Art | Hinweise |
| --- | --- | --- |
| OpenAI | KI-Modell | Standardmodell `gpt-4.1-mini`; jedes Chat-Modell kann eingetragen werden. |
| Anthropic Claude | KI-Modell | Standard `claude-haiku-4-5`. |
| Google Gemini | KI-Modell | Standard `gemini-2.5-flash`. |
| OpenRouter | KI-Gateway | Viele Modelle mit einem Schlüssel. |
| DeepSeek, Mistral, Groq | KI-Modell | OpenAI-kompatible APIs. |
| Eigener Endpunkt | KI-Modell | Jeder OpenAI-kompatible Server, z. B. Ollama oder LM Studio (lokale Modelle, keine API-Kosten). |
| DeepL | Übersetzungsmaschine | Free- und Pro-API; Anredeform wird unterstützt. |
| Google Cloud Translation | Übersetzungsmaschine | API v2. |
| LibreTranslate | Übersetzungsmaschine | Öffentlicher oder selbst gehosteter Server. |

KI-Modelle erhalten zusätzlich Ihre Website-Beschreibung und Ihre Übersetzungsanweisungen, damit sie Ihren Ton und Ihre Terminologie treffen. DeepL nutzt sie nur als Hintergrundinformation; Google und LibreTranslate ignorieren sie.

## Voraussetzungen

- WordPress 6.5 oder neuer (getestet bis 7.2), PHP 7.4 oder neuer (getestet mit 8.1 und 8.3)
- **WPML Multilingual CMS**, von Ihnen installiert, eingerichtet und lizenziert. Lingobridge nutzt die öffentliche API von WPML und enthält keinen WPML-Code.
- Empfohlene WPML-Erweiterungen, je nachdem, was Ihre Website verwendet: String Translation (Website-Texte), Media Translation (Bilder), WooCommerce Multilingual (Shop), Yoast SEO Multilingual, ACFML.
- Ein API-Schlüssel für einen der oben genannten Dienste oder ein lokaler OpenAI-kompatibler Server.
- PHP-Erweiterung `sodium` (seit PHP 7.2 enthalten) für die verschlüsselte Speicherung der Schlüssel.

## Installation

**Von WordPress.org (empfohlen).** Gehen Sie zu *Plugins → Neues Plugin hinzufügen*, suchen Sie nach *Lingobridge*, installieren und aktivieren Sie es. Sie können es auch von der [WordPress.org-Seite](https://wordpress.org/plugins/lingobridge/) herunterladen.

**Aus einem Release-ZIP.** Laden Sie das ZIP herunter, gehen Sie zu *Plugins → Neues Plugin hinzufügen → Plugin hochladen*, laden Sie es hoch und aktivieren Sie es.

**Aus diesem Repository.**

```bash
cd wp-content/plugins
git clone https://github.com/VOX-Medya/lingobridge.git
wp plugin activate lingobridge
```

Das Plugin hat keine Laufzeitabhängigkeiten; `composer install` wird nur für die Entwicklungswerkzeuge benötigt.

**Ein sauberes ZIP erstellen** (ohne Tests und Entwicklungsdateien, anhand von `.distignore`):

```bash
wp dist-archive . ../lingobridge.zip
```

## Schnellstart

1. Richten Sie WPML ein und fügen Sie Ihre Sprachen hinzu.
2. Öffnen Sie **Lingobridge → Einstellungen** (*Settings*), wählen Sie einen Übersetzungsdienst, geben Sie Ihren API-Schlüssel ein und klicken Sie auf **Gespeicherte Verbindung testen** (*Test saved connection*).
3. Beschreiben Sie optional Ihre Website (Leser, Ton, bevorzugte Begriffe) und listen Sie Wörter auf, die nie übersetzt werden dürfen (Marken- und Produktnamen).
4. Öffnen Sie **Lingobridge → Website übersetzen** (*Translate site*):
   1. Die Prüfung zeigt, ob WPML, Ihre Sprachen und der Dienst bereit sind.
   2. Wählen Sie Zielsprachen und Inhalte. Sie sehen, wie viele Zeichen gesendet werden.
   3. Übersetzen Sie zuerst eine Seite und sehen Sie sie sich an (Links zur Vorschau und zum Bearbeiten werden angezeigt).
   4. Starten Sie den Auftrag. Zuerst kommen Kategorien und Bilder, dann Seiten und Beiträge, dann Menüs und Website-Texte. Sie können die Seite schließen; der Auftrag läuft im Hintergrund weiter. Pausieren, Fortsetzen, Stoppen und erneutes Versuchen sind jederzeit möglich.
5. Öffnen Sie **Aufträge & Berichte** (*Jobs & reports*), prüfen Sie jedes Element und klicken Sie auf **Alle Entwürfe veröffentlichen** (*Publish all drafts*).

## Einstellungen

| Abschnitt | Einstellung | Was sie bewirkt |
| --- | --- | --- |
| Übersetzungsdienst | Dienst, API-Schlüssel, Modell, Endpunkt-URL | Welcher Dienst übersetzt. Schlüssel werden verschlüsselt gespeichert; die Seite zeigt nur die letzten Zeichen. |
| | Lokale Server | Erlaubt Endpunkte auf diesem Server oder im lokalen Netzwerk (standardmäßig aus, schützt vor SSRF). |
| Übersetzungsstil | Website-Beschreibung und Übersetzungsanweisungen | Bis zu 2.000 Zeichen, die bei jeder Anfrage an KI-Dienste gesendet werden. |
| | Nie übersetzen | Marken-, Produkt- und Ortsnamen, einer pro Zeile; sie bleiben genau so, wie sie geschrieben sind. |
| | Anredeform | Formell, informell oder dem Übersetzer überlassen. |
| Standards für neue Aufträge | Übersetzungen speichern als | Entwürfe (Standard), wie das Original oder veröffentlicht. |
| | Vorhandene Übersetzungen | Beibehalten, veraltete aktualisieren oder neu übersetzen (siehe unten). |
| | URL-Titelformen | Übersetzt, übersetzt in lateinischen Buchstaben, englische Titelform oder Original. |
| | Welche Originale | Veröffentlichte, private, geplante und/oder als Entwurf gespeicherte Originale. |
| Plugin-Sprache | Lingobridge anzeigen in | Sprache der eigenen Seiten des Plugins, unabhängig von der WordPress-Sprache. |
| Erweitert | Übersetzungsspeicher | Frühere Übersetzungen desselben Textes wiederverwenden (spart Kosten). |
| | Debug-Protokoll | Schreibt Fehler in das PHP-Fehlerprotokoll, wenn `WP_DEBUG_LOG` aktiv ist. Inhalte und Schlüssel werden nicht protokolliert. |
| | Beim Deinstallieren aufräumen | Löscht Einstellungen, Schlüssel, Aufträge und Übersetzungsspeicher. Übersetzte Seiten bleiben immer erhalten. |

## Vorhandene Übersetzungen und URL-Titelformen

**Vorhandene Übersetzungen**

- **Beibehalten** (*Keep them*, Standard): Es werden nur fehlende Übersetzungen erstellt.
- **Veraltete aktualisieren** (*Update outdated ones*): Eine Übersetzung wird aktualisiert, wenn sich ihr Original geändert hat, seit Lingobridge sie geschrieben hat. Von Hand bearbeitete Seiten und Menüs bleiben erhalten. WPML-Duplikate werden übersetzt und verlieren ihre Duplikat-Markierung.
- **Neu übersetzen** (*Translate again*): Jede Übersetzung wird neu geschrieben, auch von Hand bearbeitete.

**URL-Titelformen**

- **Übersetzte Titelform** aus dem übersetzten Titel, **lateinische Buchstaben** für Russisch, Arabisch, Chinesisch und andere, **englische Titelform** (englische Wörter in der URL jeder Sprache: die Titelform der englischen Übersetzung oder der ins Englische übersetzte Titel) oder **Original**.
- Die Titelform einer veröffentlichten Übersetzung wird nie geändert, damit bestehende URLs weiter funktionieren. Nur ein unveröffentlichter Entwurf, der noch die Titelform des Originals trägt, erhält eine neue.

## Übersetzungsspeicher

Jeder Text, den ein Dienst zurückgibt, wird mit seinem Sprachpaar gespeichert und wiederverwendet, sodass derselbe Satz nie zweimal bezahlt wird. Auf der Seite **Speicher** (*Memory*, nur für Administratoren) können Sie Einträge durchsuchen, nach Sprachpaar filtern, bearbeiten und löschen. Ein bearbeiteter Eintrag muss seine Markup-Platzhalter (`<x1/>`) behalten; er wird dann von jeder späteren Übersetzung verwendet, auch von *Neu übersetzen*, und eine neue Antwort des Dienstes ersetzt ihn nie. Übersetzte Seiten ändern sich erst, wenn sie neu übersetzt werden.

## WP-CLI

```bash
# Die ganze Website als Benutzer „admin“ ins Englische und Deutsche übersetzen
wp lingobridge translate --langs=en,de --user=admin

# Nur Seiten und Produkte, Menüs auslassen, sofort veröffentlichen, veraltete Übersetzungen aktualisieren
wp lingobridge translate --langs=fr --post-types=page,product --no-menus --status=publish --existing=outdated --user=admin

# Aufträge in der Warteschlange abarbeiten (nützlich über einen Server-Cronjob statt WP-Cron)
wp lingobridge run

# Die letzten Aufträge oder einen einzelnen Auftrag anzeigen
wp lingobridge status
wp lingobridge status 12
```

Optionen von `translate`: `--langs` (erforderlich, WPML-Codes), `--post-types`, `--taxonomies`, `--[no-]menus`, `--[no-]strings` (Website-Texte), `--[no-]media` (Bildtexte), `--status=draft|publish|source`, `--existing=skip|outdated|overwrite`, `--user`. Der Befehl endet mit dem Code 1, wenn ein Element fehlgeschlagen ist.

## Konfiguration in wp-config.php

```php
// API-Schlüssel (haben immer Vorrang vor den auf der Einstellungsseite gespeicherten Schlüsseln)
define( 'LINGOBRIDGE_API_KEY_OPENAI', 'sk-...' );
define( 'LINGOBRIDGE_API_KEY_ANTHROPIC', '...' );
define( 'LINGOBRIDGE_API_KEY_DEEPL', '...' );
// Andere Dienste: LINGOBRIDGE_API_KEY_GEMINI, _GOOGLE, _OPENROUTER, _DEEPSEEK, _MISTRAL, _GROQ, _CUSTOM, _LIBRETRANSLATE

// Eigener Verschlüsselungsschlüssel für gespeicherte API-Schlüssel (Standard: aus Ihren WordPress-Salts abgeleitet)
define( 'LINGOBRIDGE_ENCRYPTION_KEY', 'a-long-random-string' );

// Alle Support-Links und das Support-Banner ausblenden
define( 'LINGOBRIDGE_DONATE_URL', '' );
```

## Sicherheit und Datenschutz

- **Platzhalter und Validierung.** HTML-Tags, Kommentare und Blockkommentare, Shortcodes, URLs, E-Mail-Adressen, `%%yoast%%`, `#aioseo`, `%rankmath%`, `{placeholders}` und geschützte Begriffe werden zu Platzhaltern im Stil von `<x1/>`. Jeder muss genau einmal zurückkommen. Eine Antwort des Dienstes, die HTML, Attribute oder Shortcodes hinzufügt, die nicht im Original standen, wird abgelehnt, sodass ein Dienst kein `<script>` oder `onerror=` in Ihre Seiten einschleusen kann.
- **Keine halben Ergebnisse.** Fehlgeschlagene Elemente werden nie geschrieben, und der Ausgangstext wird nie als „Übersetzung“ gespeichert. Lange Seiten werden an Blockgrenzen aufgeteilt, und Elemente, die immer wieder abstürzen, werden nach fünf Versuchen als fehlgeschlagen markiert.
- **Berechtigungen.** Alle REST-Routen prüfen Berechtigungen (`lingobridge_translate` oder `manage_options`, dazu `edit_post` für einzelne Seiten). Benutzer, die nicht veröffentlichen dürfen, erzeugen nur Entwürfe.
- **Schlüssel.** Verschlüsselt mit libsodium `secretbox` gespeichert, nie ausgegeben, nie protokolliert – oder in `wp-config.php` definiert.
- **Datenfluss.** Es wird nichts gesendet, bevor Sie eine Übersetzung starten oder die Verbindung testen. Nur der ausgewählte Text, das Sprachpaar und Ihre optionale Website-Beschreibung gehen an den gewählten Dienst; Ihr Schlüssel geht nur an diesen Dienst. An den Plugin-Autor wird nichts gesendet. Kein Tracking, keine Fern-Updates, keine externen Skripte, Schriften oder Styles.

Die vollständige Liste der Dienste mit ihren Nutzungsbedingungen und Datenschutzerklärungen steht in [readme.txt](readme.txt) unter *External services*.

## Sprachen der Oberfläche

Die Seiten des Plugins gibt es auf **Englisch, Türkisch, Deutsch, Französisch, Spanisch, Italienisch, Portugiesisch (Brasilien), Russisch und Arabisch**. Standardmäßig folgen sie der WordPress-Sprache des Benutzers. Unter **Einstellungen → Plugin-Sprache** (*Settings → Plugin language*) können Sie Lingobridge in einer anderen Sprache als WordPress anzeigen, zum Beispiel auf Englisch auf einer türkischen Website. Arabisch wird von rechts nach links angezeigt.

Um eine Sprache hinzuzufügen, kopieren Sie `languages/lingobridge.pot` nach `lingobridge-{locale}.po`, übersetzen Sie die Datei und erzeugen Sie dann die Binär- und JavaScript-Dateien:

```bash
wp i18n make-mo languages
wp i18n make-php languages
wp i18n make-json languages --no-purge
```

und fügen Sie die Locale mit dem Filter `lingobridge_interface_languages` hinzu (oder senden Sie einen Pull-Request).

## Bekannte Probleme und Grenzen

Bekannte offene Punkte sind mit ihren Umgehungslösungen in **[docs/KNOWN-ISSUES.md](docs/KNOWN-ISSUES.md)** aufgeführt. Die wichtigsten:

- Von Hand bearbeitete Kategorieübersetzungen können durch *Veraltete aktualisieren* überschrieben werden (Seiten und Menüs sind geschützt).
- Die Wahl von *Entwürfe* macht eine bereits veröffentlichte Übersetzung beim Aktualisieren nicht wieder zu einem Entwurf.
- Eine Probeübersetzung und ein WP-CLI-Lauf, die im selben Moment gestartet werden, können dieselbe Seite zweimal übersetzen.
- Noch nicht mit WPML String Translation, Yoast SEO Multilingual, ACF Pro und Elementor Pro in einer vollständigen Testmatrix getestet und nicht in WordPress-Multisite-Netzwerken.

## Lingobridge erweitern

Filter:

| Filter | Zweck |
| --- | --- |
| `lingobridge_post_adapters` | Einen `Content\PostAdapter` für einen anderen Page Builder, ein SEO- oder Feld-Plugin hinzufügen. |
| `lingobridge_elementor_widgets` | Elementor-Widget-Typen ihren Texteinstellungen zuordnen. |
| `lingobridge_block_attributes` | Zu übersetzende Blockattribute, je Blockname. |
| `lingobridge_translated_custom_fields` | Schlüssel individueller Felder, die übersetzt werden. |
| `lingobridge_meta_denylist` | Meta-Schlüssel, die nie in Übersetzungen kopiert werden. |
| `lingobridge_post_segments` | Die Segmente eines Beitrags vor der Übersetzung ändern. |
| `lingobridge_job_units` | Die Liste der Elemente eines Auftrags ändern. |
| `lingobridge_provider_definitions`, `lingobridge_make_provider` | Einen Übersetzungsdienst hinzufügen oder ersetzen. |
| `lingobridge_deepl_target_code` | Einen WPML-Sprachcode einem DeepL-Zielcode zuordnen. |
| `lingobridge_interface_languages` | Sprachen, die für die Seiten des Plugins angeboten werden. |
| `lingobridge_donate_url` | URL der Support-Seite; eine leere Zeichenkette blendet alle Support-Links aus. |

Actions: `lingobridge_post_translated` (nachdem ein Beitrag geschrieben wurde), `lingobridge_job_finished` (nachdem ein Auftrag beendet wurde).

Signaturen und Beispiele: **[docs/HOOKS.md](docs/HOOKS.md)**.

## Entwicklung

```bash
composer install                                   # PHPUnit 9, PHPCS + WordPress Coding Standards
vendor/bin/phpcs                                   # Coding Standards (phpcs.xml.dist)
LINGOBRIDGE_WP_DIR=/path/to/wordpress vendor/bin/phpunit
```

Unit- und Integrationstests laufen gegen eine echte WordPress-Installation mit einem WPML-Testdouble (`tests/fixtures/wpml-mock.php`) und einem simulierten Übersetzungsdienst, weil WPML in der CI nicht heruntergeladen werden kann. End-to-End-Tests mit Ihren eigenen lizenzierten Plugins WPML, Elementor, ACF, WooCommerce und SEO laufen in Docker: siehe [tests/e2e/README.md](tests/e2e/README.md). Hinweise zur Architektur stehen in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), die Anleitung zum Testen in [docs/TESTING.md](docs/TESTING.md).

Die Icons werden mit `php bin/build-icons.php /path/to/mx-icons/assets/icons` in `views/icons.php` erzeugt.

## Projektstruktur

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

## Mitwirken, Sicherheit, Support

- Lesen Sie **[CONTRIBUTING.md](CONTRIBUTING.md)**, bevor Sie einen Pull-Request senden.
- Melden Sie Sicherheitsprobleme vertraulich wie in **[SECURITY.md](SECURITY.md)** beschrieben, nicht in öffentlichen Issues.
- Lingobridge ist kostenlos. Wenn es Ihnen Zeit spart, können Sie seine Entwicklung auf [Buy Me a Coffee](https://buymeacoffee.com/mehmetaksoy) unterstützen.

## Lizenz und Marken

GPL-2.0-or-later, siehe [LICENSE](LICENSE). Icons: [MX Icons](https://github.com/ig-imanish/mx-icons), MIT-Lizenz ([licenses/mx-icons.txt](licenses/mx-icons.txt)).

WPML, Yoast SEO, All in One SEO, Rank Math, Elementor, ACF, WooCommerce, Contact Form 7, WPForms, Ninja Forms und die Namen der Übersetzungsdienste sind Marken ihrer jeweiligen Inhaber. Lingobridge steht in keiner Verbindung zu ihnen, wird nicht von ihnen unterstützt und enthält keinen Code von ihnen.
