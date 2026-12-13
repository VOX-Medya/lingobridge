<?php
/**
 * WPML Media Translation, WooCommerce Multilingual and the form addons: run.sh php e2e modules.php
 * Run after cycle.sh (seed.php, seed-modules.php and a job into en and ar with the mock service).
 */
use Lingobridge\Jobs\JobService;
use Lingobridge\Jobs\Runner;
use Lingobridge\Translation\Memory;
use Lingobridge\Writer\StringWriter;

global $wpdb;
$fail = 0;
$ok   = static function ( $cond, $label, $got = '' ) use ( &$fail ) {
	$fail += $cond ? 0 : 1;
	echo ( $cond ? 'PASS ' : 'FAIL ' ), $label, $cond ? '' : ' (got ' . var_export( $got, true ) . ')', "\n";
};
wp_set_current_user( 1 );
$seed = (array) ( get_option( 'lb_seed' )['modules'] ?? array() );
$tr   = static fn( $id, $type, $lang ) => (int) apply_filters( 'wpml_object_id', $id, $type, false, $lang );
$pre  = array(
	'en' => '[EN] ',
	'ar' => 'ترجمة ',
);

foreach ( array( 'en', 'ar' ) as $lang ) {
	$p = $pre[ $lang ];
	do_action( 'wpml_switch_language', $lang );

	// --- Media.
	foreach ( $seed['media'] as $src ) {
		$copy = $tr( $src, 'attachment', $lang );
		$ok( $copy && $copy !== $src, "$lang media $src: copy for the language" );
		$ok( get_attached_file( $copy ) === get_attached_file( $src ), "$lang media $src: shares the file" );
		$ok( get_post( $copy )->post_title === $p . get_post( $src )->post_title, "$lang media $src: title", get_post( $copy )->post_title );
		$ok( get_post_meta( $copy, '_wp_attachment_image_alt', true ) === $p . get_post_meta( $src, '_wp_attachment_image_alt', true ), "$lang media $src: alt", get_post_meta( $copy, '_wp_attachment_image_alt', true ) );
		$ok( get_post( $copy )->post_excerpt === $p . get_post( $src )->post_excerpt, "$lang media $src: caption" );
	}
	$page = $tr( $seed['media_page'], 'page', $lang );
	$ok( get_post_thumbnail_id( $page ) === $tr( $seed['media'][0], 'attachment', $lang ), "$lang media page: featured image of the language", get_post_thumbnail_id( $page ) );
	$img = $tr( $seed['media'][1], 'attachment', $lang );
	$ok( false !== strpos( get_post( $page )->post_content, 'wp-image-' . $img ), "$lang media page: block image of the language" );

	// --- WooCommerce.
	$simple = $tr( $seed['wc']['simple'], 'product', $lang );
	$labels = get_post_meta( $simple, 'attr_label_translations', true );
	$attrs  = get_post_meta( $simple, '_product_attributes', true );
	$ok( ( $labels[ $lang ]['malzeme'] ?? '' ) === $p . 'Malzeme', "$lang woo: attribute name", $labels );
	$ok( ( $attrs['malzeme']['value'] ?? '' ) === $p . 'Paslanmaz çelik | ' . $p . 'Alüminyum', "$lang woo: attribute values", $attrs['malzeme']['value'] ?? '' );
	$ok( '150000' === wc_get_product( $simple )->get_regular_price() && 'DPM-1200' === wc_get_product( $simple )->get_sku(), "$lang woo: price and SKU copied" );
	$ok( (int) wc_get_product( $simple )->get_image_id() === $tr( $seed['media'][0], 'attachment', $lang ), "$lang woo: product image of the language" );
	$ok( $p . 'Kurulum için sizi arayacağız.' === wc_get_product( $simple )->get_purchase_note(), "$lang woo: purchase note" );

	$variable = wc_get_product( $tr( $seed['wc']['variable'], 'product', $lang ) );
	$vars     = $variable ? $variable->get_available_variations() : array();
	$ok( 2 === count( $vars ), "$lang woo: two variations", count( $vars ) );
	$slugs = array();
	foreach ( array( 'red', 'blue' ) as $c ) {
		$term    = get_term( $tr( $seed['wc'][ $c ], 'pa_renk', $lang ), 'pa_renk' );
		$slugs[] = $term instanceof WP_Term ? $term->slug : '';
	}
	$got = array_map( static fn( $v ) => $v['attributes']['attribute_pa_renk'] ?? '', $vars );
	sort( $got );
	sort( $slugs );
	$ok( $got === $slugs, "$lang woo: variation attributes match the translated terms", $got );
	foreach ( $seed['wc']['variations'] as $v ) {
		$copy = $tr( $v, 'product_variation', $lang );
		$ok( get_post_meta( $copy, '_variation_description', true ) === $p . get_post_meta( $v, '_variation_description', true ), "$lang woo: variation description $v", get_post_meta( $copy, '_variation_description', true ) );
		$ok( get_post_meta( $copy, '_regular_price', true ) === get_post_meta( $v, '_regular_price', true ), "$lang woo: variation price $v" );
	}
	$ok( ! $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}lingobridge_job_items WHERE object_sub = 'product_variation' AND lang = %s", $lang ) ), "$lang woo: variations are no job items of their own" );

	// --- Contact Form 7.
	$form = $tr( $seed['cf7'], 'wpcf7_contact_form', $lang );
	$tpl  = (string) get_post_meta( $form, '_form', true );
	$ok( false !== strpos( $tpl, $p . 'Adınız' ) && false !== strpos( $tpl, '[text* your-name autocomplete:name]' ) && false !== strpos( $tpl, '[email* your-email autocomplete:email]' ), "$lang cf7: labels translated, form tags kept", $tpl );
	// Brackets would end the form tag, so they are dropped from a translated label ("[EN] " becomes "EN ").
	$ok( false !== strpos( $tpl, '[submit "' . str_replace( array( '[', ']' ), '', $p ) . 'Teklif iste"]' ), "$lang cf7: button label", $tpl );
	$msg = get_post_meta( $form, '_messages', true );
	$ok( ( $msg['mail_sent_ok'] ?? '' ) === $p . 'Teşekkürler, mesajınız gönderildi.', "$lang cf7: messages", $msg['mail_sent_ok'] ?? '' );
	$mail = get_post_meta( $form, '_mail', true );
	$ok( false !== strpos( $mail['subject'], '[your-name]' ) && 0 === strpos( $mail['subject'], $p ), "$lang cf7: mail subject, mail tag kept", $mail['subject'] );
	$ok( false !== strpos( $mail['body'], '[your-email]' ) && false !== strpos( $mail['body'], '[your-message]' ), "$lang cf7: mail body tags kept", $mail['body'] );
	$ok( get_post_meta( $seed['cf7'], '_mail', true )['recipient'] === $mail['recipient'], "$lang cf7: recipient copied" );
	$html = do_shortcode( '[contact-form-7 id="' . $seed['cf7'] . '"]' );
	$ok( false !== strpos( $html, $p . 'Adınız' ), "$lang cf7: the form shows translated labels on the page" );

	// --- WPForms and Ninja Forms.
	$html = do_shortcode( '[wpforms id="' . $seed['wpforms'] . '"]' );
	$ok( false !== strpos( $html, $p . 'Adınız Soyadınız' ) && false !== strpos( $html, $p . 'Teknik servis' ), "$lang wpforms: the form shows translated labels and choices" );
	$ninja = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}icl_string_translations t JOIN {$wpdb->prefix}icl_strings s ON s.id = t.string_id WHERE s.context = %s AND t.language = %s AND t.status = 10", 'ninja-forms-' . $seed['ninja'], $lang ) );
	$ok( $ninja >= 8, "$lang ninja: form texts translated", $ninja );
	$ok( apply_filters( 'wpml_translate_string', 'Contact Me', 'setting-title', array( 'kind' => 'Ninja Forms', 'name' => (string) $seed['ninja'] ) ) === $p . 'Contact Me', "$lang ninja: title served translated" );

	// --- Shop texts.
	$footer = (string) $wpdb->get_var( $wpdb->prepare( "SELECT t.value FROM {$wpdb->prefix}icl_string_translations t JOIN {$wpdb->prefix}icl_strings s ON s.id = t.string_id WHERE s.context = 'admin_texts_woocommerce_email_footer_text' AND t.language = %s AND t.translation_service = 'lingobridge'", $lang ) );
	$ok( '' === $footer, "$lang shop: placeholder-only email footer not sent", $footer );
	$privacy = (string) $wpdb->get_var( $wpdb->prepare( "SELECT t.value FROM {$wpdb->prefix}icl_string_translations t JOIN {$wpdb->prefix}icl_strings s ON s.id = t.string_id WHERE s.context = 'admin_texts_woocommerce_checkout_privacy_policy_text' AND t.language = %s", $lang ) );
	$ok( false !== strpos( $privacy, '[privacy_policy]' ) && 0 === strpos( $privacy, $p ), "$lang shop: privacy text keeps [privacy_policy]", $privacy );
}
do_action( 'wpml_switch_language', 'tr' );

