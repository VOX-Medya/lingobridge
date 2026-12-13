<?php
/**
 * Does saving the original Elementor page bring the source text back into its translations?
 * Run after cycle.sh: run.sh php e2e elementor-resave.php
 */
$ids = get_option( 'lb_seed' );
wp_set_current_user( 1 );
global $wpdb;
$src = (int) $wpdb->get_var( "SELECT p.ID FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_elementor_edit_mode' JOIN {$wpdb->prefix}icl_translations t ON t.element_id = p.ID AND t.element_type = 'post_page' AND t.language_code = 'tr' WHERE p.post_type = 'page' LIMIT 1" );
$en  = (int) apply_filters( 'wpml_object_id', $src, 'page', false, 'en' );
$show = static function ( $label ) use ( $en ) {
	$d = (string) get_post_meta( $en, '_elementor_data', true );
	printf( "%-28s en=%d [EN] marks=%d status=%s\n", $label, $en, substr_count( $d, '[EN]' ), get_post_status( $en ) );
};
$show( 'after translation' );
do_action( 'wpml_switch_language', 'tr' );
wp_update_post( array( 'ID' => $src, 'post_title' => get_the_title( $src ) ) );
$show( 'after wp_update_post(src)' );
$doc = \Elementor\Plugin::$instance->documents->get( $src );
$doc->save( array( 'elements' => json_decode( get_post_meta( $src, '_elementor_data', true ), true ) ) );
$show( 'after Elementor save(src)' );
do_action( 'wpml_switch_language', 'en' );
$doc = \Elementor\Plugin::$instance->documents->get( $en );
$doc->save( array( 'settings' => array() ) );
$show( 'after Elementor save(en)' );
do_action( 'shutdown' );
$show( 'after shutdown' );
