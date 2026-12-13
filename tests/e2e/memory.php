<?php
/** Translation memory CRUD and permissions. Run with wp eval-file. */

use Lingobridge\Translation\Memory;
global $wpdb;

$failures = 0;
$check = static function ( $label, $bool ) use ( &$failures ) {
	if ( $bool ) {
		echo 'OK ', $label, "\n";
	} else {
		++$failures;
		echo 'FAIL ', $label, "\n";
	}
};
$call = static function ( $method, $path, $body = array(), $query = array() ) {
	$request = new WP_REST_Request( $method, '/lingobridge/v1' . $path );
	$request->set_query_params( $query );
	if ( 'POST' === $method ) {
		$request->set_header( 'content-type', 'application/json' );
		$request->set_body( wp_json_encode( $body ) );
	}
	return rest_do_request( $request );
};

$original_user = get_current_user_id();
$ids = array();
$table = Memory::table();
$token = 'lb_tm_test_' . wp_generate_uuid4();
$created = '2020-01-02 03:04:05';

try {
	wp_set_current_user( 1 );
	$check( 'user 1 is an administrator', current_user_can( 'manage_options' ) );
	foreach ( array( 'Source <x1/> ' . $token, 'Plain source ' . $token ) as $index => $source ) {
		$inserted = $wpdb->insert(
			$table,
			array(
				'hash'        => hash( 'sha256', $token . ':' . $index ),
				'source_lang' => 'tr',
				'target_lang' => $index ? 'de' : 'en',
				'source_text' => $source,
				'target_text' => $index ? 'Plain translation ' . $token : 'Translation <x1/> ' . $token,
				'provider'    => 'test',
				'created_at'  => $created,
			),
			array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' )
		);
		$check( 'insert fixture ' . $index, 1 === $inserted );
		if ( 1 === $inserted ) {
			$ids[] = (int) $wpdb->insert_id;
		}
	}
	if ( 2 !== count( $ids ) ) {
		throw new RuntimeException( 'Could not create both fixtures.' );
	}
	$id = $ids[0];
	$response = $call( 'GET', '/memory', array(), array( 'search' => $token, 'source' => 'tr', 'target' => 'en' ) );
	$data = $response->get_data();
	$check( 'search and pair filter find tagged row', 200 === $response->get_status() && 1 === $data['total'] && $id === $data['items'][0]['id'] );
	$response = $call( 'GET', '/memory', array(), array( 'search' => $token, 'per_page' => 500 ) );
	$data = $response->get_data();
	$check( 'per_page 500 is accepted and capped at 100', 200 === $response->get_status() && count( $data['items'] ) <= 100 && 2 === $data['total'] );
	$check( 'listing includes pages and language pairs', isset( $data['pages'], $data['pairs'] ) && 1 === $data['pages'] && is_array( $data['pairs'] ) );
	$before = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
	$text = "  Edited <x1/> translation & punctuation.\n";
	$response = $call( 'POST', '/memory/' . $id, array( 'target_text' => $text ) );
	$data = $response->get_data();
	$after = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE id = %d", $id ), ARRAY_A );
	$check( 'valid edit returns 200 and manual provider', 200 === $response->get_status() && 'manual' === ( $data['provider'] ?? '' ) );
	$check( 'edit preserves exact target text', $text === $after['target_text'] && $text === $data['target_text'] );
	$check( 'edit preserves hash, source and timestamp', $before['hash'] === $after['hash'] && $before['source_text'] === $after['source_text'] && $before['created_at'] === $after['created_at'] );
	foreach ( array( 'Dropped marker', 'Duplicate <x1/> <x1/>', 'Unknown <x1/> <x99/>', 'Added <x1/> <b>markup</b>' ) as $invalid ) {
		$response = $call( 'POST', '/memory/' . $id, array( 'target_text' => $invalid ) );
		$data = $response->get_data();
		$check( 'reject invalid tags: ' . $invalid, 400 === $response->get_status() && 'lingobridge_tm_tags' === ( $data['code'] ?? '' ) );
	}
	$response = $call( 'POST', '/memory/' . $id, array( 'target_text' => " \n\t " ) );
	$data = $response->get_data();
	$check( 'reject empty target', 400 === $response->get_status() && 'lingobridge_tm_empty' === ( $data['code'] ?? '' ) );
	$check( 'invalid edits leave target unchanged', $text === Memory::get( $id )['target_text'] );
	$response = $call( 'DELETE', '/memory/' . $id );
	$data = $response->get_data();
	$check( 'delete returns entry id', 200 === $response->get_status() && true === ( $data['deleted'] ?? false ) && $id === ( $data['id'] ?? null ) );
	$check( 'delete again returns 404', 404 === $call( 'DELETE', '/memory/' . $id )->get_status() );
	$check( 'edit unknown entry returns 404', 404 === $call( 'POST', '/memory/' . $id, array( 'target_text' => 'Text' ) )->get_status() );
	$subscriber = username_exists( 'abone' );
	if ( ! $subscriber ) {
		$subscriber = wp_insert_user( array( 'user_login' => 'abone', 'user_pass' => wp_generate_password(), 'user_email' => 'abone@example.test', 'role' => 'subscriber' ) );
	}
	if ( is_wp_error( $subscriber ) ) {
		throw new RuntimeException( 'Could not create subscriber.' );
	}
	wp_set_current_user( $subscriber );
	$check( 'abone is a subscriber', in_array( 'subscriber', wp_get_current_user()->roles, true ) );
	$check( 'subscriber GET is 403', 403 === $call( 'GET', '/memory' )->get_status() );
	$check( 'subscriber POST is 403', 403 === $call( 'POST', '/memory/' . $ids[1], array( 'target_text' => 'Text' ) )->get_status() );
	$check( 'subscriber DELETE is 403', 403 === $call( 'DELETE', '/memory/' . $ids[1] )->get_status() );
	wp_set_current_user( 0 );
	$check( 'anonymous GET is 401', 401 === $call( 'GET', '/memory' )->get_status() );
} catch ( Throwable $error ) {
	$check( $error->getMessage(), false );
} finally {
	foreach ( $ids as $id ) {
		$deleted = $wpdb->delete( $table, array( 'id' => $id ), array( '%d' ) );
		$check( 'clean up fixture ' . $id, false !== $deleted && null === Memory::get( $id ) );
	}
	wp_set_current_user( $original_user );
}
if ( 0 === $failures ) {
	echo "ALL PASSED\n";
}
