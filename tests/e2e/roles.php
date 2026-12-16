<?php
/** What can somebody do who may translate but may not publish? */
add_role( 'lb_cevirmen', 'Translator only', array( 'read' => true, 'edit_posts' => true, 'edit_pages' => true, 'edit_others_pages' => true, 'edit_published_pages' => true, 'lingobridge_translate' => true ) );
$u = username_exists( 'cevirmen' ); if ( ! $u ) { $u = wp_create_user( 'cevirmen', wp_generate_password(), 'cevirmen@example.test' ); }
( new WP_User( $u ) )->set_role( 'lb_cevirmen' );
wp_set_current_user( $u );
$ids = get_option( 'lb_seed' );
$call = static function ( $m, $p, $b = array() ) { $q = new WP_REST_Request( $m, '/lingobridge/v1' . $p ); $q->set_header( 'content-type', 'application/json' ); $q->set_body( wp_json_encode( $b ) ); return rest_do_request( $q ); };
$r = $call( 'POST', '/trial', array( 'post_id' => $ids['empty'], 'lang' => 'de', 'post_status' => 'publish', 'existing' => 'overwrite' ) )->get_data();
echo 'publish cap: ', var_export( current_user_can( 'publish_pages' ), true ), ' → result ', $r['status'] ?? wp_json_encode( $r ), ' post status: ', get_post_status( (int) apply_filters( 'wpml_object_id', $ids['empty'], 'page', false, 'de' ) ), ' | ', $r['message'] ?? '', ' | ', $r['view_url'] ?? '', "\n";
wp_set_current_user( 0 ); foreach ( array( 'environment', 'jobs', 'posts' ) as $p ) { echo $p, ' anon ', $call( 'GET', "/$p" )->get_status(), "\n"; }
$s = username_exists( 'abone' ); if ( ! $s ) { $s = wp_create_user( 'abone', wp_generate_password(), 'abone@example.test' ); } wp_set_current_user( $s );
foreach ( array( 'jobs', 'trial', 'provider/test' ) as $p ) { echo $p, ' subscriber ', $call( 'POST', "/$p", array( 'post_id' => 1, 'lang' => 'en' ) )->get_status(), "\n"; }
// Jobs belong to the user who started them (WordPress.org review 2026-12-16).
wp_set_current_user( 1 ); $admin_job = $call( 'POST', '/jobs', array( 'langs' => array( 'de' ), 'post_types' => array( 'page' ), 'taxonomies' => array(), 'menus' => false, 'strings' => false, 'media' => false ) )->get_data()['id'] ?? 0;
$call( 'POST', "/jobs/$admin_job/action", array( 'action' => 'pause' ) );
wp_set_current_user( $u );
echo 'translator sees admin job: ', $call( 'GET', "/jobs/$admin_job" )->get_status(), ' items ', $call( 'GET', "/jobs/$admin_job/items" )->get_status(), ' resume ', $call( 'POST', "/jobs/$admin_job/action", array( 'action' => 'resume' ) )->get_status(), ' listed ', var_export( in_array( $admin_job, array_column( (array) $call( 'GET', '/jobs' )->get_data(), 'id' ), true ), true ), "\n";
wp_set_current_user( 1 ); echo 'admin job status after: ', $call( 'GET', "/jobs/$admin_job" )->get_data()['status'] ?? '?', "\n"; $call( 'POST', "/jobs/$admin_job/action", array( 'action' => 'delete' ) );
