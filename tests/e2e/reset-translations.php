<?php
/** Remove every translation and job so a run can start clean (end-to-end site only). */
global $wpdb;
$_GET['force_delete_kit'] = '1'; // Elementor refuses to delete copies of its kit otherwise; the active kit is never deleted here.
foreach ( $wpdb->get_results( "SELECT element_id, element_type FROM {$wpdb->prefix}icl_translations WHERE source_language_code IS NOT NULL AND element_id IS NOT NULL" ) as $r ) {
	if ( 0 === strpos( $r->element_type, 'post_' ) ) { if ( (int) get_option( 'elementor_active_kit' ) === (int) $r->element_id ) { continue; } wp_delete_post( (int) $r->element_id, true ); continue; }
	if ( 0 === strpos( $r->element_type, 'tax_' ) ) {
		$t = $wpdb->get_row( $wpdb->prepare( "SELECT term_id, taxonomy FROM {$wpdb->term_taxonomy} WHERE term_taxonomy_id=%d", $r->element_id ) );
		if ( $t && (int) get_option( 'default_category' ) !== (int) $t->term_id ) { wp_delete_term( (int) $t->term_id, $t->taxonomy ); }
	}
}
foreach ( array( 'jobs', 'job_items', 'tm' ) as $t ) { $wpdb->query( "TRUNCATE {$wpdb->prefix}lingobridge_$t" ); }
delete_option( 'lingobridge_runner_lock' ); delete_option( 'lingobridge_completed_jobs' ); delete_metadata( 'user', 0, 'lingobridge_donation_dismissed', '', true );
// Site texts this plugin wrote (WPML String Translation).
if ( $wpdb->get_var( "SHOW TABLES LIKE '{$wpdb->prefix}icl_string_translations'" ) ) { $wpdb->query( "DELETE FROM {$wpdb->prefix}icl_string_translations WHERE translation_service = 'lingobridge'" ); }
delete_option( 'lingobridge_string_records' );
echo "clean\n";