// Deleted forms leave their texts in String Translation; they are not offered.
$groups = wp_list_pluck( StringWriter::groups( 'tr' ), 'group' );
$stale  = array_filter( $groups, static fn( $g ) => preg_match( '/^wpforms-(\d+)$/', $g, $m ) && 'wpforms' !== get_post_type( (int) $m[1] ) );
$ok( ! $stale, 'deleted forms are not offered', array_values( $stale ) );
$ok( ! array_filter( $groups, static fn( $g ) => 'WP Endpoints' === $g ), 'shop address endpoints are not offered' );

// Saving the original product again keeps the translated details (WooCommerce Multilingual syncs on save).
wp_update_post( array( 'ID' => $seed['wc']['simple'], 'post_excerpt' => 'Gıda ve kimya sektörü için.' ) );
do_action( 'wcml_synchronize_product_translations', get_post( $seed['wc']['simple'] ), array( $tr( $seed['wc']['simple'], 'product', 'en' ) ), array( $tr( $seed['wc']['simple'], 'product', 'en' ) => 'en' ) );
$en = $tr( $seed['wc']['simple'], 'product', 'en' );
$ok( '[EN] Paslanmaz çelik | [EN] Alüminyum' === ( get_post_meta( $en, '_product_attributes', true )['malzeme']['value'] ?? '' ), 'resave: attribute values kept' );
$ok( '[EN] Malzeme' === ( get_post_meta( $en, 'attr_label_translations', true )['en']['malzeme'] ?? '' ), 'resave: attribute name kept' );
$v = $seed['wc']['variations'][0];
wp_update_post( array( 'ID' => $seed['wc']['variable'] ) );
$ok( 0 === strpos( (string) get_post_meta( $tr( $v, 'product_variation', 'en' ), '_variation_description', true ), '[EN] ' ), 'resave: variation description kept' );

