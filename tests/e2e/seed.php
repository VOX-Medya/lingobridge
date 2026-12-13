<?php
/**
 * Demo content for the end-to-end site: Gutenberg, classic, Elementor (classic and atomic widgets), ACF repeater and
 * flexible content, Yoast / AIOSEO / Rank Math fields, category tree and a nested menu. Turkish originals.
 * Run with: run.sh wp e2e eval-file /tmp/seed.php --user=admin
 */
global $wpdb, $sitepress;
$_GET['force_delete_kit'] = '1'; // Elementor refuses to delete copies of its kit otherwise; the active kit is never deleted here.
do_action( 'wpml_switch_language', 'tr' );
foreach ( get_posts( array( 'post_type' => array( 'post', 'page', 'elementor_library', 'nav_menu_item', 'attachment' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ) ) as $id ) {
	if ( (int) get_option( 'elementor_active_kit' ) !== (int) $id ) { wp_delete_post( $id, true ); }
}
$home = untrailingslashit( home_url() );
$mk   = static function ( array $a ) {
	$id = wp_insert_post( wp_slash( array_merge( array( 'post_status' => 'publish', 'post_type' => 'page', 'post_author' => 1 ), $a ) ), true );
	if ( is_wp_error( $id ) ) { echo $id->get_error_message(), "\n"; return 0; }
	return $id;
};
// 1x1 image.
$up  = wp_upload_bits( 'kirmizi-araba.png', null, base64_decode( 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==' ) );
$img = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => 'Kırmızı araba', 'post_status' => 'inherit' ), $up['file'] );
update_post_meta( $img, '_wp_attachment_image_alt', 'Kırmızı araba fotoğrafı' );

// Categories, three levels.
$term = static function ( $name, $tax, $args = array() ) { $t = wp_insert_term( $name, $tax, $args ); return is_wp_error( $t ) ? (int) $t->get_error_data() : $t['term_id']; };
$c1 = $term( 'Hizmetler', 'category', array( 'description' => '<p>Tüm <strong>hizmetlerimiz</strong> & daha fazlası</p>' ) );
$c2 = $term( 'Web Tasarım', 'category', array( 'parent' => $c1 ) );
$c3 = $term( 'E-Ticaret Çözümleri', 'category', array( 'parent' => $c2 ) );
$t1 = $term( 'İpuçları', 'post_tag' );
update_option( 'wpseo_taxonomy_meta', array( 'category' => array( $c1 => array( 'wpseo_title' => 'Hizmetler %%sep%% %%sitename%%', 'wpseo_desc' => 'Tüm hizmetlerimiz burada.' ) ) ) );

$contact = $mk( array( 'post_title' => 'İletişim', 'post_content' => '<!-- wp:paragraph --><p>Bize ulaşın: info@ornek.com ya da +90 332 000 00 00. <a href="' . $home . '/hakkimizda-ekibimiz/">Biz</a></p><!-- /wp:paragraph -->' ) );
update_post_meta( $contact, 'cevrilecek_alan', 'Bakınız: <a href="' . $home . '/sik-sorulan-sorular/#fiyat">sorular</a>, <a href="' . $home . '/category/hizmetler/web-tasarim/">web</a>, <a href="' . $home . '/bos-sayfa/?a=1">boş</a>' ); // Links to pages translated later.
$about   = $mk( array(
	'post_title'   => 'Hakkımızda & Ekibimiz',
	'post_excerpt' => 'Kısa özet: biz kimiz?',
	'post_content' => '<!-- wp:heading {"level":2} -->
<h2 class="wp-block-heading">Biz kimiz?</h2>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","style":{"color":{"text":"#123456"}}} -->
<p class="has-text-align-center has-text-color" style="color:#123456">Konya\'da <a href="' . $home . '/iletisim/" title="İletişim sayfası">web ajansıyız</a>; <strong>hızlı</strong> &amp; <em>güvenilir</em>. 5 &lt; 10 “tırnak” 😀</p>
<!-- /wp:paragraph -->

<!-- wp:image {"id":' . $img . ',"sizeSlug":"full"} -->
<figure class="wp-block-image size-full"><img src="' . $up['url'] . '" alt="Kırmızı araba" class="wp-image-' . $img . '"/><figcaption class="wp-element-caption">Aracımız</figcaption></figure>
<!-- /wp:image -->

<!-- wp:list -->
<ul class="wp-block-list"><!-- wp:list-item --><li>Birinci madde</li><!-- /wp:list-item --><!-- wp:list-item --><li>İkinci madde</li><!-- /wp:list-item --></ul>
<!-- /wp:list -->

<!-- wp:search {"label":"Sitede ara","placeholder":"Ne aramıştınız?","buttonText":"Bul"} /-->

<!-- wp:buttons --><div class="wp-block-buttons"><!-- wp:button --><div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="' . $home . '/iletisim/">Teklif alın</a></div><!-- /wp:button --></div><!-- /wp:buttons -->

<!-- wp:html --><div x-data="{a: 1 > 0}" onclick="if (1 > 0) { run(); }">Özel HTML metni</div><!-- /wp:html -->

<!-- wp:verse --><pre class="wp-block-verse">Şiir gibi bir dize</pre><!-- /wp:verse -->

<!-- wp:shortcode -->[contact-form-7 id="12" title="İletişim formu"]<!-- /wp:shortcode -->',
) );
update_post_meta( $about, 'footnotes', wp_slash( '[{"content":"Bu bir \"dipnot\" <strong>metnidir</strong>.","id":"a1b2c3d4-0000-4000-8000-000000000001"}]' ) );
set_post_thumbnail( $about, $img );
foreach ( array(
	'_yoast_wpseo_title' => '%%title%% %%sep%% Konya Web Ajansı', '_yoast_wpseo_metadesc' => 'Konya merkezli web tasarım ve SEO ajansı.',
	'_yoast_wpseo_focuskw' => 'konya web ajansı', '_yoast_wpseo_opengraph-title' => 'Hakkımızda paylaşım', '_yoast_wpseo_canonical' => get_permalink( $about ),
	'cevrilecek_alan' => 'Bu alan çevrilmeli', 'kopyalanacak_alan' => 'ABC-123 kopya', 'yok_sayilan_alan' => 'Bu alan hedefe gitmemeli',
	'rank_math_title' => '%title% %sep% Konya', 'rank_math_description' => 'Rank Math açıklaması',
) as $k => $v ) { update_post_meta( $about, $k, wp_slash( $v ) ); }

$team = $mk( array( 'post_title' => 'Ekip', 'post_parent' => $about, 'post_content' => "Klasik editör paragrafı.\n\n[caption id=\"attachment_{$img}\" align=\"alignnone\" width=\"300\"]<img src=\"{$up['url']}\" alt=\"Ekip fotoğrafı\" /> Ekibimiz bir arada[/caption]\n\nİkinci paragraf <em>vurgulu</em>.\nAynı paragrafta yeni satır. [gallery ids=\"1,2\"]" ) );

$posts = array();
foreach ( array( 'İlk yazımız: Ğüzel şeyler', 'İkinci yazı "tırnaklı" & işaretli', '100% Yerli %50 indirim' ) as $i => $title ) {
	$posts[ $i ] = $mk( array( 'post_type' => 'post', 'post_title' => $title, 'post_content' => "<!-- wp:paragraph --><p>Yazı gövdesi $i. C:\\\\dizin\\\\dosya ve \\d+ ifadesi.</p><!-- /wp:paragraph -->" ) );
	wp_set_object_terms( $posts[ $i ], array( $c2, $c3 ), 'category' );
	wp_set_object_terms( $posts[ $i ], array( $t1 ), 'post_tag' );
	update_post_meta( $posts[ $i ], '_yoast_wpseo_primary_category', $c3 );
}

// Elementor: classic widgets, inner section, atomic widgets, template reference.
$w   = static fn( $id, $type, $s ) => array( 'id' => $id, 'elType' => 'widget', 'widgetType' => $type, 'settings' => $s, 'elements' => array() );
$tpl = $mk( array( 'post_type' => 'elementor_library', 'post_title' => 'Ortak şablon' ) );
wp_set_object_terms( $tpl, 'container', 'elementor_library_type' );
$el  = static function ( $id, $data, $type = 'wp-page' ) {
	update_post_meta( $id, '_elementor_edit_mode', 'builder' );
	update_post_meta( $id, '_elementor_template_type', $type );
	update_post_meta( $id, '_elementor_version', ELEMENTOR_VERSION );
	update_post_meta( $id, '_elementor_data', wp_slash( wp_json_encode( $data ) ) );
	update_post_meta( $id, '_elementor_page_settings', array( 'hide_title' => 'yes', 'custom_css' => '' ) );
};
$el( $tpl, array( array( 'id' => 't0', 'elType' => 'container', 'settings' => array(), 'elements' => array( $w( 't1', 'heading', array( 'title' => 'Şablon başlığı' ) ) ) ) ), 'container' );
$services = $mk( array( 'post_title' => 'Hizmetlerimiz' ) );
$el( $services, array(
	array( 'id' => 'aa1', 'elType' => 'container', 'settings' => array( 'background_background' => 'classic', 'background_color' => '#ffeecc' ), 'elements' => array(
		$w( 'b01', 'heading', array( 'title' => 'Neler <span style="color:red">yapıyoruz</span>?', 'header_size' => 'h2' ) ),
		$w( 'b02', 'text-editor', array( 'editor' => '<p>Web tasarım ve <strong>SEO</strong> hizmeti. "Çift" ve \\ters\\ bölü. <a href="' . $home . '/iletisim/">Yazın</a> <a href="' . $home . '/sik-sorulan-sorular/">Sorular</a></p>' ) ),
		$w( 'b03', 'button', array( 'text' => 'Teklif al', 'link' => array( 'url' => $home . '/iletisim/', 'is_external' => '', 'nofollow' => '' ) ) ),
		$w( 'b04', 'icon-list', array( 'icon_list' => array( array( '_id' => 'x1', 'text' => 'Hızlı teslim' ), array( '_id' => 'x2', 'text' => 'Uygun fiyat' ) ) ) ),
		$w( 'b05', 'accordion', array( 'tabs' => array( array( '_id' => 'y1', 'tab_title' => 'Ne kadar sürer?', 'tab_content' => '<p>İki hafta.</p>' ) ) ) ),
		$w( 'b06', 'html', array( 'html' => "<div class=\"kutu\">Merhaba dünya</div>\n<script>\nvar a = 1;\n\nif ( a > 0 ) { console.log( 'çevirme beni' ); }\n</script>" ) ),
		$w( 'b07', 'template', array( 'template_id' => (string) $tpl ) ),
		$w( 'b08', 'image', array( 'image' => array( 'id' => $img, 'url' => $up['url'] ), 'caption_source' => 'custom', 'caption' => 'Görsel altyazısı' ) ),
		$w( 'b09', 'ozel-eklenti-widget', array( 'title' => 'Tanınmayan bileşen başlığı', 'ozel_metin' => 'Listede olmayan alan metni' ) ),
	) ),
	array( 'id' => 'aa2', 'elType' => 'e-flexbox', 'settings' => array(), 'elements' => array(
		$w( 'c01', 'e-heading', array( 'title' => array( '$$type' => 'escaped-html', 'value' => 'Atomik başlık <strong>kalın</strong>' ) ) ),
		$w( 'c02', 'e-paragraph', array( 'paragraph' => array( '$$type' => 'escaped-html', 'value' => 'Atomik paragraf metni' ) ) ),
		$w( 'c03', 'e-button', array( 'text' => array( '$$type' => 'escaped-html', 'value' => 'Atomik düğme' ), 'link' => array( '$$type' => 'link', 'value' => array( 'destination' => array( '$$type' => 'url', 'value' => $home . '/iletisim/' ), 'isTargetBlank' => array( '$$type' => 'boolean', 'value' => false ) ) ) ) ),
	) ),
) );
update_post_meta( $services, '_wp_page_template', 'elementor_header_footer' );

// ACF (Secure Custom Fields): repeater, flexible content, group, link, relation.
$f = static fn( $k, $n, $t, $x = array() ) => array_merge( array( 'key' => 'field_' . $k, 'label' => ucfirst( $n ), 'name' => $n, 'type' => $t ), $x );
$group = array( 'key' => 'group_lb', 'title' => 'Sayfa alanları', 'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => 'page' ) ) ), 'fields' => array(
	$f( 'slogan', 'slogan', 'text' ),
	$f( 'govde', 'govde', 'wysiwyg' ),
	$f( 'sayi', 'sayi', 'number' ),
	$f( 'baglanti', 'baglanti', 'link' ),
	$f( 'iliski', 'iliski', 'post_object', array( 'post_type' => array( 'page' ), 'return_format' => 'id' ) ),
	$f( 'kutu', 'kutu', 'group', array( 'sub_fields' => array( $f( 'kutu_baslik', 'baslik', 'text' ) ) ) ),
	$f( 'sss', 'sss', 'repeater', array( 'sub_fields' => array( $f( 'soru', 'soru', 'text' ), $f( 'cevap', 'cevap', 'textarea' ), $f( 'alt', 'alt_liste', 'repeater', array( 'sub_fields' => array( $f( 'alt_madde', 'madde', 'text' ) ) ) ) ) ) ),
	$f( 'bolum', 'bolum', 'flexible_content', array( 'layouts' => array(
		'l1' => array( 'key' => 'layout_l1', 'name' => 'metin', 'label' => 'Metin', 'sub_fields' => array( $f( 'l1_m', 'icerik', 'wysiwyg' ) ) ),
		'l2' => array( 'key' => 'layout_l2', 'name' => 'cagri', 'label' => 'Çağrı', 'sub_fields' => array( $f( 'l2_b', 'baslik', 'text' ), $f( 'l2_l', 'link', 'link' ) ) ),
	) ) ),
) );
acf_import_field_group( $group );
$acf = $mk( array( 'post_title' => 'Sık Sorulan Sorular', 'post_content' => '' ) );
update_field( 'field_slogan', 'Hayalleriniz "gerçek" olsun', $acf );
update_field( 'field_govde', '<p>Zengin <em>metin</em> alanı</p>', $acf );
update_field( 'field_sayi', 42, $acf );
update_field( 'field_baglanti', array( 'title' => 'Bize yazın', 'url' => $home . '/iletisim/', 'target' => '' ), $acf );
update_field( 'field_iliski', $contact, $acf );
update_field( 'field_kutu', array( 'baslik' => 'Grup başlığı' ), $acf );
update_field( 'field_sss', array( array( 'soru' => 'Fiyat nedir?', 'cevap' => "Değişir.\nArayın.", 'alt_liste' => array( array( 'madde' => 'İç içe madde' ) ) ), array( 'soru' => 'Süre?', 'cevap' => '', 'alt_liste' => array() ) ), $acf );
update_field( 'field_bolum', array( array( 'acf_fc_layout' => 'metin', 'icerik' => '<p>Esnek içerik metni</p>' ), array( 'acf_fc_layout' => 'cagri', 'baslik' => 'Hemen başlayın', 'link' => array( 'title' => 'Başla', 'url' => $home . '/iletisim/', 'target' => '' ) ) ), $acf );

