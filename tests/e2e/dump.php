<?php
/** Print every translated object of the demo site as JSON. Usage: run.sh php e2e dump.php [lang] */
global $wpdb;
$lang = $args[0] ?? 'en';
do_action( 'wpml_switch_language', 'all' );
$out = array();
foreach ( $wpdb->get_results( $wpdb->prepare( "SELECT t.element_id tid, s.element_id sid, t.element_type et, t.source_language_code src FROM {$wpdb->prefix}icl_translations t JOIN {$wpdb->prefix}icl_translations s ON s.trid=t.trid AND s.source_language_code IS NULL WHERE t.language_code=%s AND t.source_language_code IS NOT NULL", $lang ) ) as $r ) {
	if ( 0 === strpos( $r->et, 'post_' ) ) {
		$p = get_post( $r->tid );
		$m = array();
		foreach ( get_post_meta( $r->tid ) as $k => $v ) { $m[ $k ] = count( $v ) > 1 ? $v : $v[0]; }
		$out[] = array( 'from' => (int) $r->sid, 'id' => (int) $r->tid, 'type' => $p->post_type, 'status' => $p->post_status, 'title' => $p->post_title, 'slug' => $p->post_name, 'parent' => $p->post_parent, 'excerpt' => $p->post_excerpt, 'content' => mb_substr( $p->post_content, 0, 6000 ), 'meta' => $m, 'cats' => wp_get_object_terms( $r->tid, array( 'category', 'post_tag' ), array( 'fields' => 'names' ) ) );
	} elseif ( 0 === strpos( $r->et, 'tax_' ) ) {
		$t = $wpdb->get_row( $wpdb->prepare( "SELECT t.*, x.taxonomy, x.parent, x.description FROM {$wpdb->terms} t JOIN {$wpdb->term_taxonomy} x USING(term_id) WHERE x.term_taxonomy_id=%d", $r->tid ), ARRAY_A );
		$out[] = array( 'from_ttid' => (int) $r->sid ) + (array) $t;
	}
}
echo wp_json_encode( $out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
