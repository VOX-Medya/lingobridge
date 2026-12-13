<?php
/**
 * Checks for fixes that need real WPML and ACF. Run after cycle.sh: run.sh php e2e fixes.php
 */
use Lingobridge\Content\Context;
use Lingobridge\Jobs\JobService;
use Lingobridge\Translation\Memory;

$ids  = get_option( 'lb_seed' );
$fail = 0;
$is   = static function ( $want, $got, $label ) use ( &$fail ) {
	$ok    = $want === $got;
	$fail += $ok ? 0 : 1;
	echo ( $ok ? 'PASS ' : 'FAIL ' ), $label, $ok ? '' : ' (want ' . var_export( $want, true ) . ', got ' . var_export( $got, true ) . ')', "\n";
};
wp_set_current_user( 1 );
do_action( 'wpml_switch_language', 'tr' );

// An ACF text field emptied in the original is emptied in the translation too.
$old   = (string) get_field( 'slogan', $ids['acf'], false );
$again = static function () use ( $ids ) {
	Memory::clear();
	return JobService::trial( $ids['acf'], 'en', array( 'existing' => 'overwrite', 'post_status' => 'draft' ), 1 );
};
$r  = $again();
$en = (int) apply_filters( 'wpml_object_id', $ids['acf'], 'page', false, 'en' );
$is( 'done', is_array( $r ) ? $r['status'] : 'error', 'ACF page translated with the field filled' );
$is( true, '' !== (string) get_post_meta( $en, 'slogan', true ), 'Translated field is filled first' );
update_field( 'field_slogan', '', $ids['acf'] );
$r = $again();
$is( 'done', is_array( $r ) ? $r['status'] : 'error', 'ACF page translated again with the field emptied' );
$is( '', (string) get_post_meta( $en, 'slogan', true ), 'Emptied ACF field is emptied in the translation' );
update_field( 'field_slogan', $old, $ids['acf'] );

// A category link keeps its #section.
$ctx  = new Context( 'tr', 'en', array() );
$url  = Lingobridge\Wpml\Wpml::in_language( 'tr', static fn() => get_term_link( (int) $ids['c2'], 'category' ) );
$got  = $ctx->map_url( $url . '#bolum' );
$want = Lingobridge\Wpml\Wpml::in_language( 'en', static fn() => get_term_link( (int) apply_filters( 'wpml_object_id', $ids['c2'], 'category', false, 'en' ), 'category' ) ) . '#bolum';
$is( $want, $got, 'Category link keeps its fragment' );

echo 0 === $fail ? "All fix checks passed\n" : "$fail fix checks failed\n";