// Second run in "keep" mode changes nothing; a hand-edited image text survives "update outdated".
$copy = $tr( $seed['media'][0], 'attachment', 'en' );
update_post_meta( $copy, '_wp_attachment_image_alt', 'Hand-written alt' );
Memory::clear();
$job = JobService::start( array( 'langs' => array( 'en' ), 'post_types' => array( 'page' ), 'taxonomies' => array(), 'menus' => false, 'strings' => false, 'media' => true, 'existing' => 'outdated' ), 1 );
( new Runner() )->run_job( (int) $job, microtime( true ) + 120 );
$ok( 'Hand-written alt' === get_post_meta( $copy, '_wp_attachment_image_alt', true ), 'outdated: hand-edited image text kept' );
$done = (int) $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}lingobridge_job_items WHERE job_id = %d AND object_type = 'media' AND status = 'done'", $job ) );
$ok( 0 === $done, 'outdated: no image translated again', $done );
update_post_meta( $copy, '_wp_attachment_image_alt', '[EN] ' . get_post_meta( $seed['media'][0], '_wp_attachment_image_alt', true ) );

// A hand-edited variation description survives "update outdated" after the source product changes.
$var_en = $tr( $seed['wc']['variations'][1], 'product_variation', 'en' );
update_post_meta( $var_en, '_variation_description', 'Hand-written description' );
wp_update_post( array( 'ID' => $seed['wc']['variable'], 'post_title' => 'Konveyör Bandı Pro' ) );
Memory::clear();
$job = JobService::start( array( 'langs' => array( 'en' ), 'post_types' => array( 'product' ), 'taxonomies' => array(), 'menus' => false, 'strings' => false, 'media' => false, 'existing' => 'outdated' ), 1 );
( new Runner() )->run_job( (int) $job, microtime( true ) + 120 );
$ok( 'Hand-written description' === get_post_meta( $var_en, '_variation_description', true ), 'outdated: hand-edited variation description kept' );
$ok( '[EN] Konveyör Bandı' === get_post( $tr( $seed['wc']['variable'], 'product', 'en' ) )->post_title, 'outdated: hand-edited product left as it is' );
wp_update_post( array( 'ID' => $seed['wc']['variable'], 'post_title' => 'Konveyör Bandı' ) );
update_post_meta( $var_en, '_variation_description', '[EN] ' . get_post_meta( $seed['wc']['variations'][1], '_variation_description', true ) );