// Edge cases.
$empty = $mk( array( 'post_title' => 'Boş sayfa', 'post_content' => '' ) );
$long  = '';
for ( $i = 1; $i <= 400; $i++ ) { $long .= "<!-- wp:paragraph -->\n<p>Uzun içerik paragraf $i: Şehrimizde <strong>çok güzel</strong> günler geçirdik, herkese teşekkür ederiz.</p>\n<!-- /wp:paragraph -->\n\n"; }
$longid  = $mk( array( 'post_title' => 'Çok uzun sayfa', 'post_content' => $long ) );
$oneline = $mk( array( 'post_title' => 'Tek paragraf dev metin', 'post_content' => '<p>' . trim( str_repeat( 'Şu çılgın Türkler, güneşli bir günde İzmir\'e gitti ve çok eğlendi. ', 900 ) ) . '</p>' ) );
$draft   = $mk( array( 'post_title' => 'Taslak sayfa', 'post_status' => 'draft', 'post_content' => 'Taslak içerik' ) );

// Menu: page, category, custom external, internal, anchor, tel, nested.
$old = wp_get_nav_menu_object( 'Ana Menü' ); if ( $old ) { wp_delete_nav_menu( $old->term_id ); }
$menu = wp_create_nav_menu( 'Ana Menü' );
$mi   = static fn( $a ) => wp_update_nav_menu_item( $menu, 0, array_merge( array( 'menu-item-status' => 'publish' ), $a ) );
$m1 = $mi( array( 'menu-item-object-id' => $about, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type' ) );
$mi( array( 'menu-item-object-id' => $team, 'menu-item-object' => 'page', 'menu-item-type' => 'post_type', 'menu-item-parent-id' => $m1, 'menu-item-title' => 'Ekibimiz' ) );
$mi( array( 'menu-item-object-id' => $c1, 'menu-item-object' => 'category', 'menu-item-type' => 'taxonomy' ) );
foreach ( array( 'Dış bağlantı' => 'https://wordpress.org/', 'İç bağlantı' => $home . '/iletisim/', 'Çapa' => '#bolum', 'Telefon' => 'tel:+903320000000', 'E-posta' => 'mailto:info@ornek.com', 'Göreli' => '/iletisim/' ) as $t => $u ) { $mi( array( 'menu-item-title' => $t, 'menu-item-url' => $u, 'menu-item-type' => 'custom' ) ); }
$locs = get_registered_nav_menus();
if ( $locs ) { set_theme_mod( 'nav_menu_locations', array_fill_keys( array_keys( $locs ), $menu ) ); }

// AIOSEO row, when its table exists.
if ( $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->prefix}aioseo_posts'" ) ) {
	$wpdb->query( "DELETE FROM {$wpdb->prefix}aioseo_posts" );
	$wpdb->insert( $wpdb->prefix . 'aioseo_posts', array( 'post_id' => $services, 'title' => '#post_title #separator_sa Konya hizmetleri', 'description' => 'AIOSEO açıklaması', 'keyphrases' => wp_json_encode( array( 'focus' => array( 'keyphrase' => 'web tasarım', 'score' => 80, 'analysis' => (object) array() ), 'additional' => array( array( 'keyphrase' => 'seo hizmeti', 'score' => 10 ) ) ), JSON_UNESCAPED_UNICODE ), 'og_title' => 'Paylaşım başlığı', 'created' => current_time( 'mysql', true ), 'updated' => current_time( 'mysql', true ) ) );
}
// WPML custom field preferences, the way its settings screen stores them.
$tm = $sitepress->get_setting( 'translation-management' );
$tm['custom_fields_translation'] = array_merge( (array) ( $tm['custom_fields_translation'] ?? array() ), array( 'cevrilecek_alan' => 2, 'kopyalanacak_alan' => 1, 'yok_sayilan_alan' => 0 ) );
$sitepress->set_setting( 'translation-management', $tm, true );

$ids = compact( 'contact', 'about', 'team', 'posts', 'tpl', 'services', 'acf', 'empty', 'longid', 'oneline', 'draft', 'menu', 'img', 'c1', 'c2', 'c3', 't1' );
update_option( 'lb_seed', $ids );
echo wp_json_encode( $ids ), "\n";
