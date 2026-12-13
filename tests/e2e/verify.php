<?php
/**
 * Check every translated object of the demo site (seed.php) against what it must look like.
 * Usage: run.sh php e2e verify.php <lang> [published]    Exit code 1 when a check fails.
 */
global $wpdb;
$lang      = $args[0] ?? 'en';
$published = 'published' === ( $args[1] ?? '' );
$ids       = get_option( 'lb_seed' );
$T         = 'ar' === $lang ? 'ترجمة ' : '[' . strtoupper( $lang ) . '] ';
$bad       = 0;
$n         = 0;
$ok        = static function ( $cond, $name, $got = '' ) use ( &$bad, &$n ) {
	++$n;
	if ( ! $cond ) { ++$bad; echo "FAIL  $name", '' === $got ? '' : '  got: ' . ( is_scalar( $got ) ? $got : wp_json_encode( $got, JSON_UNESCAPED_UNICODE ) ), "\n"; }
};
$is  = static fn( $want, $got, $name ) => $ok( $want === $got, $name, $got );
$has = static fn( $needle, $hay, $name ) => $ok( false !== strpos( (string) $hay, $needle ), $name, mb_substr( (string) $hay, 0, 400 ) );
$tr  = static fn( $id, $type ) => (int) apply_filters( 'wpml_object_id', $id, $type, false, $lang );
do_action( 'wpml_switch_language', 'all' );

// Every post: linked, right language, status, slug, title.
foreach ( array_merge( array_fill_keys( array( 'contact', 'about', 'team', 'services', 'acf', 'empty', 'longid', 'oneline' ), 'page' ), array( 'tpl' => 'elementor_library', 0 => 'post', 1 => 'post', 2 => 'post' ) ) as $k => $type ) {
	$src = is_int( $k ) ? $ids['posts'][ $k ] : $ids[ $k ];
	$t   = $tr( $src, $type );
	$ok( $t > 0 && $t !== $src, "$k: translation linked by WPML" );
	if ( ! $t ) { continue; }
	$d = apply_filters( 'wpml_element_language_details', null, array( 'element_id' => $t, 'element_type' => $type ) );
	$is( $lang, $d->language_code ?? '', "$k: language" );
	$is( apply_filters( 'wpml_default_language', null ), $d->source_language_code ?? '', "$k: source language" );
	$is( $T . get_post( $src )->post_title, get_post( $t )->post_title, "$k: title" );
	$is( $published ? 'publish' : 'draft', get_post_status( $t ), "$k: status" );
	$slug = urldecode( get_post( $t )->post_name );
	$ok( '' !== $slug && false === strpos( $slug, '%' ) && ( 'ar' !== $lang || preg_match( '/\p{Arabic}/u', $slug ) ), "$k: slug", $slug );
	$is( count( parse_blocks( get_post( $src )->post_content ) ), count( parse_blocks( get_post( $t )->post_content ) ), "$k: same number of blocks" );
	// Same markup: compare tags without attributes that hold readable text.
	// Image ids point at the image of the language (checked below), so they are left out here.
	$tags = static function ( $html ) { preg_match_all( '/<!--.*?-->|<[^>]+>/s', $html, $m ); return preg_replace( array( '/(alt|title|label|placeholder|buttonText|href)"?[=:]"[^"]*"/', '/wp-image-\d+/', '/(<!-- wp:image \{"id":)\d+/' ), array( '', 'wp-image-N', '$1N' ), $m[0] ); };
	if ( preg_match( '/wp-image-(\d+)/', get_post( $src )->post_content, $img ) ) {
		$want = (int) apply_filters( 'wpml_object_id', (int) $img[1], 'attachment', true, $lang );
		$ok( false !== strpos( get_post( $t )->post_content, 'wp-image-' . $want ) && false !== strpos( get_post( $t )->post_content, '<!-- wp:image {"id":' . $want ), "$k: image points at the image of the language", $want );
	}
	$is( $tags( get_post( $src )->post_content ), $tags( get_post( $t )->post_content ), "$k: same markup" );
}

