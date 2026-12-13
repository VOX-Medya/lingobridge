<?php
/**
 * Checks for the fixes of 2.0.0-alpha.6 (review findings and the English slug option).
 * Run after cycle.sh and modules.php: run.sh php e2e alpha6.php
 */
use Lingobridge\Content\Context;
use Lingobridge\Jobs\JobService;
use Lingobridge\Jobs\Runner;
use Lingobridge\Translation\Memory;
use Lingobridge\Writer\PostWriter;

global $wpdb;
$ids  = get_option( 'lb_seed' );
$mod  = (array) ( $ids['modules'] ?? array() );
$fail = 0;
$ok   = static function ( $cond, $label, $got = '' ) use ( &$fail ) {
	$fail += $cond ? 0 : 1;
	echo ( $cond ? 'PASS ' : 'FAIL ' ), $label, $cond ? '' : ' (got ' . var_export( $got, true ) . ')', "\n";
};
$tr    = static fn( $id, $type, $lang ) => (int) apply_filters( 'wpml_object_id', $id, $type, false, $lang );
$trial = static function ( $id, $lang, $opts ) {
	$r = JobService::trial( $id, $lang, array_merge( array( 'post_status' => 'draft' ), $opts ), get_current_user_id() );
	return is_array( $r ) ? $r : array( 'status' => 'error', 'message' => $r->get_error_message() );
};
$job   = static function ( array $args ) {
	$id = JobService::start( array_merge( array( 'langs' => array( 'en' ), 'post_types' => array(), 'taxonomies' => array(), 'menus' => false, 'strings' => false, 'media' => false, 'existing' => 'outdated' ), $args ), 1 );
	( new Runner() )->run_job( (int) $id, microtime( true ) + 120 );
	return (int) $id;
};
$items = static function ( $job_id ) use ( $wpdb ) {
	return $wpdb->get_results( $wpdb->prepare( "SELECT object_type, object_id, status, message FROM {$wpdb->prefix}lingobridge_job_items WHERE job_id = %d", $job_id ), ARRAY_A );
};
wp_set_current_user( 1 );
do_action( 'wpml_switch_language', 'tr' );

// #8 A text field WPML copies instead of translating is left to WPML. First, because the field modes are read once per request.
$copy_mode = static function ( $tm, $key ) {
	if ( 'translation-management' === $key && is_array( $tm ) ) {
		$tm['custom_fields_translation']['slogan'] = 1;
	}
	return $tm;
};
add_filter( 'wpml_setting', $copy_mode, 99, 2 );
$en_acf = $tr( $ids['acf'], 'page', 'en' );
update_post_meta( $en_acf, 'slogan', 'Copied by WPML' );
Memory::clear();
$r = $trial( $ids['acf'], 'en', array( 'existing' => 'overwrite' ) );
$ok( 'done' === $r['status'], '#8 ACF page translated', $r );
$ok( false === strpos( (string) get_post_meta( $en_acf, 'slogan', true ), '[EN]' ), '#8 ACF text field in copy mode is not translated', get_post_meta( $en_acf, 'slogan', true ) );
remove_filter( 'wpml_setting', $copy_mode, 99 );

// #4 Pages whose links were repaired at the end of a job still count as written by the plugin.
$id   = $job( array( 'post_types' => array( 'page', 'post' ) ) );
$hand = array_filter( $items( $id ), static fn( $i ) => false !== strpos( (string) $i['message'], 'by hand' ) || false !== strpos( (string) $i['message'], 'elle' ) );
$ok( array() === array_values( $hand ), '#4 no page taken for a hand edit after its links were repaired', array_values( $hand ) );

