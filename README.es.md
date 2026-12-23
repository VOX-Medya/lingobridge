# Lingobridge – Traductor con IA para WPML

[English](README.md) · [Türkçe](README.tr.md) · [Deutsch](README.de.md) · [Français](README.fr.md) · **Español** · [Italiano](README.it.md) · [Português (Brasil)](README.pt-BR.md) · [Русский](README.ru.md) · [العربية](README.ar.md)

**[Descargar desde WordPress.org](https://wordpress.org/plugins/lingobridge/)**

> **Requiere WPML.** Lingobridge es un complemento de traducción para el plugin WPML Multilingual CMS. Rellena los idiomas de tu sitio WPML con traducciones por IA o automáticas y no funciona sin WPML, que instalas y licencias tú mismo.

Traduce un sitio de WordPress terminado a nuevos idiomas de una sola vez: páginas y entradas, Elementor, bloques de Gutenberg, campos de ACF, datos de Yoast SEO / All in One SEO / Rank Math, slugs de URL, categorías, menús, imágenes, productos de WooCommerce, formularios y los textos del sitio de WPML String Translation. Lingobridge usa tu propia instalación de WPML y tu propia clave de API de traducción. Es libre y de código abierto (GPL-2.0-or-later): incluye todas las funciones y no existe ninguna versión de pago.

> **Versión 2.0.0.** Haz una copia de seguridad completa antes de traducir un sitio en producción y traduce primero una página de prueba.

---

## Índice

- [Por qué Lingobridge](#por-qué-lingobridge)
- [Qué se traduce](#qué-se-traduce)
- [Servicios de traducción](#servicios-de-traducción)
- [Requisitos](#requisitos)
- [Instalación](#instalación)
- [Inicio rápido](#inicio-rápido)
- [Ajustes](#ajustes)
- [Traducciones existentes y slugs de URL](#traducciones-existentes-y-slugs-de-url)
- [Memoria de traducción](#memoria-de-traducción)
- [WP-CLI](#wp-cli)
- [Configuración en wp-config.php](#configuración-en-wp-configphp)
- [Seguridad y privacidad](#seguridad-y-privacidad)
- [Idiomas de la interfaz](#idiomas-de-la-interfaz)
- [Problemas conocidos y límites](#problemas-conocidos-y-límites)
- [Ampliar Lingobridge](#ampliar-lingobridge)
- [Desarrollo](#desarrollo)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Contribuciones, seguridad y soporte](#contribuciones-seguridad-y-soporte)
- [Licencia y marcas comerciales](#licencia-y-marcas-comerciales)

---

## Por qué Lingobridge

WPML es muy bueno guardando y sirviendo traducciones: selectores de idioma, etiquetas hreflang, URL traducidas y mapas del sitio. Lo lento es llevar un sitio terminado *a* un nuevo idioma. Esa es la parte que hace Lingobridge:

- **Un solo asistente.** Comprueba la configuración → elige los idiomas y el contenido → traduce una página como prueba → traduce todo el sitio en segundo plano → publica los borradores con un clic.
- **Nunca se escribe nada roto.** El código, los enlaces, los shortcodes, los comentarios de bloque, las variables de SEO y tus palabras protegidas se sustituyen por marcadores antes de traducir y se comprueban después. Si falta o sobra algo, el elemento falla y la página se queda como estaba.
- **Tus claves, tus costes.** El contenido va directamente de tu servidor al servicio que elijas. Sin cuenta, sin créditos y sin enviar datos al autor del plugin.
- **Hecho para sitios reales.** Los diseños de Elementor, los campos anidados de ACF, los plugins de SEO, las tiendas, los formularios y los menús se tratan con adaptadores específicos, no traduciendo HTML en bruto y esperando que salga bien.

## Qué se traduce

| Área | Detalles |
| --- | --- |
| Entradas y páginas | Todos los tipos de contenido que traduce WPML: título, contenido, extracto. Las páginas superiores van antes que las inferiores, así el árbol de páginas se mantiene intacto. |
| Editor de bloques | El contenido se traduce como HTML; también se traduce el texto de los ajustes de los bloques (etiquetas, textos de ejemplo, textos alternativos, botones). |
| Elementor | Widgets, plantillas, widgets globales, widgets atómicos de Elementor 4; los enlaces internos apuntan a las páginas traducidas. |
| ACF | Campos de texto, área de texto, WYSIWYG y enlace, también dentro de repetidores, grupos y contenido flexible. Los campos que WPML copia o ignora se dejan a WPML. |
| Campos personalizados | Campos configurados como *Traducir* (*Translate*) en WPML. |
| Yoast SEO | Título SEO, metadescripción, frase clave principal y frases clave relacionadas, textos de Open Graph y X, título de las migas de pan, categoría principal, datos SEO de los términos. |
| All in One SEO | Título SEO, descripción, frases clave, textos para redes sociales. |
| Rank Math | Título, descripción, palabras clave, textos para redes sociales; se conservan las `%variables%`. |
| Slugs de URL | A partir del título traducido, en letras latinas, con palabras en inglés para todos los idiomas o el slug del original. Las URL publicadas nunca se cambian. |
| Taxonomías | Categorías, etiquetas y taxonomías personalizadas con su jerarquía, descripciones y datos SEO. |
| Menús | Los elementos apuntan a las páginas y categorías traducidas; los elementos del selector de idioma de WPML no se copian. |
| Textos del sitio | WPML String Translation: plantillas de títulos SEO, migas de pan, etiquetas y opciones de ACF, nombres de tipos de contenido, títulos de widgets, descripción corta, correos de la tienda, textos de WPForms y Ninja Forms. |
| Imágenes | WPML Media Translation: título, texto alternativo, leyenda y descripción de las imágenes que usa tu contenido; las páginas apuntan a la copia de la imagen de su idioma. |
| WooCommerce | Con WooCommerce Multilingual: productos, los atributos propios del producto y las descripciones de las variaciones después de la sincronización de WCML. |
| Formularios | Etiquetas, botones, mensajes y correos de Contact Form 7 (se conservan las etiquetas de formulario y de correo), WPForms y Ninja Forms. |

## Servicios de traducción

| Servicio | Tipo | Notas |
| --- | --- | --- |
| OpenAI | Modelo de IA | Modelo por defecto `gpt-4.1-mini`; se puede introducir cualquier modelo de chat. |
| Anthropic Claude | Modelo de IA | Por defecto `claude-haiku-4-5`. |
| Google Gemini | Modelo de IA | Por defecto `gemini-2.5-flash`. |
| OpenRouter | Pasarela de IA | Muchos modelos con una sola clave. |
| DeepSeek, Mistral, Groq | Modelo de IA | API compatibles con OpenAI. |
| Endpoint personalizado | Modelo de IA | Cualquier servidor compatible con OpenAI, p. ej., Ollama o LM Studio (modelos locales, sin coste de API). |
| DeepL | Motor de traducción | API Free y Pro; admite el tratamiento formal o informal. |
| Google Cloud Translation | Motor de traducción | API v2. |
| LibreTranslate | Motor de traducción | Servidor público o autoalojado. |

Los modelos de IA también reciben la descripción de tu sitio y tus instrucciones de traducción, para que puedan seguir tu tono y tu terminología. DeepL solo las usa como contexto; Google y LibreTranslate las ignoran.

## Requisitos

- WordPress 6.5 o posterior (probado hasta la 7.2), PHP 7.4 o posterior (probado con 8.1 y 8.3)
- **WPML Multilingual CMS**, instalado, configurado y con licencia a tu cargo. Lingobridge usa la API pública de WPML y no contiene código de WPML.
- Complementos de WPML recomendados, según lo que use tu sitio: String Translation (textos del sitio), Media Translation (imágenes), WooCommerce Multilingual (tienda), Yoast SEO Multilingual, ACFML.
- Una clave de API de uno de los servicios anteriores o un servidor local compatible con OpenAI.
- La extensión `sodium` de PHP (incluida en PHP 7.2+) para guardar las claves cifradas.

## Instalación

**Desde WordPress.org (recomendado).** Ve a *Plugins → Añadir nuevo*, busca *Lingobridge*, instálalo y actívalo. También puedes descargarlo desde su [página de WordPress.org](https://wordpress.org/plugins/lingobridge/).

**Desde un ZIP de una versión publicada.** Descarga el ZIP, ve a *Plugins → Añadir nuevo → Subir plugin* (*Plugins → Add New → Upload Plugin*), súbelo y actívalo.

**Desde este repositorio.**

```bash
cd wp-content/plugins
git clone https://github.com/VOX-Medya/lingobridge.git
wp plugin activate lingobridge
```

El plugin no tiene dependencias en tiempo de ejecución; `composer install` solo hace falta para las herramientas de desarrollo.

**Crear un ZIP limpio** (sin pruebas ni archivos de desarrollo, usando `.distignore`):

```bash
wp dist-archive . ../lingobridge.zip
```

## Inicio rápido

1. Configura WPML y añade tus idiomas.
2. Abre **Lingobridge → Ajustes** (*Settings*), elige un servicio de traducción, introduce tu clave de API y pulsa **Probar la conexión guardada** (*Test saved connection*).
3. Si quieres, describe tu sitio (lectores, tono, términos preferidos) y anota las palabras que no se deben traducir nunca (nombres de marcas y productos).
4. Abre **Lingobridge → Traducir sitio** (*Translate site*):
   1. La comprobación muestra si WPML, tus idiomas y el servicio están listos.
   2. Elige los idiomas de destino y el contenido. Verás cuántos caracteres se van a enviar.
   3. Traduce primero una página y revísala (se muestran los enlaces para ver la vista previa y editarla).
   4. Inicia el trabajo. Primero van las categorías y las imágenes, luego las páginas y entradas, y después los menús y los textos del sitio. Puedes cerrar la pantalla; el trabajo continúa en segundo plano. Siempre puedes pausar, continuar, detener y reintentar.
5. Abre **Trabajos e informes** (*Jobs & reports*), revisa cada elemento y pulsa **Publicar todos los borradores** (*Publish all drafts*).

## Ajustes

| Sección | Ajuste | Qué hace |
| --- | --- | --- |
| Servicio de traducción | Servicio, clave de API, modelo, URL del endpoint | Qué servicio traduce. Las claves se guardan cifradas; la pantalla solo muestra los últimos caracteres. |
| | Servidores locales | Permite endpoints en este servidor o en la red local (desactivado por defecto, protege frente a SSRF). |
| Estilo de traducción | Descripción del sitio e instrucciones de traducción | Hasta 2000 caracteres que se envían a los servicios de IA con cada solicitud. |
| | No traducir nunca | Nombres de marcas, productos y lugares, uno por línea; se quedan exactamente como están escritos. |
| | Tratamiento | Formal, informal o dejar que decida el traductor. |
| Valores por defecto para nuevos trabajos | Guardar traducciones como | Borradores (por defecto), como el original o publicadas. |
| | Traducciones existentes | Conservarlas, actualizar las desactualizadas o volver a traducir (ver más abajo). |
| | Slugs de URL | Traducido, traducido en letras latinas, slug en inglés u original. |
| | Qué originales | Originales publicados, privados, programados o en borrador. |
| Idioma del plugin | Mostrar Lingobridge en | Idioma de las pantallas propias del plugin, independiente del idioma de WordPress. |
| Avanzado | Memoria de traducción | Reutiliza traducciones anteriores del mismo texto (ahorra costes). |
| | Registro de depuración | Escribe los errores en el registro de errores de PHP cuando `WP_DEBUG_LOG` está activo. No se registran contenidos ni claves. |
| | Limpiar al desinstalar | Borra los ajustes, las claves, los trabajos y la memoria. Las páginas traducidas siempre se mantienen. |

## Traducciones existentes y slugs de URL

**Traducciones existentes**

- **Conservarlas** (por defecto): solo se crean las traducciones que faltan.
- **Actualizar las desactualizadas:** una traducción se actualiza cuando su original ha cambiado desde que Lingobridge la escribió. Las páginas y menús editados a mano se conservan. Los duplicados de WPML se traducen y pierden su marca de duplicado.
- **Volver a traducir:** todas las traducciones se vuelven a escribir, también las editadas a mano.

**Slugs de URL**

- **Slug traducido** a partir del título traducido, **letras latinas** para ruso, árabe, chino y otros, **slug en inglés** (palabras en inglés en la URL de todos los idiomas: el slug de la traducción al inglés o el título traducido al inglés), u **Original**.
- El slug de una traducción publicada nunca se cambia, así que las URL existentes siguen funcionando. Solo recibe un slug nuevo un borrador sin publicar que aún lleva el slug del original.

## Memoria de traducción

Cada texto que devuelve un servicio se guarda con su par de idiomas y se reutiliza, así que nunca pagas dos veces por la misma frase. La pantalla **Memoria** (*Memory*, solo para administradores) te permite buscar, filtrar por par de idiomas, editar y borrar registros. Un registro editado debe conservar sus marcadores de código (`<x1/>`); a partir de entonces lo usan todas las traducciones posteriores, también *Volver a traducir*, y una nueva respuesta del servicio nunca lo sustituye. Las páginas traducidas solo cambian cuando se vuelven a traducir.

## WP-CLI

```bash
# Traducir todo el sitio al inglés y al alemán como el usuario "admin"
wp lingobridge translate --langs=en,de --user=admin

# Solo páginas y productos, sin menús, publicar al instante, actualizar las traducciones desactualizadas
wp lingobridge translate --langs=fr --post-types=page,product --no-menus --status=publish --existing=outdated --user=admin

# Procesar los trabajos en cola (útil desde un cron del servidor en lugar de WP-Cron)
wp lingobridge run

# Mostrar los trabajos recientes o un trabajo concreto
wp lingobridge status
wp lingobridge status 12
```

Opciones de `translate`: `--langs` (obligatoria, códigos de WPML), `--post-types`, `--taxonomies`, `--[no-]menus`, `--[no-]strings` (textos del sitio), `--[no-]media` (textos de las imágenes), `--status=draft|publish|source`, `--existing=skip|outdated|overwrite`, `--user`. El comando termina con el código 1 si ha fallado algún elemento.

## Configuración en wp-config.php

```php
// Claves de API (siempre tienen prioridad sobre las claves guardadas en la pantalla de ajustes)
define( 'LINGOBRIDGE_API_KEY_OPENAI', 'sk-...' );
define( 'LINGOBRIDGE_API_KEY_ANTHROPIC', '...' );
define( 'LINGOBRIDGE_API_KEY_DEEPL', '...' );
// Otros servicios: LINGOBRIDGE_API_KEY_GEMINI, _GOOGLE, _OPENROUTER, _DEEPSEEK, _MISTRAL, _GROQ, _CUSTOM, _LIBRETRANSLATE

// Clave de cifrado propia para las claves de API guardadas (por defecto: derivada de las salts de tu WordPress)
define( 'LINGOBRIDGE_ENCRYPTION_KEY', 'a-long-random-string' );

// Ocultar todos los enlaces de apoyo y el banner de apoyo
define( 'LINGOBRIDGE_DONATE_URL', '' );
```

## Seguridad y privacidad

- **Marcadores y validación.** Las etiquetas HTML, los comentarios y comentarios de bloque, los shortcodes, las URL, las direcciones de correo electrónico, `%%yoast%%`, `#aioseo`, `%rankmath%`, los `{placeholders}` y los términos protegidos se convierten en marcadores del tipo `<x1/>`. Cada uno debe volver exactamente una vez. Se rechaza cualquier respuesta del servicio que añada HTML, atributos o shortcodes que no estaban en el original, así que un servicio no puede inyectar `<script>` ni `onerror=` en tus páginas.
- **Nada de resultados a medias.** Los elementos fallidos nunca se escriben, y el texto original nunca se guarda como «traducción». Las páginas largas se dividen por los límites de los bloques, y los elementos que siguen fallando se marcan como fallidos tras cinco intentos.
- **Permisos.** Todas las rutas REST comprueban las capacidades (`lingobridge_translate` o `manage_options`, además de `edit_post` para páginas individuales). Los usuarios que no pueden publicar solo generan borradores.
- **Claves.** Se guardan cifradas con `secretbox` de libsodium, nunca se muestran ni se registran, o se definen en `wp-config.php`.
- **Flujo de datos.** No se envía nada hasta que inicias una traducción o pruebas la conexión. Solo el texto seleccionado, el par de idiomas y la descripción opcional de tu sitio van al servicio que hayas elegido; tu clave solo va a ese servicio. No se envía nada al autor del plugin. Sin seguimiento, sin actualizaciones remotas, sin scripts, fuentes ni estilos externos.

La lista completa de servicios con sus condiciones y políticas de privacidad está en [readme.txt](readme.txt), en la sección *External services*.

## Idiomas de la interfaz

Las pantallas del plugin están disponibles en **inglés, turco, alemán, francés, español, italiano, portugués (Brasil), ruso y árabe**. Por defecto siguen el idioma de WordPress del usuario. En **Ajustes → Idioma del plugin** (*Settings → Plugin language*) puedes mostrar Lingobridge en un idioma distinto al de WordPress, por ejemplo en inglés en un sitio en turco. El árabe se muestra de derecha a izquierda.

Para añadir un idioma, copia `languages/lingobridge.pot` a `lingobridge-{locale}.po`, tradúcelo y luego genera los archivos binarios y de JavaScript:

```bash
wp i18n make-mo languages
wp i18n make-php languages
wp i18n make-json languages --no-purge
```

y añade el locale con el filtro `lingobridge_interface_languages` (o envía una pull request).

## Problemas conocidos y límites

Los puntos abiertos conocidos, con sus soluciones provisionales, están en **[docs/KNOWN-ISSUES.md](docs/KNOWN-ISSUES.md)**. Los más importantes:

- *Actualizar las desactualizadas* puede sobrescribir las traducciones de categorías editadas a mano (las páginas y los menús están protegidos).
- Elegir *Borradores* no vuelve a convertir en borrador una traducción ya publicada cuando se actualiza.
- Una traducción de prueba y una ejecución de WP-CLI iniciadas en el mismo momento pueden traducir la misma página dos veces.
- Aún no se ha probado con WPML String Translation, Yoast SEO Multilingual, ACF Pro y Elementor Pro en una matriz de pruebas completa, ni en redes multisitio de WordPress.

## Ampliar Lingobridge

Filtros:

| Filtro | Propósito |
| --- | --- |
| `lingobridge_post_adapters` | Añadir un `Content\PostAdapter` para otro maquetador, plugin de SEO o de campos. |
| `lingobridge_elementor_widgets` | Asignar los tipos de widget de Elementor a sus ajustes de texto. |
| `lingobridge_block_attributes` | Atributos de bloque que se traducen, por nombre de bloque. |
| `lingobridge_translated_custom_fields` | Claves de campos personalizados que se traducen. |
| `lingobridge_meta_denylist` | Claves meta que nunca se copian a las traducciones. |
| `lingobridge_post_segments` | Cambiar los segmentos de una entrada antes de traducirla. |
| `lingobridge_job_units` | Cambiar la lista de elementos de un trabajo. |
| `lingobridge_provider_definitions`, `lingobridge_make_provider` | Añadir o sustituir un servicio de traducción. |
| `lingobridge_deepl_target_code` | Asignar un código de idioma de WPML a un código de destino de DeepL. |
| `lingobridge_interface_languages` | Idiomas que se ofrecen para las pantallas del plugin. |
| `lingobridge_donate_url` | URL de la página de apoyo; una cadena vacía oculta todos los enlaces de apoyo. |

Acciones: `lingobridge_post_translated` (después de escribir una entrada), `lingobridge_job_finished` (después de que termine un trabajo).

Firmas y ejemplos: **[docs/HOOKS.md](docs/HOOKS.md)**.

## Desarrollo

```bash
composer install                                   # PHPUnit 9, PHPCS + WordPress Coding Standards
vendor/bin/phpcs                                   # estándares de código (phpcs.xml.dist)
LINGOBRIDGE_WP_DIR=/path/to/wordpress vendor/bin/phpunit
```

Las pruebas unitarias y de integración se ejecutan sobre una instalación real de WordPress con un doble de pruebas de WPML (`tests/fixtures/wpml-mock.php`) y un servicio de traducción simulado, porque WPML no se puede descargar en la CI. Las pruebas de extremo a extremo con tus propios WPML, Elementor, ACF, WooCommerce y plugins de SEO con licencia se ejecutan en Docker: consulta [tests/e2e/README.md](tests/e2e/README.md). Las notas de arquitectura están en [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) y la guía de pruebas en [docs/TESTING.md](docs/TESTING.md).

Los iconos se generan en `views/icons.php` con `php bin/build-icons.php /path/to/mx-icons/assets/icons`.

## Estructura del proyecto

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

## Contribuciones, seguridad y soporte

- Lee **[CONTRIBUTING.md](CONTRIBUTING.md)** antes de enviar una pull request.
- Informa de los problemas de seguridad de forma privada como se describe en **[SECURITY.md](SECURITY.md)**, no en issues públicas.
- Lingobridge es gratuito. Si te ahorra tiempo, puedes apoyar su desarrollo en [Buy Me a Coffee](https://buymeacoffee.com/mehmetaksoy).

## Licencia y marcas comerciales

GPL-2.0-or-later, consulta [LICENSE](LICENSE). Iconos: [MX Icons](https://github.com/ig-imanish/mx-icons), licencia MIT ([licenses/mx-icons.txt](licenses/mx-icons.txt)).

WPML, Yoast SEO, All in One SEO, Rank Math, Elementor, ACF, WooCommerce, Contact Form 7, WPForms, Ninja Forms y los nombres de los servicios de traducción son marcas comerciales de sus respectivos propietarios. Lingobridge no está afiliado a ellos ni cuenta con su respaldo, y no contiene nada de su código.