// Gutenberg page.
$a = get_post( $tr( $ids['about'], 'page' ) );
$m = static fn( $k ) => get_post_meta( $a->ID, $k, true );
$has( "<h2 class=\"wp-block-heading\">{$T}Biz kimiz?</h2>", $a->post_content, 'heading' );
$has( '5 &lt; ', $a->post_content, 'entity kept' );
$has( '“tırnak” 😀', $a->post_content, 'emoji kept' );
$has( "alt=\"{$T}Kırmızı araba\"", $a->post_content, 'image alt' );
$has( "title=\"{$T}İletişim sayfası\"", $a->post_content, 'link title' );
$has( "\"label\":\"{$T}Sitede ara\"", $a->post_content, 'search block label' );
$has( 'x-data="{a: 1 > 0}" onclick="if (1 > 0) { run(); }"', $a->post_content, 'attributes with >' );
$has( "<pre class=\"wp-block-verse\">{$T}", $a->post_content, 'verse' );
$has( '[contact-form-7 id="12" title="İletişim formu"]', $a->post_content, 'shortcode kept' );
$is( $T . 'Kısa özet: biz kimiz?', $a->post_excerpt, 'excerpt' );
$notes = json_decode( (string) $m( 'footnotes' ), true );
$is( "{$T}Bu bir \"dipnot\" <strong>{$T}metnidir</strong>.", $notes[0]['content'] ?? null, 'footnotes' );
$is( "{$T}Bu alan çevrilmeli", $m( 'cevrilecek_alan' ), 'custom field: translate' );
$is( 'ABC-123 kopya', $m( 'kopyalanacak_alan' ), 'custom field: copy' );
$is( '', $m( 'yok_sayilan_alan' ), 'custom field: ignore' );
$is( "%%title%% %%sep%% {$T}Konya Web Ajansı", $m( '_yoast_wpseo_title' ), 'Yoast title' );
$is( "{$T}Konya merkezli web tasarım ve SEO ajansı.", $m( '_yoast_wpseo_metadesc' ), 'Yoast description' );
$is( "{$T}konya web ajansı", $m( '_yoast_wpseo_focuskw' ), 'Yoast key phrase' );
$ok( get_permalink( $ids['about'] ) !== $m( '_yoast_wpseo_canonical' ), 'Yoast canonical does not point to the original', $m( '_yoast_wpseo_canonical' ) );
$is( "%title% %sep% {$T}Konya", $m( 'rank_math_title' ), 'Rank Math title' );
$is( $a->ID, get_post( $tr( $ids['team'], 'page' ) )->post_parent, 'parent page' );

// Classic editor.
$c = get_post( $tr( $ids['team'], 'page' ) )->post_content;
$has( "{$T}Klasik editör paragrafı.\n\n[caption id=\"attachment_", $c, 'classic paragraphs' );
$has( '[gallery ids="1,2"]', $c, 'gallery' );

// Posts: backslashes, categories, primary category.
$p = get_post( $tr( $ids['posts'][0], 'post' ) );
$has( 'C:\\\\dizin\\\\dosya ve \\d+', $p->post_content, 'backslashes' );
$cats = wp_get_object_terms( $p->ID, 'category', array( 'fields' => 'ids' ) );
sort( $cats );
$want = array( $tr( $ids['c2'], 'category' ), $tr( $ids['c3'], 'category' ) );
sort( $want );
$is( $want, array_map( 'intval', $cats ), 'categories' );
$is( (string) $tr( $ids['c3'], 'category' ), (string) get_post_meta( $p->ID, '_yoast_wpseo_primary_category', true ), 'primary category' );

// Category tree.
$row = static fn( $id ) => $wpdb->get_row( $wpdb->prepare( "SELECT t.name, t.slug, x.parent, x.description FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} x USING(term_id) WHERE t.term_id=%d", $id ) );
$c1 = $row( $tr( $ids['c1'], 'category' ) );
$c2 = $row( $tr( $ids['c2'], 'category' ) );
$c3 = $row( $tr( $ids['c3'], 'category' ) );
$is( "{$T}Hizmetler", $c1->name, 'category name' );
$has( "<strong>{$T}hizmetlerimiz</strong>", $c1->description, 'category description' );
$is( (string) $tr( $ids['c1'], 'category' ), $c2->parent, 'category level 2' );
$is( (string) $tr( $ids['c2'], 'category' ), $c3->parent, 'category level 3' );
$is( "{$T}Hizmetler %%sep%% %%sitename%%", get_option( 'wpseo_taxonomy_meta' )['category'][ $tr( $ids['c1'], 'category' ) ]['wpseo_title'] ?? null, 'Yoast category title' );