// #1 An existing translation keeps its slug on "update outdated" and "translate again".
$en_about = $tr( $ids['about'], 'page', 'en' );
$wpdb->update( $wpdb->posts, array( 'post_name' => 'custom-about' ), array( 'ID' => $en_about ) );
clean_post_cache( $en_about );
$r = $trial( $ids['about'], 'en', array( 'existing' => 'overwrite' ) );
$ok( 'done' === $r['status'] && 'custom-about' === get_post( $en_about )->post_name, '#1 overwrite keeps a hand-set slug', get_post( $en_about )->post_name );
wp_update_post( array( 'ID' => $ids['about'], 'post_excerpt' => 'Kısa özet ' . wp_rand() ) );
$r = $trial( $ids['about'], 'en', array( 'existing' => 'outdated' ) );
$ok( 'done' === $r['status'] && 'custom-about' === get_post( $en_about )->post_name, '#1 outdated keeps a hand-set slug', array( $r['status'], get_post( $en_about )->post_name ) );
// The same slug as the original on a published translation may be on purpose: kept.
$src_slug = get_post( $ids['about'] )->post_name;
$status   = get_post_status( $en_about );
$wpdb->update( $wpdb->posts, array( 'post_name' => $src_slug, 'post_status' => 'publish' ), array( 'ID' => $en_about ) );
clean_post_cache( $en_about );
$trial( $ids['about'], 'en', array( 'existing' => 'overwrite' ) );
$ok( get_post( $en_about )->post_name === $src_slug, '#1 the original slug on a published translation is kept', get_post( $en_about )->post_name );
// On a draft nobody can visit yet, a slug that is only the original's was never translated: it is made again.
$wpdb->update( $wpdb->posts, array( 'post_status' => 'draft' ), array( 'ID' => $en_about ) );
clean_post_cache( $en_about );
$trial( $ids['about'], 'en', array( 'existing' => 'overwrite' ) );
$ok( get_post( $en_about )->post_name !== $src_slug && '' !== get_post( $en_about )->post_name, '#1 a copied original slug on a draft is translated', get_post( $en_about )->post_name );
$wpdb->update( $wpdb->posts, array( 'post_name' => 'custom-about', 'post_status' => $status ), array( 'ID' => $en_about ) );
clean_post_cache( $en_about );

// English slug: an Arabic translation gets the slug of the English translation.
$ar_about  = $tr( $ids['about'], 'page', 'ar' );
$ar_status = get_post_status( $ar_about );
$wpdb->update( $wpdb->posts, array( 'post_status' => 'draft' ), array( 'ID' => $ar_about ) );
$wpdb->update( $wpdb->posts, array( 'post_name' => $src_slug ), array( 'ID' => $ar_about ) );
clean_post_cache( $ar_about );
$r = $trial( $ids['about'], 'ar', array( 'existing' => 'overwrite', 'slug_mode' => 'english' ) );
$ok( 'done' === $r['status'] && 0 === strpos( get_post( $ar_about )->post_name, 'custom-about' ), 'English slug: Arabic page uses the English slug', get_post( $ar_about )->post_name );
// Without an English translation the title is translated into English for the slug (the mock service adds "[EN]").
$wpdb->update( $wpdb->posts, array( 'post_name' => $src_slug ), array( 'ID' => $ar_about ) );
clean_post_cache( $ar_about );
$wpdb->update( $wpdb->posts, array( 'post_name' => '' ), array( 'ID' => $en_about ) );
clean_post_cache( $en_about );
Memory::clear();
$r = $trial( $ids['about'], 'ar', array( 'existing' => 'overwrite', 'slug_mode' => 'english' ) );
$slug = get_post( $ar_about )->post_name;
$ok( 'done' === $r['status'] && (bool) preg_match( '/^[a-z0-9-]+$/', $slug ) && 0 === strpos( $slug, 'en-' ), 'English slug: made from the title translated into English', $slug );
$wpdb->update( $wpdb->posts, array( 'post_name' => 'custom-about' ), array( 'ID' => $en_about ) );
clean_post_cache( $en_about );
$wpdb->update( $wpdb->posts, array( 'post_status' => $ar_status ), array( 'ID' => $ar_about ) );
clean_post_cache( $ar_about );

// Translated categories and tags keep their translated names (WPML must not fill them from the original).
foreach ( array( 'c1' => 'category', 'c2' => 'category', 'c3' => 'category', 't1' => 'post_tag' ) as $key => $tax ) {
	$t = Lingobridge\Wpml\Wpml::in_language( 'en', static fn() => get_term( $tr( $ids[ $key ], $tax, 'en' ), $tax ) );
	$ok( $t instanceof WP_Term && 0 === strpos( $t->name, '[EN]' ) && $t->slug !== get_term( $ids[ $key ], $tax )->slug, "term $key keeps its translated name and slug", $t instanceof WP_Term ? array( $t->name, $t->slug ) : null );
}

