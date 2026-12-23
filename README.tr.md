# Lingobridge – WPML için Yapay Zekâ Çevirmeni

[English](README.md) · **Türkçe** · [Deutsch](README.de.md) · [Français](README.fr.md) · [Español](README.es.md) · [Italiano](README.it.md) · [Português (Brasil)](README.pt-BR.md) · [Русский](README.ru.md) · [العربية](README.ar.md)

**[WordPress.org'dan indir](https://wordpress.org/plugins/lingobridge/)**

> **WPML gerektirir.** Lingobridge, WPML Multilingual CMS eklentisi için bir çeviri eklentisidir. WPML sitenizin dillerini yapay zekâ ya da makine çevirisiyle doldurur ve WPML olmadan çalışmaz; WPML'i kendiniz kurup lisanslarsınız.

Hazır bir WordPress sitesini tek seferde yeni dillere çevirin: sayfalar ve yazılar, Elementor, Gutenberg blokları, ACF alanları, Yoast SEO / All in One SEO / Rank Math verileri, URL slug'ları, kategoriler, menüler, görseller, WooCommerce ürünleri, formlar ve WPML String Translation'daki site metinleri. Lingobridge kendi WPML kurulumunuzu ve kendi çeviri API anahtarınızı kullanır. Ücretsiz ve açık kaynaklıdır (GPL-2.0-or-later): tüm özellikler dahildir, ücretli bir sürümü yoktur.

> **Sürüm 2.0.0.** Canlı bir siteyi çevirmeden önce tam yedek alın ve önce tek bir sayfayı deneme olarak çevirin.

---

## İçindekiler

- [Neden Lingobridge](#neden-lingobridge)
- [Neler çevrilir](#neler-çevrilir)
- [Çeviri servisleri](#çeviri-servisleri)
- [Gereksinimler](#gereksinimler)
- [Kurulum](#kurulum)
- [Hızlı başlangıç](#hızlı-başlangıç)
- [Ayarlar](#ayarlar)
- [Mevcut çeviriler ve URL slug'ları](#mevcut-çeviriler-ve-url-slugları)
- [Çeviri belleği](#çeviri-belleği)
- [WP-CLI](#wp-cli)
- [wp-config.php ile yapılandırma](#wp-configphp-ile-yapılandırma)
- [Güvenlik ve gizlilik](#güvenlik-ve-gizlilik)
- [Arayüz dilleri](#arayüz-dilleri)
- [Bilinen sorunlar ve sınırlar](#bilinen-sorunlar-ve-sınırlar)
- [Lingobridge'i genişletme](#lingobridgei-genişletme)
- [Geliştirme](#geliştirme)
- [Proje yapısı](#proje-yapısı)
- [Katkı, güvenlik, destek](#katkı-güvenlik-destek)
- [Lisans ve markalar](#lisans-ve-markalar)

---

## Neden Lingobridge

WPML çevirileri saklamakta ve sunmakta çok başarılıdır: dil değiştiriciler, hreflang etiketleri, çevrilmiş URL'ler ve site haritaları. Hazır bir siteyi yeni bir dile *taşımak* ise işin yavaş kısmıdır. Lingobridge tam olarak bu kısmı üstlenir:

- **Tek sihirbaz.** Kurulumu kontrol edin → dilleri ve içeriği seçin → deneme olarak tek bir sayfayı çevirin → tüm siteyi arka planda çevirin → taslakları tek tıkla yayınlayın.
- **Bozuk hiçbir şey yazılmaz.** İşaretlemeler, bağlantılar, kısa kodlar, blok yorumları, SEO değişkenleri ve korunan kelimeleriniz çeviriden önce yer tutucularla değiştirilir ve sonrasında kontrol edilir. Bir şey eksik ya da fazlaysa o öğe başarısız sayılır ve sayfa olduğu gibi kalır.
- **Anahtar sizin, maliyet sizin.** İçerik doğrudan sunucunuzdan seçtiğiniz servise gider. Hesap yok, kredi yok, eklentinin yazarına hiçbir veri gönderilmez.
- **Gerçek siteler için tasarlandı.** Elementor düzenleri, iç içe ACF alanları, SEO eklentileri, mağazalar, formlar ve menüler, ham HTML'i çevirip en iyisini ummak yerine bunlara özel bağdaştırıcılarla (adapter) işlenir.

## Neler çevrilir

| Alan | Ayrıntılar |
| --- | --- |
| Yazılar ve sayfalar | WPML'in çevirdiği tüm yazı türleri: başlık, içerik, özet. Önce üst sayfalar, sonra alt sayfalar çevrilir; böylece sayfa ağacı bozulmaz. |
| Blok düzenleyici | İçerik HTML olarak çevrilir; blok ayarlarındaki metinler de (etiketler, yer tutucular, alternatif metinler, düğmeler) çevrilir. |
| Elementor | Bileşenler, şablonlar, global bileşenler, Elementor 4 atomik bileşenleri; iç bağlantılar çevrilmiş sayfalara yönlendirilir. |
| ACF | Metin, metin alanı, WYSIWYG ve bağlantı alanları; tekrarlayıcıların (repeater), grupların ve esnek içeriğin (flexible content) içinde olanlar da. WPML'in kopyaladığı ya da yok saydığı alanlar WPML'e bırakılır. |
| Özel alanlar | WPML'de *Çevir* (*Translate*) olarak ayarlanmış alanlar. |
| Yoast SEO | SEO başlığı, meta açıklaması, odak ve ilgili anahtar ifadeler, Open Graph ve X metinleri, içerik haritası (breadcrumb) başlığı, birincil kategori, terimlerin SEO verileri. |
| All in One SEO | SEO başlığı, açıklama, anahtar ifadeler, sosyal medya metinleri. |
| Rank Math | Başlık, açıklama, anahtar kelimeler, sosyal medya metinleri; `%variables%` olduğu gibi korunur. |
| URL slug'ları | Çevrilmiş başlıktan, Latin harfli, her dil için İngilizce kelimelerle ya da orijinal slug. Yayındaki URL'ler asla değiştirilmez. |
| Taksonomiler | Kategoriler, etiketler ve özel taksonomiler; hiyerarşi, açıklamalar ve SEO verileriyle birlikte. |
| Menüler | Öğeler çevrilmiş sayfalara ve kategorilere yönlendirilir; WPML'in dil değiştirici öğeleri kopyalanmaz. |
| Site metinleri | WPML String Translation: SEO başlık şablonları, içerik haritaları (breadcrumb), ACF etiketleri ve seçenekleri, yazı türü adları, bileşen başlıkları, slogan, mağaza e-postaları, WPForms ve Ninja Forms metinleri. |
| Görseller | WPML Media Translation: içeriğinizde kullanılan görsellerin başlığı, alternatif metni, alt yazısı ve açıklaması; sayfalar görselin kendi dilindeki kopyasını kullanır. |
| WooCommerce | WooCommerce Multilingual ile: ürünler, ürüne özel nitelikler ve WCML'in eşitlemesinden sonra varyasyon açıklamaları. |
| Formlar | Contact Form 7 etiketleri, düğmeleri, mesajları ve e-postaları (form etiketleri ve posta etiketleri korunur), WPForms ve Ninja Forms. |

## Çeviri servisleri

| Servis | Tür | Notlar |
| --- | --- | --- |
| OpenAI | Yapay zekâ modeli | Varsayılan model `gpt-4.1-mini`; herhangi bir sohbet modeli girilebilir. |
| Anthropic Claude | Yapay zekâ modeli | Varsayılan `claude-haiku-4-5`. |
| Google Gemini | Yapay zekâ modeli | Varsayılan `gemini-2.5-flash`. |
| OpenRouter | Yapay zekâ ağ geçidi | Tek anahtarla birçok model. |
| DeepSeek, Mistral, Groq | Yapay zekâ modeli | OpenAI uyumlu API'ler. |
| Özel uç nokta | Yapay zekâ modeli | OpenAI uyumlu herhangi bir sunucu, örneğin Ollama ya da LM Studio (yerel modeller, API maliyeti yok). |
| DeepL | Çeviri motoru | Free ve Pro API; hitap biçimi (resmi/samimi) desteklenir. |
| Google Cloud Translation | Çeviri motoru | API v2. |
| LibreTranslate | Çeviri motoru | Herkese açık ya da kendi barındırdığınız sunucu. |

Yapay zekâ modellerine site tanımınız ve çeviri talimatlarınız da gönderilir; böylece üslubunuza ve terminolojinize uyabilirler. DeepL bunları yalnızca arka plan bilgisi olarak kullanır; Google ve LibreTranslate dikkate almaz.

## Gereksinimler

- WordPress 6.5 veya üzeri (7.2'ye kadar test edildi), PHP 7.4 veya üzeri (8.1 ve 8.3 ile test edildi)
- **WPML Multilingual CMS**; sizin tarafınızdan kurulmuş, ayarlanmış ve lisanslanmış olmalı. Lingobridge WPML'in herkese açık API'sini kullanır ve hiçbir WPML kodu içermez.
- Sitenizin kullandıklarına göre önerilen WPML eklentileri: String Translation (site metinleri), Media Translation (görseller), WooCommerce Multilingual (mağaza), Yoast SEO Multilingual, ACFML.
- Yukarıdaki servislerden biri için bir API anahtarı ya da yerel, OpenAI uyumlu bir sunucu.
- Anahtarların şifreli saklanması için PHP `sodium` eklentisi (PHP 7.2 ve sonrasında yerleşik gelir).

## Kurulum

**WordPress.org'dan (önerilen).** *Eklentiler → Yeni eklenti ekle* sayfasında *Lingobridge* diye aratın, kurun ve etkinleştirin. [WordPress.org sayfasından](https://wordpress.org/plugins/lingobridge/) da indirebilirsiniz.

**Sürüm ZIP dosyasından.** ZIP dosyasını indirin, *Eklentiler → Yeni eklenti ekle → Eklenti yükle* sayfasına gidin, dosyayı yükleyin ve etkinleştirin.

**Bu depodan.**

```bash
cd wp-content/plugins
git clone https://github.com/VOX-Medya/lingobridge.git
wp plugin activate lingobridge
```

Eklentinin çalışma zamanında hiçbir bağımlılığı yoktur; `composer install` yalnızca geliştirme araçları için gereklidir.

**Temiz bir ZIP oluşturun** (testler ve geliştirme dosyaları olmadan, `.distignore` kullanılarak):

```bash
wp dist-archive . ../lingobridge.zip
```

## Hızlı başlangıç

1. WPML'i kurun ve dillerinizi ekleyin.
2. **Lingobridge → Ayarlar** (*Settings*) sayfasını açın, bir çeviri servisi seçin, API anahtarınızı girin ve **Kayıtlı bağlantıyı test et** düğmesine basın.
3. İsterseniz sitenizi tanımlayın (okuyucular, üslup, tercih ettiğiniz terimler) ve asla çevrilmemesi gereken kelimeleri listeleyin (marka ve ürün adları).
4. **Lingobridge → Siteyi çevir** (*Translate site*) sayfasını açın:
   1. Kontrol adımı WPML'in, dillerinizin ve servisin hazır olup olmadığını gösterir.
   2. Hedef dilleri ve içeriği seçin. Kaç karakter gönderileceğini görürsünüz.
   3. Önce tek bir sayfayı çevirin ve inceleyin (önizleme ve düzenleme bağlantıları gösterilir).
   4. İşi başlatın. Önce kategoriler ve görseller, ardından sayfalar ve yazılar, en son menüler ve site metinleri çevrilir. Ekranı kapatabilirsiniz; iş arka planda devam eder. **Duraklat**, **Devam et**, **Durdur** ve **Yeniden dene** her zaman kullanılabilir.
5. **İşler ve raporlar** (*Jobs & reports*) sayfasını açın, her öğeyi kontrol edin ve **Tüm taslakları yayınla** düğmesine basın.

## Ayarlar

| Bölüm | Ayar | Ne işe yarar |
| --- | --- | --- |
| Çeviri servisi | Servis, API anahtarı, model, uç nokta adresi | Çeviriyi hangi servisin yapacağı. Anahtarlar şifreli saklanır; ekranda yalnızca son karakterleri gösterilir. |
| | Yerel sunucular | Bu sunucudaki ya da yerel ağdaki uç noktalara izin verir (varsayılan olarak kapalıdır, SSRF'e karşı korur). |
| Çeviri üslubu | Site tanımı ve çeviri talimatları | Her istekte yapay zekâ servislerine gönderilen en fazla 2.000 karakter. |
| | Asla çevirme | Marka, ürün ve yer adları, her satıra bir tane; tam olarak yazıldıkları gibi kalırlar. |
| | Hitap biçimi | Resmi, samimi ya da çevirmen karar versin. |
| Yeni işler için varsayılanlar | Çevirilerin kayıt biçimi | Taslaklar (varsayılan), orijinali gibi ya da yayında. |
| | Mevcut çeviriler | Koru, eskiyenleri güncelle ya da yeniden çevir (aşağıya bakın). |
| | URL'ler (slug) | Çevrilmiş, çevrilmiş ve Latin harfli, İngilizce slug ya da orijinal. |
| | Hangi orijinaller | Yayında, özel, zamanlanmış ve/veya taslak orijinaller. |
| Eklenti dili | Lingobridge'i şu dilde göster | Eklentinin kendi ekranlarının dili; WordPress dilinden bağımsızdır. |
| Gelişmiş | Çeviri belleği | Aynı metnin önceki çevirilerini yeniden kullanır (maliyeti düşürür). |
| | Hata kaydı | `WP_DEBUG_LOG` açıksa hataları PHP hata günlüğüne yazar. İçerik ya da anahtar kaydedilmez. |
| | Eklenti silinince temizle | Ayarları, anahtarları, işleri ve belleği siler. Çevrilmiş sayfalar her zaman kalır. |

## Mevcut çeviriler ve URL slug'ları

**Mevcut çeviriler**

- **Koru** (*Keep them*, varsayılan): yalnızca eksik çeviriler oluşturulur.
- **Eskiyenleri güncelle** (*Update outdated ones*): Lingobridge bir çeviriyi yazdıktan sonra orijinali değiştiyse çeviri güncellenir. Elle düzenlenmiş sayfalar ve menüler korunur. WPML kopyaları (duplicate) çevrilir ve kopya işaretlerini kaybeder.
- **Yeniden çevir** (*Translate again*): elle düzenlenmiş olanlar dahil tüm çeviriler yeniden yazılır.

**URL slug'ları**

- Çevrilmiş başlıktan **çevrilmiş slug**; Rusça, Arapça, Çince ve diğer diller için **Latin harfli**; **İngilizce slug** (her dilin URL'sinde İngilizce kelimeler: İngilizce çevirinin slug'ı ya da İngilizceye çevrilmiş başlık) veya **Orijinal**.
- Yayındaki bir çevirinin slug'ı asla değiştirilmez; böylece mevcut URL'ler çalışmaya devam eder. Yalnızca hâlâ orijinalin slug'ını taşıyan, yayınlanmamış bir taslak yeni bir slug alır.

## Çeviri belleği

Bir servisin döndürdüğü her metin, dil çiftiyle birlikte saklanır ve yeniden kullanılır; böylece aynı cümle için asla iki kez ödeme yapmazsınız. **Bellek** (*Memory*) ekranında (yalnızca yöneticiler) kayıtları arayabilir, dil çiftine göre filtreleyebilir, düzenleyebilir ve silebilirsiniz. Düzenlenen bir kayıt işaretleme yer tutucularını (`<x1/>`) korumalıdır; bundan sonra *Yeniden çevir* dahil sonraki tüm çevirilerde kullanılır ve servisten gelen yeni bir yanıt onun yerini asla almaz. Çevrilmiş sayfalar yalnızca yeniden çevrildiklerinde değişir.

## WP-CLI

```bash
# Tüm siteyi "admin" kullanıcısı olarak İngilizceye ve Almancaya çevir
wp lingobridge translate --langs=en,de --user=admin

# Yalnızca sayfalar ve ürünler, menüler hariç, hemen yayınla, eskimiş çevirileri güncelle
wp lingobridge translate --langs=fr --post-types=page,product --no-menus --status=publish --existing=outdated --user=admin

# Kuyruktaki işleri çalıştır (WP-Cron yerine sunucu cron'undan kullanışlıdır)
wp lingobridge run

# Son işleri ya da tek bir işi göster
wp lingobridge status
wp lingobridge status 12
```

`translate` komutunun seçenekleri: `--langs` (zorunlu, WPML kodları), `--post-types`, `--taxonomies`, `--[no-]menus`, `--[no-]strings` (site metinleri), `--[no-]media` (görsel metinleri), `--status=draft|publish|source`, `--existing=skip|outdated|overwrite`, `--user`. Herhangi bir öğe başarısız olursa komut 1 koduyla sonlanır.

## wp-config.php ile yapılandırma

```php
// API anahtarları (ayarlar ekranında kaydedilen anahtarlara her zaman üstün gelir)
define( 'LINGOBRIDGE_API_KEY_OPENAI', 'sk-...' );
define( 'LINGOBRIDGE_API_KEY_ANTHROPIC', '...' );
define( 'LINGOBRIDGE_API_KEY_DEEPL', '...' );
// Diğer servisler: LINGOBRIDGE_API_KEY_GEMINI, _GOOGLE, _OPENROUTER, _DEEPSEEK, _MISTRAL, _GROQ, _CUSTOM, _LIBRETRANSLATE

// Saklanan API anahtarları için kendi şifreleme anahtarınız (varsayılan: WordPress salt değerlerinizden türetilir)
define( 'LINGOBRIDGE_ENCRYPTION_KEY', 'a-long-random-string' );

// Tüm destek bağlantılarını ve destek afişini gizle
define( 'LINGOBRIDGE_DONATE_URL', '' );
```

## Güvenlik ve gizlilik

- **Yer tutucular ve doğrulama.** HTML etiketleri, yorumlar ve blok yorumları, kısa kodlar, URL'ler, e-posta adresleri, `%%yoast%%`, `#aioseo`, `%rankmath%`, `{placeholders}` ve korunan terimler `<x1/>` biçiminde yer tutuculara dönüştürülür. Her biri tam olarak bir kez geri gelmelidir. Orijinalde olmayan HTML, öznitelik ya da kısa kod ekleyen bir servis yanıtı reddedilir; böylece bir servis sayfalarınıza `<script>` ya da `onerror=` enjekte edemez.
- **Yarım sonuç yok.** Başarısız öğeler asla yazılmaz ve kaynak metin asla "çeviri" olarak kaydedilmez. Uzun sayfalar blok sınırlarından bölünür; sürekli hata veren öğeler beş denemeden sonra başarısız olarak işaretlenir.
- **Yetkiler.** Tüm REST rotaları yetkileri kontrol eder (`lingobridge_translate` ya da `manage_options`, tek sayfalar için ayrıca `edit_post`). Yayınlama yetkisi olmayan kullanıcılar yalnızca taslak oluşturur.
- **Anahtarlar.** libsodium `secretbox` ile şifreli saklanır, asla ekrana yazdırılmaz, asla günlüğe kaydedilmez; ya da `wp-config.php` içinde tanımlanır.
- **Veri akışı.** Siz bir çeviri başlatana ya da bağlantıyı test edene kadar hiçbir şey gönderilmez. Seçtiğiniz servise yalnızca seçilen metin, dil çifti ve isteğe bağlı site tanımınız gider; anahtarınız yalnızca o servise gider. Eklentinin yazarına hiçbir şey gönderilmez. İzleme yok, uzaktan güncelleme yok, harici betik, yazı tipi ya da stil yok.

Kullanım koşulları ve gizlilik politikalarıyla birlikte servislerin tam listesi [readme.txt](readme.txt) dosyasında *External services* başlığı altındadır.

## Arayüz dilleri

Eklentinin ekranları **İngilizce, Türkçe, Almanca, Fransızca, İspanyolca, İtalyanca, Portekizce (Brezilya), Rusça ve Arapça** olarak kullanılabilir. Varsayılan olarak kullanıcının WordPress dilini izlerler. **Ayarlar → Eklenti dili** (*Settings → Plugin language*) altında Lingobridge'i WordPress'ten farklı bir dilde gösterebilirsiniz; örneğin Türkçe bir sitede İngilizce. Arapça sağdan sola gösterilir.

Yeni bir dil eklemek için `languages/lingobridge.pot` dosyasını `lingobridge-{locale}.po` olarak kopyalayın, çevirin, ardından ikili ve JavaScript dosyalarını oluşturun:

```bash
wp i18n make-mo languages
wp i18n make-php languages
wp i18n make-json languages --no-purge
```

ve yerel ayarı `lingobridge_interface_languages` filtresiyle ekleyin (ya da bir pull request gönderin).

## Bilinen sorunlar ve sınırlar

Bilinen açık noktalar, geçici çözümleriyle birlikte **[docs/KNOWN-ISSUES.md](docs/KNOWN-ISSUES.md)** dosyasında listelenmiştir. En önemlileri:

- Elle düzenlenmiş kategori çevirilerinin üzerine *Eskiyenleri güncelle* ile yazılabilir (sayfalar ve menüler korunur).
- *Taslaklar* seçeneği, zaten yayında olan bir çeviriyi güncellendiğinde yeniden taslağa çevirmez.
- Aynı anda başlatılan bir tek sayfa denemesi ve bir WP-CLI çalıştırması aynı sayfayı iki kez çevirebilir.
- WPML String Translation, Yoast SEO Multilingual, ACF Pro ve Elementor Pro ile henüz tam bir test matrisinde test edilmedi; WordPress çoklu site (multisite) ağlarında da test edilmedi.

## Lingobridge'i genişletme

Filtreler:

| Filtre | Amaç |
| --- | --- |
| `lingobridge_post_adapters` | Başka bir sayfa oluşturucu, SEO ya da alan eklentisi için bir `Content\PostAdapter` ekler. |
| `lingobridge_elementor_widgets` | Elementor bileşen türlerini metin ayarlarıyla eşler. |
| `lingobridge_block_attributes` | Blok adına göre çevrilecek blok öznitelikleri. |
| `lingobridge_translated_custom_fields` | Çevrilecek özel alan anahtarları. |
| `lingobridge_meta_denylist` | Çevirilere asla kopyalanmayan meta anahtarları. |
| `lingobridge_post_segments` | Bir yazının bölümlerini çeviriden önce değiştirir. |
| `lingobridge_job_units` | Bir işin öğe listesini değiştirir. |
| `lingobridge_provider_definitions`, `lingobridge_make_provider` | Bir çeviri servisi ekler ya da değiştirir. |
| `lingobridge_deepl_target_code` | Bir WPML dil kodunu DeepL hedef koduyla eşler. |
| `lingobridge_interface_languages` | Eklentinin ekranları için sunulan diller. |
| `lingobridge_donate_url` | Destek sayfasının URL'si; boş bir metin tüm destek bağlantılarını gizler. |

Eylemler (actions): `lingobridge_post_translated` (bir yazı yazıldıktan sonra), `lingobridge_job_finished` (bir iş bittikten sonra).

İmzalar ve örnekler: **[docs/HOOKS.md](docs/HOOKS.md)**.

## Geliştirme

```bash
composer install                                   # PHPUnit 9, PHPCS + WordPress Coding Standards
vendor/bin/phpcs                                   # kodlama standartları (phpcs.xml.dist)
LINGOBRIDGE_WP_DIR=/path/to/wordpress vendor/bin/phpunit
```

Birim ve entegrasyon testleri, bir WPML test taklidi (`tests/fixtures/wpml-mock.php`) ve sahte bir çeviri servisiyle gerçek bir WordPress kurulumunda çalışır; çünkü WPML, CI ortamında indirilemez. Kendi lisanslı WPML, Elementor, ACF, WooCommerce ve SEO eklentilerinizle yapılan uçtan uca testler Docker'da çalışır: bkz. [tests/e2e/README.md](tests/e2e/README.md). Mimari notları [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) dosyasında, test rehberi [docs/TESTING.md](docs/TESTING.md) dosyasındadır.

Simgeler `php bin/build-icons.php /path/to/mx-icons/assets/icons` komutuyla `views/icons.php` dosyasına derlenir.

## Proje yapısı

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

## Katkı, güvenlik, destek

- Pull request göndermeden önce **[CONTRIBUTING.md](CONTRIBUTING.md)** dosyasını okuyun.
- Güvenlik sorunlarını herkese açık issue'larda değil, **[SECURITY.md](SECURITY.md)** dosyasında anlatıldığı şekilde gizli olarak bildirin.
- Lingobridge ücretsizdir. Size zaman kazandırıyorsa geliştirilmesine [Buy Me a Coffee](https://buymeacoffee.com/mehmetaksoy) adresinden destek olabilirsiniz.

## Lisans ve markalar

GPL-2.0-or-later, bkz. [LICENSE](LICENSE). Simgeler: [MX Icons](https://github.com/ig-imanish/mx-icons), MIT Lisansı ([licenses/mx-icons.txt](licenses/mx-icons.txt)).

WPML, Yoast SEO, All in One SEO, Rank Math, Elementor, ACF, WooCommerce, Contact Form 7, WPForms, Ninja Forms ve çeviri servislerinin adları, sahiplerinin ticari markalarıdır. Lingobridge bunlarla bağlantılı değildir, onlar tarafından onaylanmamıştır ve onlara ait hiçbir kod içermez.
