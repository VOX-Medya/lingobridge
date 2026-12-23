# Lingobridge – Traduttore con IA per WPML

[English](README.md) · [Türkçe](README.tr.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · [Español](README.es.md) · **Italiano** · [Português (Brasil)](README.pt-BR.md) · [Русский](README.ru.md) · [العربية](README.ar.md)

**[Scarica da WordPress.org](https://wordpress.org/plugins/lingobridge/)**

> **Richiede WPML.** Lingobridge è un componente aggiuntivo di traduzione per il plugin WPML Multilingual CMS. Riempie le lingue del tuo sito WPML con traduzioni IA o automatiche e non funziona senza WPML, che installi e di cui acquisti la licenza tu stesso.

Traduci un sito WordPress completo in nuove lingue in un colpo solo: pagine e articoli, Elementor, blocchi di Gutenberg, campi ACF, dati di Yoast SEO / All in One SEO / Rank Math, slug degli URL, categorie, menu, immagini, prodotti WooCommerce, moduli e i testi del sito di WPML String Translation. Lingobridge usa la tua installazione di WPML e la tua chiave API di traduzione. È gratuito e open source (GPL-2.0-or-later): ogni funzionalità è inclusa e non esiste una versione a pagamento.

> **Versione 2.0.0.** Fai un backup completo prima di tradurre un sito online e traduci prima una pagina di prova.

---

## Indice

- [Perché Lingobridge](#perché-lingobridge)
- [Cosa viene tradotto](#cosa-viene-tradotto)
- [Servizi di traduzione](#servizi-di-traduzione)
- [Requisiti](#requisiti)
- [Installazione](#installazione)
- [Guida rapida](#guida-rapida)
- [Impostazioni](#impostazioni)
- [Traduzioni esistenti e slug degli URL](#traduzioni-esistenti-e-slug-degli-url)
- [Memoria di traduzione](#memoria-di-traduzione)
- [WP-CLI](#wp-cli)
- [Configurazione in wp-config.php](#configurazione-in-wp-configphp)
- [Sicurezza e privacy](#sicurezza-e-privacy)
- [Lingue dell’interfaccia](#lingue-dellinterfaccia)
- [Problemi noti e limiti](#problemi-noti-e-limiti)
- [Estendere Lingobridge](#estendere-lingobridge)
- [Sviluppo](#sviluppo)
- [Struttura del progetto](#struttura-del-progetto)
- [Contribuire, sicurezza, supporto](#contribuire-sicurezza-supporto)
- [Licenza e marchi](#licenza-e-marchi)

---

## Perché Lingobridge

WPML è molto bravo a memorizzare e servire le traduzioni: selettori di lingua, tag hreflang, URL tradotti e sitemap. La parte lenta è portare un sito già finito *in* una nuova lingua. Lingobridge si occupa proprio di questo:

- **Una sola procedura guidata.** Verifica la configurazione → scegli lingue e contenuti → traduci una pagina come prova → traduci l’intero sito in background → pubblica le bozze con un clic.
- **Non viene mai scritto nulla di danneggiato.** Markup, link, shortcode, commenti dei blocchi, variabili SEO e le tue parole protette vengono sostituiti da segnaposto prima della traduzione e verificati dopo. Se manca qualcosa o è stato aggiunto qualcosa, l’elemento non riesce e la pagina resta com’era.
- **Le tue chiavi, i tuoi costi.** I contenuti vanno direttamente dal tuo server al servizio che scegli. Nessun account, nessun credito, nessun dato inviato all’autore del plugin.
- **Pensato per siti reali.** Layout di Elementor, campi ACF annidati, plugin SEO, negozi, moduli e menu sono gestiti da adattatori dedicati, non traducendo l’HTML grezzo sperando che vada tutto bene.

## Cosa viene tradotto

| Area | Dettagli |
| --- | --- |
| Articoli e pagine | Ogni tipo di contenuto tradotto da WPML: titolo, contenuto, riassunto. Prima i genitori e poi i figli, così l’albero delle pagine resta intatto. |
| Editor a blocchi | Il contenuto viene tradotto come HTML; anche il testo nelle impostazioni dei blocchi (etichette, segnaposto, testi alternativi, pulsanti) viene tradotto. |
| Elementor | Widget, template, widget globali, widget atomici di Elementor 4; i link interni puntano alle pagine tradotte. |
| ACF | Campi di testo, area di testo, WYSIWYG e link, anche all’interno di ripetitori, gruppi e contenuti flessibili. I campi che WPML copia o ignora restano gestiti da WPML. |
| Campi personalizzati | I campi impostati su *Traduci* (*Translate*) in WPML. |
| Yoast SEO | Titolo SEO, meta descrizione, frase chiave principale e correlate, testi Open Graph e X, titolo del breadcrumb, categoria principale, dati SEO dei termini. |
| All in One SEO | Titolo SEO, descrizione, frasi chiave, testi social. |
| Rank Math | Titolo, descrizione, parole chiave, testi social; le `%variables%` vengono mantenute. |
| Slug degli URL | Dal titolo tradotto, in lettere latine, con parole inglesi per ogni lingua oppure lo slug originale. Gli URL pubblicati non vengono mai modificati. |
| Tassonomie | Categorie, tag e tassonomie personalizzate con gerarchia, descrizioni e dati SEO. |
| Menu | Gli elementi puntano alle pagine e alle categorie tradotte; gli elementi del selettore di lingua di WPML non vengono copiati. |
| Testi del sito | WPML String Translation: modelli dei titoli SEO, breadcrumb, etichette e scelte di ACF, nomi dei tipi di contenuto, titoli dei widget, motto, email del negozio, testi di WPForms e Ninja Forms. |
| Immagini | WPML Media Translation: titolo, testo alternativo, didascalia e descrizione delle immagini usate dai tuoi contenuti; le pagine puntano alla copia dell’immagine nella loro lingua. |
| WooCommerce | Con WooCommerce Multilingual: prodotti, attributi propri del prodotto e descrizioni delle varianti dopo la sincronizzazione di WCML. |
| Moduli | Etichette, pulsanti, messaggi ed email di Contact Form 7 (i tag dei moduli e delle email vengono mantenuti), WPForms e Ninja Forms. |

## Servizi di traduzione

| Servizio | Tipo | Note |
| --- | --- | --- |
| OpenAI | Modello di IA | Modello predefinito `gpt-4.1-mini`; si può inserire qualsiasi modello di chat. |
| Anthropic Claude | Modello di IA | Predefinito `claude-haiku-4-5`. |
| Google Gemini | Modello di IA | Predefinito `gemini-2.5-flash`. |
| OpenRouter | Gateway di IA | Molti modelli con una sola chiave. |
| DeepSeek, Mistral, Groq | Modello di IA | API compatibili con OpenAI. |
| Endpoint personalizzato | Modello di IA | Qualsiasi server compatibile con OpenAI, ad esempio Ollama o LM Studio (modelli locali, nessun costo API). |
| DeepL | Motore di traduzione | API Free e Pro; supporta la forma di cortesia. |
| Google Cloud Translation | Motore di traduzione | API v2. |
| LibreTranslate | Motore di traduzione | Server pubblico o self-hosted. |

I modelli di IA ricevono anche la descrizione del tuo sito e le istruzioni di traduzione, così possono seguire il tuo tono e la tua terminologia. DeepL le usa solo come contesto; Google e LibreTranslate le ignorano.

## Requisiti

- WordPress 6.5 o successivo (testato fino alla 7.2), PHP 7.4 o successivo (testato con 8.1 e 8.3)
- **WPML Multilingual CMS**, installato, configurato e con licenza a tuo nome. Lingobridge usa l’API pubblica di WPML e non contiene codice di WPML.
- Componenti aggiuntivi di WPML consigliati, a seconda di ciò che usa il tuo sito: String Translation (testi del sito), Media Translation (immagini), WooCommerce Multilingual (negozio), Yoast SEO Multilingual, ACFML.
- Una chiave API per uno dei servizi elencati sopra, oppure un server locale compatibile con OpenAI.
- L’estensione PHP `sodium` (inclusa in PHP 7.2+) per memorizzare le chiavi in forma cifrata.

## Installazione

**Da WordPress.org (consigliato).** Vai su *Plugin → Aggiungi nuovo plugin*, cerca *Lingobridge*, installalo e attivalo. Puoi anche scaricarlo dalla sua [pagina su WordPress.org](https://wordpress.org/plugins/lingobridge/).

**Da un file ZIP di rilascio.** Scarica lo ZIP, vai su *Plugin → Aggiungi nuovo plugin → Carica plugin*, caricalo e attivalo.

**Da questo repository.**

```bash
cd wp-content/plugins
git clone https://github.com/VOX-Medya/lingobridge.git
wp plugin activate lingobridge
```

Il plugin non ha dipendenze in fase di esecuzione; `composer install` serve solo per gli strumenti di sviluppo.

**Creare uno ZIP pulito** (senza test e file di sviluppo, usando `.distignore`):

```bash
wp dist-archive . ../lingobridge.zip
```

## Guida rapida

1. Configura WPML e aggiungi le tue lingue.
2. Apri **Lingobridge → Impostazioni** (*Settings*), scegli un servizio di traduzione, inserisci la tua chiave API e premi **Prova la connessione salvata** (*Test saved connection*).
3. Se vuoi, descrivi il tuo sito (lettori, tono, termini preferiti) ed elenca le parole che non devono mai essere tradotte (nomi di marchi e prodotti).
4. Apri **Lingobridge → Traduci il sito** (*Translate site*):
   1. La verifica mostra se WPML, le tue lingue e il servizio sono pronti.
   2. Scegli le lingue di destinazione e i contenuti. Vedi quanti caratteri verranno inviati.
   3. Traduci prima una pagina e controllala (vengono mostrati i link all’anteprima e alla modifica).
   4. Avvia il lavoro. Prima vengono le categorie e le immagini, poi pagine e articoli, poi menu e testi del sito. Puoi chiudere la schermata; il lavoro continua in background. Pausa, ripresa, interruzione e nuovo tentativo sono sempre disponibili.
5. Apri **Lavori e report** (*Jobs & reports*), controlla ogni elemento e premi **Pubblica tutte le bozze** (*Publish all drafts*).

## Impostazioni

| Sezione | Impostazione | Cosa fa |
| --- | --- | --- |
| Servizio di traduzione | Servizio, chiave API, modello, URL dell’endpoint | Quale servizio traduce. Le chiavi vengono memorizzate cifrate; la schermata mostra solo gli ultimi caratteri. |
| | Server locali | Consente endpoint su questo server o sulla rete locale (disattivato per impostazione predefinita, protegge dagli attacchi SSRF). |
| Stile di traduzione | Descrizione del sito e istruzioni di traduzione | Fino a 2.000 caratteri inviati ai servizi di IA con ogni richiesta. |
| | Non tradurre mai | Nomi di marchi, prodotti e luoghi, uno per riga; restano esattamente come scritti. |
| | Forma di cortesia | Formale, informale o lascia decidere al traduttore. |
| Predefiniti per i nuovi lavori | Salva le traduzioni come | Bozze (predefinito), come l’originale oppure pubblicate. |
| | Traduzioni esistenti | Mantienile, aggiorna quelle obsolete oppure traduci di nuovo (vedi sotto). |
| | Slug degli URL | Tradotto, tradotto in lettere latine, slug in inglese oppure originale. |
| | Quali originali | Originali pubblicati, privati, programmati e/o in bozza. |
| Lingua del plugin | Mostra Lingobridge in | Lingua delle schermate del plugin, indipendente dalla lingua di WordPress. |
| Avanzate | Memoria di traduzione | Riutilizza le traduzioni precedenti dello stesso testo (fa risparmiare). |
| | Log di debug | Scrive gli errori nel log degli errori PHP quando `WP_DEBUG_LOG` è attivo. Non vengono registrati né contenuti né chiavi. |
| | Pulizia alla disinstallazione | Elimina impostazioni, chiavi, lavori e memoria. Le pagine tradotte restano sempre. |

## Traduzioni esistenti e slug degli URL

**Traduzioni esistenti**

- **Mantienile** (*Keep them*, predefinito): vengono create solo le traduzioni mancanti.
- **Aggiorna quelle obsolete** (*Update outdated ones*): una traduzione viene aggiornata quando il suo originale è cambiato da quando Lingobridge l’ha scritta. Le pagine e i menu modificati a mano vengono mantenuti. I duplicati di WPML vengono tradotti e perdono il contrassegno di duplicato.
- **Traduci di nuovo** (*Translate again*): ogni traduzione viene scritta di nuovo, anche quelle modificate a mano.

**Slug degli URL**

- **Slug tradotto** dal titolo tradotto, **lettere latine** per russo, arabo, cinese e altre lingue, **slug in inglese** (parole inglesi nell’URL di ogni lingua: lo slug della traduzione inglese oppure il titolo tradotto in inglese) oppure **Originale**.
- Lo slug di una traduzione pubblicata non viene mai modificato, così gli URL esistenti continuano a funzionare. Solo una bozza non pubblicata che porta ancora lo slug dell’originale ne riceve uno nuovo.

## Memoria di traduzione

Ogni testo restituito da un servizio viene memorizzato con la sua coppia di lingue e riutilizzato, così la stessa frase non viene mai pagata due volte. La schermata **Memoria** (*Memory*, solo per gli amministratori) ti permette di cercare, filtrare per coppia di lingue, modificare ed eliminare le voci. Una voce modificata deve mantenere i suoi segnaposto del markup (`<x1/>`); da quel momento viene usata da ogni traduzione successiva, anche con *Traduci di nuovo*, e una nuova risposta del servizio non la sostituisce mai. Le pagine tradotte cambiano solo quando vengono tradotte di nuovo.

## WP-CLI

```bash
# Traduci l’intero sito in inglese e tedesco come utente "admin"
wp lingobridge translate --langs=en,de --user=admin

# Solo pagine e prodotti, escludi i menu, pubblica subito, aggiorna le traduzioni obsolete
wp lingobridge translate --langs=fr --post-types=page,product --no-menus --status=publish --existing=outdated --user=admin

# Elabora i lavori in coda (utile da un cron del server al posto di WP-Cron)
wp lingobridge run

# Mostra i lavori recenti o un singolo lavoro
wp lingobridge status
wp lingobridge status 12
```

Opzioni di `translate`: `--langs` (obbligatoria, codici WPML), `--post-types`, `--taxonomies`, `--[no-]menus`, `--[no-]strings` (testi del sito), `--[no-]media` (testi delle immagini), `--status=draft|publish|source`, `--existing=skip|outdated|overwrite`, `--user`. Il comando termina con codice 1 se un elemento non è riuscito.

## Configurazione in wp-config.php

```php
// Chiavi API (hanno sempre la precedenza sulle chiavi salvate nella schermata delle impostazioni)
define( 'LINGOBRIDGE_API_KEY_OPENAI', 'sk-...' );
define( 'LINGOBRIDGE_API_KEY_ANTHROPIC', '...' );
define( 'LINGOBRIDGE_API_KEY_DEEPL', '...' );
// Altri servizi: LINGOBRIDGE_API_KEY_GEMINI, _GOOGLE, _OPENROUTER, _DEEPSEEK, _MISTRAL, _GROQ, _CUSTOM, _LIBRETRANSLATE

// Chiave di cifratura propria per le chiavi API memorizzate (predefinita: derivata dai salt di WordPress)
define( 'LINGOBRIDGE_ENCRYPTION_KEY', 'a-long-random-string' );

// Nascondi tutti i link di supporto e il banner di supporto
define( 'LINGOBRIDGE_DONATE_URL', '' );
```

## Sicurezza e privacy

- **Segnaposto e validazione.** Tag HTML, commenti e commenti dei blocchi, shortcode, URL, indirizzi email, `%%yoast%%`, `#aioseo`, `%rankmath%`, `{placeholders}` e i termini protetti diventano segnaposto come `<x1/>`. Ognuno deve tornare esattamente una volta. Una risposta del servizio che aggiunge HTML, attributi o shortcode non presenti nell’originale viene rifiutata, quindi un servizio non può iniettare `<script>` o `onerror=` nelle tue pagine.
- **Nessun risultato a metà.** Gli elementi non riusciti non vengono mai scritti e il testo originale non viene mai salvato come “traduzione”. Le pagine lunghe vengono suddivise ai confini dei blocchi e gli elementi che continuano a bloccarsi vengono segnati come non riusciti dopo cinque tentativi.
- **Permessi.** Tutte le route REST verificano le capacità (`lingobridge_translate` o `manage_options`, più `edit_post` per le singole pagine). Gli utenti che non possono pubblicare producono solo bozze.
- **Chiavi.** Memorizzate cifrate con `secretbox` di libsodium, mai stampate, mai registrate nei log, oppure definite in `wp-config.php`.
- **Flusso dei dati.** Non viene inviato nulla finché non avvii una traduzione o provi la connessione. Al servizio che hai scelto vanno solo il testo selezionato, la coppia di lingue e la descrizione facoltativa del tuo sito; la tua chiave va solo a quel servizio. Nulla viene inviato all’autore del plugin. Nessun tracciamento, nessun aggiornamento remoto, nessuno script, font o stile esterno.

L’elenco completo dei servizi con i relativi termini e privacy policy si trova in [readme.txt](readme.txt), alla sezione *External services*.

## Lingue dell’interfaccia

Le schermate del plugin sono disponibili in **inglese, turco, tedesco, francese, spagnolo, italiano, portoghese (Brasile), russo e arabo**. Per impostazione predefinita seguono la lingua di WordPress dell’utente. In **Impostazioni → Lingua del plugin** (*Settings → Plugin language*) puoi mostrare Lingobridge in una lingua diversa da quella di WordPress, ad esempio in inglese su un sito in turco. L’arabo viene mostrato da destra a sinistra.

Per aggiungere una lingua, copia `languages/lingobridge.pot` in `lingobridge-{locale}.po`, traducilo, poi genera i file binari e JavaScript:

```bash
wp i18n make-mo languages
wp i18n make-php languages
wp i18n make-json languages --no-purge
```

e aggiungi la locale con il filtro `lingobridge_interface_languages` (oppure invia una pull request).

## Problemi noti e limiti

I punti aperti noti, con le relative soluzioni alternative, sono elencati in **[docs/KNOWN-ISSUES.md](docs/KNOWN-ISSUES.md)**. I più importanti:

- Le traduzioni delle categorie modificate a mano possono essere sovrascritte da *Aggiorna quelle obsolete* (pagine e menu sono protetti).
- Scegliere *Bozze* non riporta a bozza una traduzione già pubblicata quando viene aggiornata.
- Una traduzione di prova e un’esecuzione di WP-CLI avviate nello stesso momento possono tradurre due volte la stessa pagina.
- Non ancora testato con WPML String Translation, Yoast SEO Multilingual, ACF Pro ed Elementor Pro su una matrice di test completa, né su reti WordPress multisite.

## Estendere Lingobridge

Filtri:

| Filtro | Scopo |
| --- | --- |
| `lingobridge_post_adapters` | Aggiunge un `Content\PostAdapter` per un altro page builder, plugin SEO o plugin di campi. |
| `lingobridge_elementor_widgets` | Associa i tipi di widget di Elementor alle loro impostazioni di testo. |
| `lingobridge_block_attributes` | Attributi dei blocchi da tradurre, per nome del blocco. |
| `lingobridge_translated_custom_fields` | Chiavi dei campi personalizzati da tradurre. |
| `lingobridge_meta_denylist` | Chiavi meta che non vengono mai copiate nelle traduzioni. |
| `lingobridge_post_segments` | Modifica i segmenti di un articolo prima della traduzione. |
| `lingobridge_job_units` | Modifica l’elenco degli elementi di un lavoro. |
| `lingobridge_provider_definitions`, `lingobridge_make_provider` | Aggiunge o sostituisce un servizio di traduzione. |
| `lingobridge_deepl_target_code` | Associa un codice lingua di WPML a un codice di destinazione di DeepL. |
| `lingobridge_interface_languages` | Lingue offerte per le schermate del plugin. |
| `lingobridge_donate_url` | URL della pagina di supporto; una stringa vuota nasconde tutti i link di supporto. |

Azioni: `lingobridge_post_translated` (dopo che un articolo è stato scritto), `lingobridge_job_finished` (dopo la fine di un lavoro).

Firme ed esempi: **[docs/HOOKS.md](docs/HOOKS.md)**.

## Sviluppo

```bash
composer install                                   # PHPUnit 9, PHPCS + WordPress Coding Standards
vendor/bin/phpcs                                   # standard di codifica (phpcs.xml.dist)
LINGOBRIDGE_WP_DIR=/path/to/wordpress vendor/bin/phpunit
```

I test unitari e di integrazione vengono eseguiti su una vera installazione di WordPress con un sostituto di test di WPML (`tests/fixtures/wpml-mock.php`) e un servizio di traduzione fittizio, perché WPML non può essere scaricato nella CI. I test end-to-end con le tue copie con licenza di WPML, Elementor, ACF, WooCommerce e dei plugin SEO vengono eseguiti in Docker: vedi [tests/e2e/README.md](tests/e2e/README.md). Le note sull’architettura si trovano in [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), la guida ai test in [docs/TESTING.md](docs/TESTING.md).

Le icone vengono generate in `views/icons.php` con `php bin/build-icons.php /path/to/mx-icons/assets/icons`.

## Struttura del progetto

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

## Contribuire, sicurezza, supporto

- Leggi **[CONTRIBUTING.md](CONTRIBUTING.md)** prima di inviare una pull request.
- Segnala i problemi di sicurezza in privato come descritto in **[SECURITY.md](SECURITY.md)**, non nelle issue pubbliche.
- Lingobridge è gratuito. Se ti fa risparmiare tempo, puoi sostenerne lo sviluppo su [Buy Me a Coffee](https://buymeacoffee.com/mehmetaksoy).

## Licenza e marchi

GPL-2.0-or-later, vedi [LICENSE](LICENSE). Icone: [MX Icons](https://github.com/ig-imanish/mx-icons), licenza MIT ([licenses/mx-icons.txt](licenses/mx-icons.txt)).

WPML, Yoast SEO, All in One SEO, Rank Math, Elementor, ACF, WooCommerce, Contact Form 7, WPForms, Ninja Forms e i nomi dei servizi di traduzione sono marchi dei rispettivi proprietari. Lingobridge non è affiliato a loro né da loro approvato e non contiene il loro codice.