// #1 for terms: a translated category keeps a hand-set slug.
$en_cat = $tr( $ids['c2'], 'category', 'en' );
$en_slug = static fn() => Lingobridge\Wpml\Wpml::in_language( 'en', static fn() => get_term( $en_cat, 'category' )->slug );
Lingobridge\Wpml\Wpml::in_language( 'en', static fn() => wp_update_term( $en_cat, 'category', array( 'slug' => 'custom-cat' ) ) );
$ok( 'custom-cat' === $en_slug(), '#1 hand-set category slug saved', $en_slug() );
$job( array( 'taxonomies' => array( 'category' ), 'existing' => 'overwrite' ) );
$ok( 'custom-cat' === $en_slug(), '#1 overwrite keeps a hand-set category slug', $en_slug() );

// #2 A WPML duplicate holds only the original text: it is translated even when existing translations are skipped.
$en_team = $tr( $ids['team'], 'page', 'en' );
update_post_meta( $en_team, '_icl_lang_duplicate_of', $ids['team'] );
$wpdb->update( $wpdb->posts, array( 'post_title' => get_post( $ids['team'] )->post_title ), array( 'ID' => $en_team ) );
clean_post_cache( $en_team );
$r = $trial( $ids['team'], 'en', array( 'existing' => 'skip' ) );
$ok( 'done' === $r['status'] && 0 === strpos( get_post( $en_team )->post_title, '[EN]' ), '#2 duplicate translated in skip mode', array( $r['status'], get_post( $en_team )->post_title ) );
$ok( '' === (string) get_post_meta( $en_team, '_icl_lang_duplicate_of', true ), '#2 duplicate mark removed, WPML no longer overwrites it' );

// #9 Images are only pointed at their copies for users who may edit the translation.
if ( ! empty( $mod['media_page'] ) ) {
	$page_en = $tr( $mod['media_page'], 'page', 'en' );
	$img_src = $mod['media'][1];
	$img_en  = $tr( $img_src, 'attachment', 'en' );
	$wpdb->update( $wpdb->posts, array( 'post_content' => str_replace( 'wp-image-' . $img_en, 'wp-image-' . $img_src, get_post( $page_en )->post_content ) ), array( 'ID' => $page_en ) );
	clean_post_cache( $page_en );
	PostWriter::store_hashes( $mod['media_page'], $page_en );
	$s = username_exists( 'abone' );
	if ( ! $s ) {
		$s = wp_create_user( 'abone', wp_generate_password(), 'abone@example.test' );
	}
	wp_set_current_user( $s );
	$writer = ( new ReflectionClass( PostWriter::class ) )->newInstanceWithoutConstructor();
	$decide = new ReflectionMethod( PostWriter::class, 'existing_decision' );
	$decide->setAccessible( true );
	$res = $decide->invoke( $writer, get_post( $mod['media_page'] ), $page_en, 'outdated', new Context( 'tr', 'en', array() ) );
	clean_post_cache( $page_en );
	$ok( false !== strpos( get_post( $page_en )->post_content, 'wp-image-' . $img_src ), '#9 no image swap without the right to edit', $res ? $res->message : null );
	wp_set_current_user( 1 );
	$res = $decide->invoke( $writer, get_post( $mod['media_page'] ), $page_en, 'outdated', new Context( 'tr', 'en', array() ) );
	clean_post_cache( $page_en );
	$ok( false !== strpos( get_post( $page_en )->post_content, 'wp-image-' . $img_en ), '#9 an editor gets the image swap', $res ? $res->message : null );
}

