<?php
/**
 * Site texts with the real WPML String Translation (and WPML SEO): run.sh php e2e strings.php
 * Needs the mock translation service on :8096. Leaves the strings as they were.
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
if ( ! StringWriter::available() ) {
	echo "SKIP WPML String Translation is not active\n";
	exit( 0 );
}

$s   = $wpdb->prefix . 'icl_strings';
$t   = $wpdb->prefix . 'icl_string_translations';
$id  = static fn( $name ) => (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$s} WHERE name = %s", $name ) );
$tr  = static fn( $sid, $lang ) => (string) $wpdb->get_var( $wpdb->prepare( "SELECT value FROM {$t} WHERE string_id = %d AND language = %s", $sid, $lang ) );
$run = static function ( $existing ) {
	Memory::clear();
	$job = JobService::start( array( 'langs' => array( 'en' ), 'post_types' => array(), 'taxonomies' => array(), 'menus' => false, 'strings' => true, 'existing' => $existing ), 1 );
	( new Runner() )->run_job( (int) $job, microtime( true ) + 60 );
	return (int) $job;
};

$e404  = $id( '[wpseo_titles]title-404-wpseo' );
$home  = $id( '[wpseo_titles]breadcrumbs-home' );
$arch  = $id( '[wpseo_titles]breadcrumbs-archiveprefix' );
$sep   = $id( '[wpseo_titles]breadcrumbs-sep' );
$tpl   = $id( '[wpseo_titles]title-page' );
$watch = array( $e404, $home, $arch, $sep, $tpl );
$old   = (string) $wpdb->get_var( $wpdb->prepare( "SELECT value FROM {$s} WHERE id = %d", $arch ) );
$ok( $e404 && $home && $arch, 'Yoast strings are registered' );

// Start clean for the strings this script looks at.
$wpdb->query( "DELETE FROM {$t} WHERE string_id IN (" . implode( ',', array_map( 'intval', $watch ) ) . ')' );
delete_option( StringWriter::RECORDS );
wp_cache_flush();

$run( 'skip' );
$ok( 0 === strpos( $tr( $e404, 'en' ), '[EN] ' ) && false !== strpos( $tr( $e404, 'en' ), '%%sep%% %%sitename%%' ), 'title template translated, placeholders kept', $tr( $e404, 'en' ) );
$ok( '' === $tr( $sep, 'en' ), 'separator not translated', $tr( $sep, 'en' ) );
$ok( '' === $tr( $tpl, 'en' ), 'template made only of placeholders not translated', $tr( $tpl, 'en' ) );
$status = (int) $wpdb->get_var( $wpdb->prepare( "SELECT status FROM {$t} WHERE string_id = %d AND language = 'en'", $e404 ) );
$ok( 10 === $status, 'stored as complete', $status );

$html = wp_remote_retrieve_body( wp_remote_get( 'http://localhost/en/no-such-page-' . wp_rand() . '/', array( 'headers' => array( 'Host' => 'localhost:8095' ) ) ) );
$ok( false !== strpos( $html, '<title>[EN] ' ), 'English 404 page shows the translated title', substr( (string) strstr( $html, '<title>' ), 0, 80 ) );
$html = wp_remote_retrieve_body( wp_remote_get( 'http://localhost/no-such-page-' . wp_rand() . '/', array( 'headers' => array( 'Host' => 'localhost:8095' ) ) ) );
$ok( false === strpos( $html, '[EN]' ), 'Original 404 page is unchanged' );

// Hand edit, then change an original: "update outdated ones" only redoes the changed one.
icl_add_string_translation( $home, 'en', 'Start page (by hand)', 10 );
$wpdb->update( $s, array( 'value' => 'Arşiv:' ), array( 'id' => $arch ) );
$before = $tr( $e404, 'en' );
$job    = $run( 'skip' );
$ok( 0 === Lingobridge\Jobs\JobRepository::counts( $job )['done'], '"keep them" changes nothing' );
$run( 'outdated' );
$ok( 'Start page (by hand)' === $tr( $home, 'en' ), 'hand edit kept', $tr( $home, 'en' ) );
$ok( '[EN] Arşiv:' === $tr( $arch, 'en' ), 'changed original translated again', $tr( $arch, 'en' ) );
$ok( $before === $tr( $e404, 'en' ), 'unchanged one left alone', $tr( $e404, 'en' ) );
$run( 'overwrite' );
$ok( 0 === strpos( $tr( $home, 'en' ), '[EN] ' ), '"translate again" replaces hand edits', $tr( $home, 'en' ) );

// A text with markup keeps its tags.
do_action( 'wpml_register_single_string', 'Widgets', 'lb-html-check', '<strong>Merhaba</strong> dünya', false, 'tr' );
$html_id = $id( 'lb-html-check' );
$run( 'skip' );
$got = $tr( $html_id, 'en' );
$ok( false !== strpos( $got, '<strong>' ) && false !== strpos( $got, '</strong>' ) && false !== strpos( $got, 'dünya' ), 'markup kept in a widget text', $got );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$t} WHERE string_id = %d", $html_id ) );
$wpdb->query( $wpdb->prepare( "DELETE FROM {$s} WHERE id = %d", $html_id ) );

// #11 A record another run saves while this run waits for the service is not lost.
$inject = static function ( $pre ) use ( $wpdb ) {
	$rows = maybe_unserialize( (string) $wpdb->get_var( $wpdb->prepare( "SELECT option_value FROM {$wpdb->options} WHERE option_name = %s", StringWriter::RECORDS ) ) );
	$rows = is_array( $rows ) ? $rows : array();
	$rows['999999:en'] = array( 'other', 'run' );
	$wpdb->query( $wpdb->prepare( "INSERT INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no') ON DUPLICATE KEY UPDATE option_value = VALUES(option_value)", StringWriter::RECORDS, maybe_serialize( $rows ) ) );
	return $pre;
};
get_option( StringWriter::RECORDS );
add_filter( 'pre_http_request', $inject, 1 );
$run( 'overwrite' );
remove_filter( 'pre_http_request', $inject, 1 );
wp_cache_delete( StringWriter::RECORDS, 'options' );
$records = (array) get_option( StringWriter::RECORDS, array() );
$ok( isset( $records['999999:en'] ) && isset( $records[ $e404 . ':en' ] ), '#11 records saved by another run are kept', array_keys( $records ) );

// The tagline is carried by Elementor's site settings: written once, on the carrier.
$tagline = $id( 'Tagline' );
$site    = (int) $wpdb->get_var( "SELECT id FROM {$s} WHERE name = 'site_description' AND context LIKE 'elementor-site-settings-%'" );
if ( $tagline && $site ) {
	$ok( '' === $tr( $tagline, 'en' ) && '' !== $tr( $site, 'en' ), 'tagline translated once, on the Elementor carrier', array( $tr( $tagline, 'en' ), $tr( $site, 'en' ) ) );
	do_action( 'wpml_switch_language', 'en' );
	$ok( $tr( $site, 'en' ) === get_bloginfo( 'description' ), 'English tagline shown', get_bloginfo( 'description' ) );
	do_action( 'wpml_switch_language', 'tr' );

	// Carrier outside the job (here: registered in another language): the tagline is translated
	// from its own group, but a hand edit on the carrier is still kept.
	$wpdb->update( $s, array( 'language' => 'de' ), array( 'id' => $site ) );
	icl_add_string_translation( $site, 'ar', 'شعار مكتوب باليد', 10 );
	Memory::clear();
	$job = JobService::start( array( 'langs' => array( 'ar' ), 'post_types' => array(), 'taxonomies' => array(), 'menus' => false, 'strings' => true, 'existing' => 'skip' ), 1 );
	( new Runner() )->run_job( (int) $job, microtime( true ) + 60 );
	$ok( 'شعار مكتوب باليد' === $tr( $site, 'ar' ), 'hand edit on a carrier outside the job kept', $tr( $site, 'ar' ) );
	$wpdb->update( $s, array( 'language' => 'tr' ), array( 'id' => $site ) );
	wp_cache_flush();
}

// Put everything back.
$wpdb->update( $s, array( 'value' => $old ), array( 'id' => $arch ) );
$wpdb->query( "DELETE FROM {$t} WHERE string_id IN (" . implode( ',', array_map( 'intval', $watch ) ) . ')' );
wp_cache_flush();

echo $fail ? "$fail site text checks FAILED\n" : "All site text checks passed\n";
exit( $fail ? 1 : 0 );
