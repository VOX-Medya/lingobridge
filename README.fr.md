# Lingobridge – traducteur IA pour WPML

[English](README.md) · [Türkçe](README.tr.md) · [Deutsch](README.de.md) · **Français** · [Español](README.es.md) · [Italiano](README.it.md) · [Português (Brasil)](README.pt-BR.md) · [Русский](README.ru.md) · [العربية](README.ar.md)

**[Télécharger sur WordPress.org](https://wordpress.org/plugins/lingobridge/)**

> **Nécessite WPML.** Lingobridge est un module de traduction pour l’extension WPML Multilingual CMS. Il remplit les langues de votre site WPML avec des traductions par IA ou automatiques et ne fonctionne pas sans WPML, que vous installez et dont vous détenez vous-même la licence.

Traduisez un site WordPress terminé dans de nouvelles langues en une seule fois : pages et articles, Elementor, blocs Gutenberg, champs ACF, données Yoast SEO / All in One SEO / Rank Math, identifiants d’URL (slugs), catégories, menus, images, produits WooCommerce, formulaires et textes du site de WPML String Translation. Lingobridge utilise votre propre installation WPML et votre propre clé API de traduction. L’extension est gratuite et open source (GPL-2.0-or-later) : toutes les fonctionnalités sont incluses et il n’existe pas de version payante.

> **Version 2.0.0.** Faites une sauvegarde complète avant de traduire un site en ligne, et traduisez d’abord une page à titre d’essai.

---

## Sommaire

- [Pourquoi Lingobridge](#pourquoi-lingobridge)
- [Ce qui est traduit](#ce-qui-est-traduit)
- [Services de traduction](#services-de-traduction)
- [Prérequis](#prérequis)
- [Installation](#installation)
- [Démarrage rapide](#démarrage-rapide)
- [Réglages](#réglages)
- [Traductions existantes et identifiants dans les URL](#traductions-existantes-et-identifiants-dans-les-url)
- [Mémoire de traduction](#mémoire-de-traduction)
- [WP-CLI](#wp-cli)
- [Configuration dans wp-config.php](#configuration-dans-wp-configphp)
- [Sécurité et confidentialité](#sécurité-et-confidentialité)
- [Langues des écrans](#langues-des-écrans)
- [Problèmes connus et limites](#problèmes-connus-et-limites)
- [Étendre Lingobridge](#étendre-lingobridge)
- [Développement](#développement)
- [Structure du projet](#structure-du-projet)
- [Contribuer, sécurité, assistance](#contribuer-sécurité-assistance)
- [Licence et marques](#licence-et-marques)

---

## Pourquoi Lingobridge

WPML excelle dans l’enregistrement et la diffusion des traductions : sélecteurs de langue, balises hreflang, URL traduites et plans de site. Faire passer un site terminé *dans* une nouvelle langue, c’est la partie lente. Lingobridge s’en charge :

- **Un seul assistant.** Vérifier la configuration → choisir les langues et le contenu → traduire une page à titre d’essai → traduire tout le site en arrière-plan → publier les brouillons en un clic.
- **Rien de cassé n’est jamais enregistré.** Le balisage, les liens, les codes courts, les commentaires de blocs, les variables SEO et vos termes protégés sont remplacés par des marqueurs avant la traduction, puis vérifiés ensuite. Si quelque chose manque ou a été ajouté, l’élément échoue et la page reste telle qu’elle était.
- **Vos clés, vos coûts.** Le contenu va directement de votre serveur au service que vous choisissez. Pas de compte, pas de crédits, aucune donnée envoyée à l’auteur de l’extension.
- **Conçue pour de vrais sites.** Les mises en page Elementor, les champs ACF imbriqués, les extensions SEO, les boutiques, les formulaires et les menus sont gérés par des adaptateurs dédiés, et non en traduisant du HTML brut en espérant que tout se passe bien.

## Ce qui est traduit

| Domaine | Détails |
| --- | --- |
| Articles et pages | Tous les types de contenu traduits par WPML : titre, contenu, extrait. Les parents avant les enfants, pour que l’arborescence des pages reste intacte. |
| Éditeur de blocs | Le contenu est traduit en HTML ; le texte des réglages des blocs (libellés, textes indicatifs, textes alternatifs, boutons) est également traduit. |
| Elementor | Widgets, modèles, widgets globaux, widgets atomiques d’Elementor 4 ; les liens internes pointent vers les pages traduites. |
| ACF | Champs texte, zone de texte, WYSIWYG et lien, y compris dans les répéteurs, les groupes et le contenu flexible. Les champs que WPML copie ou ignore sont laissés à WPML. |
| Champs personnalisés | Champs réglés sur *Translate* (traduire) dans WPML. |
| Yoast SEO | Titre SEO, méta description, expression clé principale et expressions clés associées, textes Open Graph et X, titre du fil d’Ariane, catégorie principale, données SEO des termes. |
| All in One SEO | Titre SEO, description, expressions clés, textes pour les réseaux sociaux. |
| Rank Math | Titre, description, mots-clés, textes pour les réseaux sociaux ; les `%variables%` sont conservées. |
| Identifiants d’URL | À partir du titre traduit, en lettres latines, en mots anglais pour toutes les langues, ou identifiant de l’original. Les URL publiées ne sont jamais modifiées. |
| Taxonomies | Catégories, étiquettes et taxonomies personnalisées, avec hiérarchie, descriptions et données SEO. |
| Menus | Les éléments pointent vers les pages et catégories traduites ; les éléments du sélecteur de langue de WPML ne sont pas copiés. |
| Textes du site | WPML String Translation : modèles de titre SEO, fils d’Ariane, libellés et choix ACF, noms des types de contenu, titres des widgets, slogan, e-mails de la boutique, textes WPForms et Ninja Forms. |
| Images | WPML Media Translation : titre, texte alternatif, légende et description des images utilisées par votre contenu ; les pages pointent vers la copie de l’image dans leur langue. |
| WooCommerce | Avec WooCommerce Multilingual : produits, attributs propres au produit et descriptions des variations après la synchronisation de WCML. |
| Formulaires | Libellés, boutons, messages et e-mails de Contact Form 7 (balises de formulaire et balises d’e-mail conservées), WPForms et Ninja Forms. |

## Services de traduction

| Service | Type | Remarques |
| --- | --- | --- |
| OpenAI | Modèle d’IA | Modèle par défaut `gpt-4.1-mini` ; n’importe quel modèle de chat peut être saisi. |
| Anthropic Claude | Modèle d’IA | Par défaut `claude-haiku-4-5`. |
| Google Gemini | Modèle d’IA | Par défaut `gemini-2.5-flash`. |
| OpenRouter | Passerelle d’IA | De nombreux modèles avec une seule clé. |
| DeepSeek, Mistral, Groq | Modèle d’IA | API compatibles OpenAI. |
| Point de terminaison personnalisé | Modèle d’IA | Tout serveur compatible OpenAI, par exemple Ollama ou LM Studio (modèles locaux, sans coût d’API). |
| DeepL | Moteur de traduction | API Free et Pro ; niveau de formalité pris en charge. |
| Google Cloud Translation | Moteur de traduction | API v2. |
| LibreTranslate | Moteur de traduction | Serveur public ou auto-hébergé. |

Les modèles d’IA reçoivent aussi la description de votre site et vos consignes de traduction, afin de respecter votre ton et votre terminologie. DeepL ne les utilise que comme contexte ; Google et LibreTranslate les ignorent.

## Prérequis

- WordPress 6.5 ou plus récent (testé jusqu’à la 7.2), PHP 7.4 ou plus récent (testé avec 8.1 et 8.3)
- **WPML Multilingual CMS**, installé, configuré et sous licence de votre côté. Lingobridge utilise l’API publique de WPML et ne contient aucun code de WPML.
- Modules WPML recommandés, selon ce qu’utilise votre site : String Translation (textes du site), Media Translation (images), WooCommerce Multilingual (boutique), Yoast SEO Multilingual, ACFML.
- Une clé API pour l’un des services ci-dessus, ou un serveur local compatible OpenAI.
- L’extension PHP `sodium` (incluse dans PHP 7.2+) pour le stockage chiffré des clés.

## Installation

**Depuis WordPress.org (recommandé).** Allez dans *Extensions → Ajouter une extension*, recherchez *Lingobridge*, installez-la et activez-la. Vous pouvez aussi la télécharger depuis sa [page WordPress.org](https://wordpress.org/plugins/lingobridge/).

**À partir d’un ZIP de version.** Téléchargez le ZIP, allez dans *Extensions → Ajouter une extension → Téléverser une extension* (*Plugins → Add New → Upload Plugin*), téléversez-le et activez-le.

**À partir de ce dépôt.**

```bash
cd wp-content/plugins
git clone https://github.com/VOX-Medya/lingobridge.git
wp plugin activate lingobridge
```

L’extension n’a aucune dépendance d’exécution ; `composer install` n’est nécessaire que pour les outils de développement.

**Créer un ZIP propre** (sans les tests ni les fichiers de développement, grâce à `.distignore`) :

```bash
wp dist-archive . ../lingobridge.zip
```

## Démarrage rapide

1. Configurez WPML et ajoutez vos langues.
2. Ouvrez **Lingobridge → Réglages** (*Settings*), choisissez un service de traduction, saisissez votre clé API et cliquez sur **Tester la connexion enregistrée** (*Test saved connection*).
3. Si vous le souhaitez, décrivez votre site (lecteurs, ton, termes préférés) et listez les mots qui ne doivent jamais être traduits (noms de marques et de produits).
4. Ouvrez **Lingobridge → Traduire le site** (*Translate site*) :
   1. La vérification indique si WPML, vos langues et le service sont prêts.
   2. Choisissez les langues cibles et le contenu. Vous voyez combien de caractères seront envoyés.
   3. Traduisez d’abord une page et examinez-la (les liens de prévisualisation et de modification sont affichés).
   4. Lancez la tâche. Les catégories et les images passent en premier, puis les pages et les articles, puis les menus et les textes du site. Vous pouvez fermer l’écran ; la tâche se poursuit en arrière-plan. Mettre en pause, reprendre, arrêter et réessayer restent toujours possibles.
5. Ouvrez **Tâches et rapports** (*Jobs & reports*), vérifiez chaque élément et cliquez sur **Publier tous les brouillons** (*Publish all drafts*).

## Réglages

| Section | Réglage | Effet |
| --- | --- | --- |
| Service de traduction | Service, clé API, modèle, URL du point de terminaison | Le service qui traduit. Les clés sont stockées chiffrées ; l’écran n’affiche que leurs derniers caractères. |
| | Serveurs locaux | Autorise les points de terminaison sur ce serveur ou sur le réseau local (désactivé par défaut, protège contre les attaques SSRF). |
| Style de traduction | Description du site et consignes de traduction | Jusqu’à 2 000 caractères envoyés aux services d’IA avec chaque requête. |
| | Ne jamais traduire | Noms de marques, de produits et de lieux, un par ligne ; ils restent exactement tels qu’ils sont écrits. |
| | Forme d’adresse | Formelle, informelle, ou laisser le traducteur décider. |
| Valeurs par défaut des nouvelles tâches | Enregistrer les traductions comme | Brouillons (par défaut), comme l’original, ou publiées. |
| | Traductions existantes | Les conserver, mettre à jour les obsolètes, ou retraduire (voir ci-dessous). |
| | Identifiants d’URL (slugs) | Traduit, traduit en lettres latines, identifiant en anglais, ou original. |
| | Quels originaux | Originaux publiés, privés, planifiés et/ou brouillons. |
| Langue de l’extension | Afficher Lingobridge en | Langue des écrans propres à l’extension, indépendante de la langue de WordPress. |
| Avancé | Mémoire de traduction | Réutiliser les traductions précédentes d’un même texte (réduit les coûts). |
| | Journal de débogage | Écrit les erreurs dans le journal d’erreurs PHP lorsque `WP_DEBUG_LOG` est activé. Aucun contenu ni aucune clé n’est journalisé. |
| | Nettoyer lors de la désinstallation | Supprime les réglages, les clés, les tâches et la mémoire. Les pages traduites sont toujours conservées. |

## Traductions existantes et identifiants dans les URL

**Traductions existantes**

- **Les conserver** (*Keep them*, par défaut) : seules les traductions manquantes sont créées.
- **Mettre à jour les obsolètes** (*Update outdated ones*) : une traduction est mise à jour lorsque son original a changé depuis que Lingobridge l’a écrite. Les pages et les menus modifiés à la main sont conservés. Les doublons WPML sont traduits et perdent leur marque de doublon.
- **Retraduire** (*Translate again*) : chaque traduction est réécrite, y compris celles modifiées à la main.

**Identifiants d’URL (slugs)**

- **Identifiant traduit** à partir du titre traduit, **lettres latines** pour le russe, l’arabe, le chinois et d’autres langues, **identifiant en anglais** (des mots anglais dans l’URL de chaque langue : l’identifiant de la traduction anglaise, ou le titre traduit en anglais), ou **Original**.
- L’identifiant d’une traduction publiée n’est jamais modifié, afin que les URL existantes continuent de fonctionner. Seul un brouillon non publié qui porte encore l’identifiant de l’original en reçoit un nouveau.

## Mémoire de traduction

Chaque texte renvoyé par un service est enregistré avec sa paire de langues et réutilisé : la même phrase n’est donc jamais payée deux fois. L’écran **Mémoire** (*Memory*, réservé aux administrateurs) permet de rechercher, de filtrer par paire de langues, de modifier et de supprimer des entrées. Une entrée modifiée doit conserver ses marqueurs de balisage (`<x1/>`) ; elle est alors utilisée par toutes les traductions suivantes, y compris par *Retraduire*, et une nouvelle réponse d’un service ne la remplace jamais. Les pages traduites ne changent que lorsqu’elles sont retraduites.

## WP-CLI

```bash
# Traduire tout le site en anglais et en allemand en tant qu’utilisateur « admin »
wp lingobridge translate --langs=en,de --user=admin

# Uniquement les pages et les produits, sans les menus, publication immédiate, mise à jour des traductions obsolètes
wp lingobridge translate --langs=fr --post-types=page,product --no-menus --status=publish --existing=outdated --user=admin

# Traiter les tâches en file d’attente (utile depuis un cron serveur au lieu de WP-Cron)
wp lingobridge run

# Afficher les tâches récentes ou une tâche précise
wp lingobridge status
wp lingobridge status 12
```

Options de `translate` : `--langs` (obligatoire, codes WPML), `--post-types`, `--taxonomies`, `--[no-]menus`, `--[no-]strings` (textes du site), `--[no-]media` (textes des images), `--status=draft|publish|source`, `--existing=skip|outdated|overwrite`, `--user`. La commande se termine avec le code 1 si un élément a échoué.

## Configuration dans wp-config.php

```php
// Clés API (toujours prioritaires sur les clés enregistrées dans l’écran des réglages)
define( 'LINGOBRIDGE_API_KEY_OPENAI', 'sk-...' );
define( 'LINGOBRIDGE_API_KEY_ANTHROPIC', '...' );
define( 'LINGOBRIDGE_API_KEY_DEEPL', '...' );
// Autres services : LINGOBRIDGE_API_KEY_GEMINI, _GOOGLE, _OPENROUTER, _DEEPSEEK, _MISTRAL, _GROQ, _CUSTOM, _LIBRETRANSLATE

// Clé de chiffrement propre pour les clés API stockées (par défaut : dérivée de vos clés de salage WordPress)
define( 'LINGOBRIDGE_ENCRYPTION_KEY', 'a-long-random-string' );

// Masquer tous les liens de soutien et la bannière de soutien
define( 'LINGOBRIDGE_DONATE_URL', '' );
```

## Sécurité et confidentialité

- **Marqueurs et validation.** Les balises HTML, les commentaires et commentaires de blocs, les codes courts, les URL, les adresses e-mail, `%%yoast%%`, `#aioseo`, `%rankmath%`, les `{placeholders}` et les termes protégés deviennent des marqueurs de type `<x1/>`. Chacun doit revenir exactement une fois. Une réponse de service qui ajoute du HTML, des attributs ou des codes courts absents de l’original est rejetée : un service ne peut donc pas injecter `<script>` ou `onerror=` dans vos pages.
- **Pas de résultats partiels.** Les éléments en échec ne sont jamais enregistrés, et le texte source n’est jamais sauvegardé comme « traduction ». Les longues pages sont découpées aux limites des blocs, et les éléments qui continuent de planter sont marqués en échec après cinq tentatives.
- **Autorisations.** Toutes les routes REST vérifient les capacités (`lingobridge_translate` ou `manage_options`, ainsi que `edit_post` pour les pages individuelles). Les utilisateurs qui n’ont pas le droit de publier ne produisent que des brouillons.
- **Clés.** Stockées chiffrées avec `secretbox` de libsodium, jamais affichées, jamais journalisées, ou définies dans `wp-config.php`.
- **Flux de données.** Rien n’est envoyé tant que vous ne lancez pas une traduction ou ne testez pas la connexion. Seuls le texte sélectionné, la paire de langues et la description facultative de votre site sont transmis au service choisi ; votre clé n’est envoyée qu’à ce service. Rien n’est envoyé à l’auteur de l’extension. Pas de suivi, pas de mises à jour à distance, pas de scripts, polices ou styles externes.

La liste complète des services, avec leurs conditions d’utilisation et leurs politiques de confidentialité, se trouve dans [readme.txt](readme.txt), sous *External services*.

## Langues des écrans

Les écrans de l’extension sont disponibles en **anglais, turc, allemand, français, espagnol, italien, portugais (Brésil), russe et arabe**. Par défaut, ils suivent la langue WordPress de l’utilisateur. Sous **Réglages → Langue de l’extension** (*Settings → Plugin language*), vous pouvez afficher Lingobridge dans une autre langue que WordPress, par exemple en anglais sur un site en turc. L’arabe s’affiche de droite à gauche.

Pour ajouter une langue, copiez `languages/lingobridge.pot` vers `lingobridge-{locale}.po`, traduisez-le, puis générez les fichiers binaires et JavaScript :

```bash
wp i18n make-mo languages
wp i18n make-php languages
wp i18n make-json languages --no-purge
```

et ajoutez la locale avec le filtre `lingobridge_interface_languages` (ou envoyez une pull request).

## Problèmes connus et limites

Les points ouverts connus, avec leurs solutions de contournement, sont listés dans **[docs/KNOWN-ISSUES.md](docs/KNOWN-ISSUES.md)**. Les plus importants :

- Les traductions de catégories modifiées à la main peuvent être écrasées par *Mettre à jour les obsolètes* (les pages et les menus sont protégés).
- Choisir *Brouillons* ne remet pas en brouillon une traduction déjà publiée lorsqu’elle est mise à jour.
- Une traduction d’essai et une exécution WP-CLI lancées au même moment peuvent traduire deux fois la même page.
- Pas encore testée avec WPML String Translation, Yoast SEO Multilingual, ACF Pro et Elementor Pro sur une matrice de tests complète, ni sur des réseaux WordPress multisite.

## Étendre Lingobridge

Filtres :

| Filtre | Rôle |
| --- | --- |
| `lingobridge_post_adapters` | Ajouter un `Content\PostAdapter` pour un autre constructeur de pages, une autre extension SEO ou de champs. |
| `lingobridge_elementor_widgets` | Associer les types de widgets Elementor à leurs réglages de texte. |
| `lingobridge_block_attributes` | Attributs de blocs à traduire, par nom de bloc. |
| `lingobridge_translated_custom_fields` | Clés des champs personnalisés à traduire. |
| `lingobridge_meta_denylist` | Clés méta qui ne sont jamais copiées dans les traductions. |
| `lingobridge_post_segments` | Modifier les segments d’une publication avant la traduction. |
| `lingobridge_job_units` | Modifier la liste des éléments d’une tâche. |
| `lingobridge_provider_definitions`, `lingobridge_make_provider` | Ajouter ou remplacer un service de traduction. |
| `lingobridge_deepl_target_code` | Associer un code de langue WPML à un code cible DeepL. |
| `lingobridge_interface_languages` | Langues proposées pour les écrans de l’extension. |
| `lingobridge_donate_url` | URL de la page de soutien ; une chaîne vide masque tous les liens de soutien. |

Actions : `lingobridge_post_translated` (après l’écriture d’une publication), `lingobridge_job_finished` (après la fin d’une tâche).

Signatures et exemples : **[docs/HOOKS.md](docs/HOOKS.md)**.

## Développement

```bash
composer install                                   # PHPUnit 9, PHPCS + WordPress Coding Standards
vendor/bin/phpcs                                   # normes de codage (phpcs.xml.dist)
LINGOBRIDGE_WP_DIR=/path/to/wordpress vendor/bin/phpunit
```

Les tests unitaires et d’intégration s’exécutent sur une vraie installation WordPress, avec une doublure de test de WPML (`tests/fixtures/wpml-mock.php`) et un faux service de traduction, car WPML ne peut pas être téléchargé en CI. Les tests de bout en bout avec vos propres licences de WPML, Elementor, ACF, WooCommerce et des extensions SEO s’exécutent dans Docker : voir [tests/e2e/README.md](tests/e2e/README.md). Les notes d’architecture se trouvent dans [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md), le guide des tests dans [docs/TESTING.md](docs/TESTING.md).

Les icônes sont générées dans `views/icons.php` avec `php bin/build-icons.php /path/to/mx-icons/assets/icons`.

## Structure du projet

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

## Contribuer, sécurité, assistance

- Lisez **[CONTRIBUTING.md](CONTRIBUTING.md)** avant d’envoyer une pull request.
- Signalez les problèmes de sécurité en privé, comme décrit dans **[SECURITY.md](SECURITY.md)**, et non dans des tickets publics.
- Lingobridge est gratuite. Si elle vous fait gagner du temps, vous pouvez soutenir son développement sur [Buy Me a Coffee](https://buymeacoffee.com/mehmetaksoy).

## Licence et marques

GPL-2.0-or-later, voir [LICENSE](LICENSE). Icônes : [MX Icons](https://github.com/ig-imanish/mx-icons), licence MIT ([licenses/mx-icons.txt](licenses/mx-icons.txt)).

WPML, Yoast SEO, All in One SEO, Rank Math, Elementor, ACF, WooCommerce, Contact Form 7, WPForms, Ninja Forms et les noms des services de traduction sont des marques de leurs propriétaires respectifs. Lingobridge n’est ni affiliée à eux ni approuvée par eux, et ne contient aucun de leur code.