if ( ! empty( $mod['media'] ) ) {
	// #6 A changed image description is translated again (the hash covers every text of the image).
	$src  = $mod['media'][0];
	$copy = $tr( $src, 'attachment', 'en' );
	$old  = get_post( $src )->post_content;
	wp_update_post( array( 'ID' => $src, 'post_content' => 'Yeni açıklama' ) );
	Memory::clear();
	$job( array( 'media' => true, 'post_types' => array( 'page', 'product' ) ) );
	$ok( '[EN] Yeni açıklama' === get_post( $copy )->post_content, '#6 changed image description translated again', get_post( $copy )->post_content );
	wp_update_post( array( 'ID' => $src, 'post_content' => $old ) );

	// #7 A WPML copy with an empty alt text gets it translated; its hand-written title stays.
	$src  = $mod['media'][1];
	$copy = $tr( $src, 'attachment', 'en' );
	foreach ( array( '_lingobridge_source_hash', '_lingobridge_target_hash', '_lingobridge_hash_version' ) as $key ) {
		delete_post_meta( $copy, $key );
	}
	update_post_meta( $copy, '_wp_attachment_image_alt', '' );
	$wpdb->update( $wpdb->posts, array( 'post_title' => 'Hand title' ), array( 'ID' => $copy ) );
	clean_post_cache( $copy );
	$job( array( 'media' => true, 'post_types' => array( 'page', 'product' ), 'existing' => 'skip' ) );
	clean_post_cache( $copy );
	$ok( '[EN] ' . get_post_meta( $src, '_wp_attachment_image_alt', true ) === get_post_meta( $copy, '_wp_attachment_image_alt', true ), '#7 empty alt of a WPML copy translated', get_post_meta( $copy, '_wp_attachment_image_alt', true ) );
	$ok( 'Hand title' === get_post( $copy )->post_title, '#7 hand-written title of the copy kept' );
	// Review 1: the title kept as hand-written stays kept when the source changes later.
	$old_alt = get_post_meta( $src, '_wp_attachment_image_alt', true );
	update_post_meta( $src, '_wp_attachment_image_alt', 'Yeni alt metin' );
	Memory::clear();
	$job( array( 'media' => true, 'post_types' => array( 'page', 'product' ) ) );
	clean_post_cache( $copy );
	$ok( '[EN] Yeni alt metin' === get_post_meta( $copy, '_wp_attachment_image_alt', true ) && 'Hand title' === get_post( $copy )->post_title, 'review: hand-written title stays kept on a later update', array( get_post( $copy )->post_title, get_post_meta( $copy, '_wp_attachment_image_alt', true ) ) );
	update_post_meta( $src, '_wp_attachment_image_alt', $old_alt );
	delete_post_meta( $copy, '_lingobridge_kept_fields' );
	$wpdb->update( $wpdb->posts, array( 'post_title' => '[EN] ' . get_post( $src )->post_title ), array( 'ID' => $copy ) );
	clean_post_cache( $copy );
}

if ( ! empty( $mod['media'] ) ) {
	// Review 2: an image translated by alpha.5 (hash over the fields the source had then) is not taken
	// for a hand edit after the source gets a new field.
	$src  = $mod['media'][0];
	$copy = $tr( $src, 'attachment', 'en' );
	$old  = get_post( $src )->post_content;
	clean_post_cache( $copy );
	$texts = array(
		'title'   => get_post( $copy )->post_title,
		'alt'     => (string) get_post_meta( $copy, '_wp_attachment_image_alt', true ),
		'caption' => get_post( $copy )->post_excerpt,
	);
	ksort( $texts );
	update_post_meta( $copy, '_lingobridge_target_hash', md5( (string) wp_json_encode( $texts ) ) );
	update_post_meta( $copy, '_lingobridge_source_hash', 'old' );
	delete_post_meta( $copy, '_lingobridge_hash_version' );
	wp_update_post( array( 'ID' => $src, 'post_content' => 'Sonradan eklenen açıklama' ) );
	Memory::clear();
	$job( array( 'media' => true, 'post_types' => array( 'page', 'product' ) ) );
	clean_post_cache( $copy );
	$ok( '[EN] Sonradan eklenen açıklama' === get_post( $copy )->post_content, 'review: alpha.5 image updated after a new source field', get_post( $copy )->post_content );
	wp_update_post( array( 'ID' => $src, 'post_content' => $old ) );
}