// Elementor: same structure, only texts differ.
$s    = $tr( $ids['services'], 'page' );
$raw  = (string) get_post_meta( $s, '_elementor_data', true );
$data = json_decode( $raw, true );
$orig = json_decode( get_post_meta( $ids['services'], '_elementor_data', true ), true );
$ok( is_array( $data ), 'Elementor JSON is valid' );
$shape = static function ( $v ) use ( &$shape ) { return is_array( $v ) ? array_map( $shape, $v ) : gettype( $v ); };
$is( $shape( $orig ), $shape( $data ), 'Elementor structure' );
$w = array();
foreach ( $data as $box ) { foreach ( $box['elements'] as $e ) { $w[ $e['id'] ] = $e['settings']; } }
$is( "{$T}Neler <span style=\"color:red\">{$T}yapıyoruz</span>?", $w['b01']['title'], 'Elementor heading' );
$has( '\\ters\\ bölü', $w['b02']['editor'], 'Elementor backslashes' );
$is( "{$T}Teklif al", $w['b03']['text'], 'Elementor button' );
$is( "{$T}Uygun fiyat", $w['b04']['icon_list'][1]['text'], 'Elementor list' );
$is( "<p>{$T}İki hafta.</p>", $w['b05']['tabs'][0]['tab_content'], 'Elementor accordion' );
$has( "console.log( 'çevirme beni' )", $w['b06']['html'], 'Elementor HTML widget script' );
$is( (string) $tr( $ids['tpl'], 'elementor_library' ), (string) $w['b07']['template_id'], 'Elementor template reference' );
$is( "{$T}Atomik başlık <strong>{$T}kalın</strong>", $w['c01']['title']['value'], 'Elementor 4 heading' );
$is( "{$T}Atomik paragraf metni", $w['c02']['paragraph']['value'], 'Elementor 4 paragraph' );
$is( "{$T}Atomik düğme", $w['c03']['text']['value'], 'Elementor 4 button' );
$is( 'elementor_header_footer', get_post_meta( $s, '_wp_page_template', true ), 'Elementor page template' );
if ( class_exists( '\Elementor\Plugin' ) && $published ) {
	$has( 'yapıyoruz', \Elementor\Plugin::$instance->frontend->get_builder_content_for_display( $s ), 'Elementor renders the page' );
}

// AIOSEO.
$ai = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}aioseo_posts WHERE post_id=%d", $s ) );
$is( "#post_title #separator_sa {$T}Konya hizmetleri", $ai->title ?? null, 'AIOSEO title' );
$is( "{$T}AIOSEO açıklaması", $ai->description ?? null, 'AIOSEO description' );
$is( "{$T}web tasarım", json_decode( $ai->keyphrases ?? '', true )['focus']['keyphrase'] ?? null, 'AIOSEO key phrase' );

// ACF.
$f = $tr( $ids['acf'], 'page' );
$is( "{$T}Hayalleriniz \"gerçek\" olsun", get_field( 'slogan', $f, false ), 'ACF text' );
$is( '42', (string) get_field( 'sayi', $f ), 'ACF number' );
$is( "{$T}Bize yazın", get_field( 'baglanti', $f )['title'], 'ACF link text' );
$is( "{$T}Grup başlığı", get_field( 'kutu', $f )['baslik'], 'ACF group' );
$sss = get_field( 'sss', $f );
$is( 2, count( $sss ), 'ACF repeater rows' );
$is( "{$T}Değişir.\nArayın.", str_replace( "\r", '', wp_strip_all_tags( $sss[0]['cevap'] ) ), 'ACF textarea' );
$is( "{$T}İç içe madde", $sss[0]['alt_liste'][0]['madde'], 'ACF nested repeater' );
$bol = get_field( 'bolum', $f );
$is( array( 'metin', 'cagri' ), array_column( $bol, 'acf_fc_layout' ), 'ACF flexible content layouts' );
$is( "{$T}Başla", $bol[1]['link']['title'], 'ACF flexible content link' );

// Long content: nothing lost, nothing left in the source language.
$is( 400, substr_count( get_post( $tr( $ids['longid'], 'page' ) )->post_content, $T . 'Uzun içerik paragraf ' ), 'long page: all paragraphs translated' );
$is( 900, substr_count( get_post( $tr( $ids['oneline'], 'page' ) )->post_content, 'çok eğlendi.' ), 'one huge paragraph: nothing lost' );
$is( 0, $tr( $ids['draft'], 'page' ), 'drafts of the source are not translated' );
$is( 0, (int) apply_filters( 'wpml_object_id', (int) get_option( 'elementor_active_kit' ), 'elementor_library', false, $lang ), 'Elementor kit is not translated' );