// A page translated before its images had copies (as on a site translated with an older version):
// "update outdated" points it at the image copies without translating it again.
$page_en = $tr( $seed['media_page'], 'page', 'en' );
$img_src = $seed['media'][1];
$img_en  = $tr( $img_src, 'attachment', 'en' );
global $wpdb;
$wpdb->update( $wpdb->posts, array( 'post_content' => str_replace( array( 'wp-image-' . $img_en, '"id":' . $img_en ), array( 'wp-image-' . $img_src, '"id":' . $img_src ), get_post( $page_en )->post_content ) ), array( 'ID' => $page_en ) );
clean_post_cache( $page_en );
update_post_meta( $page_en, '_thumbnail_id', $seed['media'][0] );
update_post_meta( $page_en, '_lingobridge_target_hash', Lingobridge\Writer\PostWriter::target_hash( $page_en ) );
Memory::clear();
$job = JobService::start( array( 'langs' => array( 'en' ), 'post_types' => array( 'page' ), 'taxonomies' => array(), 'menus' => false, 'strings' => false, 'media' => false, 'existing' => 'outdated' ), 1 );
( new Runner() )->run_job( (int) $job, microtime( true ) + 120 );
$ok( false !== strpos( get_post( $page_en )->post_content, 'wp-image-' . $img_en ) && (int) get_post_thumbnail_id( $page_en ) === $tr( $seed['media'][0], 'attachment', 'en' ), 'outdated: old translation now points at the image copies' );
$ok( ! $wpdb->get_var( $wpdb->prepare( "SELECT COUNT(*) FROM {$wpdb->prefix}lingobridge_job_items WHERE job_id = %d AND status = 'done'", $job ) ), 'outdated: nothing translated again' );
$job = JobService::start( array( 'langs' => array( 'en' ), 'post_types' => array( 'page' ), 'taxonomies' => array(), 'menus' => false, 'strings' => false, 'media' => false, 'existing' => 'outdated' ), 1 );
( new Runner() )->run_job( (int) $job, microtime( true ) + 120 );
$msg = (string) $wpdb->get_var( $wpdb->prepare( "SELECT message FROM {$wpdb->prefix}lingobridge_job_items WHERE job_id = %d AND object_id = %d", $job, $seed['media_page'] ) );
$ok( ( false !== strpos( $msg, 'güncel' ) || false !== strpos( $msg, 'up to date' ) ) && false === strpos( $msg, 'elle' ) && false === strpos( $msg, 'by hand' ), 'outdated: the remapped page counts as up to date, not as edited by hand', $msg );

// Products translated by an older version (hash without the shop fields) are not taken for hand edits.
$simple_en = $tr( $seed['wc']['simple'], 'product', 'en' );
delete_post_meta( $simple_en, '_lingobridge_hash_version' );
update_post_meta( $simple_en, '_lingobridge_source_hash', Lingobridge\Writer\PostWriter::source_hash( $seed['wc']['simple'], false ) );
update_post_meta( $simple_en, '_lingobridge_target_hash', Lingobridge\Writer\PostWriter::target_hash( $simple_en, false ) );
$job = JobService::start( array( 'langs' => array( 'en' ), 'post_types' => array( 'product' ), 'taxonomies' => array(), 'menus' => false, 'strings' => false, 'media' => false, 'existing' => 'outdated' ), 1 );
( new Runner() )->run_job( (int) $job, microtime( true ) + 120 );
$msg = (string) $wpdb->get_var( $wpdb->prepare( "SELECT message FROM {$wpdb->prefix}lingobridge_job_items WHERE job_id = %d AND object_id = %d", $job, $seed['wc']['simple'] ) );
$st  = (string) $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$wpdb->prefix}lingobridge_job_items WHERE job_id = %d AND object_id = %d", $job, $seed['wc']['simple'] ) );
// The older hash cannot vouch for the shop fields, so the product is translated again once; it is not taken for a hand edit.
$ok( 'done' === $st && false === strpos( $msg, 'elle' ) && false === strpos( $msg, 'by hand' ), 'upgrade: product with an older hash is updated, not taken for a hand edit', array( $st, $msg ) );
$job = JobService::start( array( 'langs' => array( 'en' ), 'post_types' => array( 'product' ), 'taxonomies' => array(), 'menus' => false, 'strings' => false, 'media' => false, 'existing' => 'outdated' ), 1 );
( new Runner() )->run_job( (int) $job, microtime( true ) + 120 );
$msg = (string) $wpdb->get_var( $wpdb->prepare( "SELECT message FROM {$wpdb->prefix}lingobridge_job_items WHERE job_id = %d AND object_id = %d", $job, $seed['wc']['simple'] ) );
$ok( false !== strpos( $msg, 'güncel' ) || false !== strpos( $msg, 'up to date' ), 'upgrade: after that update it counts as up to date', $msg );

echo $fail ? "$fail module checks FAILED\n" : "All module checks passed\n";
exit( $fail ? 1 : 0 );