if ( ! empty( $mod['wc'] ) ) {
	// #5 A product attribute added to the original makes its translation outdated.
	$simple = $mod['wc']['simple'];
	// Start from a translation written by this version (modules.php leaves one with an older hash).
	$trial( $simple, 'en', array( 'existing' => 'overwrite' ) );
	$attrs  = (array) get_post_meta( $simple, '_product_attributes', true );
	$new    = array_merge( $attrs, array( 'malzeme' => array( 'name' => 'Malzeme', 'value' => 'Paslanmaz çelik', 'position' => 9, 'is_visible' => 1, 'is_variation' => 0, 'is_taxonomy' => 0 ) ) );
	update_post_meta( $simple, '_product_attributes', $new );
	$r = $trial( $simple, 'en', array( 'existing' => 'outdated' ) );
	$ok( 'done' === $r['status'], '#5 new product attribute: translation updated', $r['message'] ?? '' );
	update_post_meta( $simple, '_product_attributes', $attrs );

	// #13 When WooCommerce Multilingual creates no variations, the report says so. Simulated by removing
	// the translated variations right after its synchronisation.
	$variable = $mod['wc']['variable'];
	$var_en   = $tr( $variable, 'product', 'en' );
	$vars     = static fn( $parent ) => get_posts( array( 'post_type' => 'product_variation', 'post_parent' => $parent, 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids' ) );
	$fail_wcml = static function () use ( $vars, $var_en ) {
		foreach ( $vars( $var_en ) as $child ) {
			wp_delete_post( $child, true );
		}
	};
	add_action( 'wcml_synchronize_product_translations', $fail_wcml, 999 );
	$r = $trial( $variable, 'en', array( 'existing' => 'overwrite' ) );
	remove_action( 'wcml_synchronize_product_translations', $fail_wcml, 999 );
	$ok( false !== strpos( (string) $r['message'], 'WooCommerce Multilingual' ), '#13 missing variations are reported', $r['message'] ?? '' );
	$trial( $variable, 'en', array( 'existing' => 'overwrite' ) );
	$ok( (bool) $vars( $var_en ), '#13 variations back after a normal run' );
}

// Memory screen: an entry edited by hand is used by later runs, also by "Translate again",
// and a new service answer does not replace it.
$title = get_post( $ids['about'] )->post_title;
$trial( $ids['about'], 'en', array( 'existing' => 'overwrite' ) );
$row = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT id FROM ' . Memory::table() . " WHERE target_lang = 'en' AND source_text = %s ORDER BY id DESC LIMIT 1", $title ) );
$ok( $row > 0, 'memory: the page title has an entry', $title );
if ( $row ) {
	Memory::update_target( $row, 'Edited by hand' );
	wp_update_post( array( 'ID' => $ids['about'], 'post_excerpt' => 'Kısa özet ' . wp_rand() ) );
	$trial( $ids['about'], 'en', array( 'existing' => 'outdated' ) );
	$ok( 'Edited by hand' === get_post( $en_about )->post_title, 'memory: edited entry used by "Update outdated"', get_post( $en_about )->post_title );
	$trial( $ids['about'], 'en', array( 'existing' => 'overwrite' ) );
	$ok( 'Edited by hand' === get_post( $en_about )->post_title, 'memory: edited entry used by "Translate again"', get_post( $en_about )->post_title );
	$hash = (string) $wpdb->get_var( $wpdb->prepare( 'SELECT hash FROM ' . Memory::table() . ' WHERE id = %d', $row ) );
	( new Memory() )->save( $hash, 'tr', 'en', $title, '[EN] ' . $title, 'mock' );
	$entry = Memory::get( $row );
	$ok( 'Edited by hand' === $entry['target_text'] && 'manual' === $entry['provider'], 'memory: a service answer does not replace an edited entry', $entry );
	Memory::delete( $row );
	$trial( $ids['about'], 'en', array( 'existing' => 'overwrite' ) );
}

echo $fail ? "$fail alpha.6 checks FAILED\n" : "All alpha.6 checks passed\n";
exit( $fail ? 1 : 0 );