// Menu.
$menu  = $tr( $ids['menu'], 'nav_menu' );
do_action( 'wpml_switch_language', apply_filters( 'wpml_default_language', null ) );
$src_i = wp_get_nav_menu_items( $ids['menu'], array( 'post_status' => 'any' ) );
do_action( 'wpml_switch_language', $lang );
$items = wp_get_nav_menu_items( $menu, array( 'post_status' => 'any' ) );
$page  = \Lingobridge\Content\Context::permalink( $tr( $ids['contact'], 'page' ) );
$is( count( $src_i ), count( $items ), 'menu item count' );
$by = array_column( $items, null, 'title' );
$is( $a->ID, (int) $items[0]->object_id, 'menu page' );
$is( (int) $items[0]->ID, (int) $items[1]->menu_item_parent, 'menu nesting' );
$is( $tr( $ids['c1'], 'category' ), (int) $items[2]->object_id, 'menu category' );
$is( 'tel:+903320000000', $by[ $T . 'Telefon' ]->url ?? null, 'menu tel link' );
$is( 'mailto:info@ornek.com', $by[ $T . 'E-posta' ]->url ?? null, 'menu mail link' );
$is( '#bolum', $by[ $T . 'Çapa' ]->url ?? null, 'menu anchor' );
$is( 'https://wordpress.org/', $by[ $T . 'Dış bağlantı' ]->url ?? null, 'menu external link' );
$has( "/$lang/", $page, 'address of the translated page' );
$is( $page, $by[ $T . 'İç bağlantı' ]->url ?? null, 'menu internal link' );
$is( $page, $by[ $T . 'Göreli' ]->url ?? null, 'menu relative link' );
$is( $page, $w['b03']['link']['url'], 'Elementor button link' );
$is( $page, $w['c03']['link']['value']['destination']['value'] ?? null, 'Elementor 4 button link' );
$faq = \Lingobridge\Content\Context::permalink( $tr( $ids['acf'], 'page' ) );
$has( 'href="' . $page . '"', $w['b02']['editor'], 'link inside Elementor text' );
$has( 'href="' . $faq . '"', $w['b02']['editor'], 'link to a page translated later' );
$note = get_post_meta( $tr( $ids['contact'], 'page' ), 'cevrilecek_alan', true );
$has( 'href="' . $faq . '#fiyat"', $note, 'link in a custom field, with anchor' );
$has( 'href="' . get_term_link( $tr( $ids['c2'], 'category' ), 'category' ) . '"', $note, 'link to a category' );
$is( $page, get_field( 'baglanti', $f )['url'], 'ACF link address' );

if ( $published ) {
	$target = get_permalink( $tr( $ids['contact'], 'page' ) );
	$has( 'href="' . $target . '"', $a->post_content, 'link in content points to the translation' );
	$has( 'href="' . get_permalink( $a->ID ) . '"', get_post( $tr( $ids['contact'], 'page' ) )->post_content, 'link in content to a page translated later' );
	foreach ( array( $a->ID, $s, $f ) as $id ) {
		$html = wp_remote_retrieve_body( wp_remote_get( str_replace( 'localhost:8095', 'localhost', get_permalink( $id ) ), array( 'headers' => array( 'Host' => 'localhost:8095' ), 'redirection' => 0 ) ) );
		$seo = (array) apply_filters( 'wpml_setting', array(), 'seo' );
		if ( ! empty( $seo['head_langs'] ) ) {
			$has( 'hreflang="', $html, "page $id: hreflang" );
		} else {
			// WPML SEO moves hreflang from the page into the Yoast sitemap when the sitemap is on.
			$map = wp_remote_retrieve_body( wp_remote_get( 'http://localhost/page-sitemap.xml', array( 'headers' => array( 'Host' => 'localhost:8095' ) ) ) );
			$has( 'hreflang="', $map, "page $id: hreflang in the sitemap" );
		}
		$has( 'lang="' . substr( $lang, 0, 2 ), $html, "page $id: html lang" );
		'ar' === $lang && $has( 'dir="rtl"', $html, "page $id: right to left" );
		$ok( false === stripos( $html, 'Fatal error' ) && false === stripos( $html, 'Warning:' ), "page $id: no PHP errors" );
	}
}
echo $bad ? "$bad of $n checks FAILED ($lang)\n" : "All $n checks passed ($lang)\n";
exit( $bad ? 1 : 0 );
