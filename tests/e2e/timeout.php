<?php
/** A service that answers too late: the item waits and is tried again, nothing is written. Set the mock to {"mode":"slow","ms":4000,"count":1} first. */
use Lingobridge\Jobs\JobRepository;
add_filter( 'http_request_args', static function ( $a ) { $a['timeout'] = 2; return $a; } );
$id  = wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'Zaman aşımı ' . time(), 'post_content' => 'Geç gelen yanıt' ) );
$job = \Lingobridge\Jobs\JobService::start( array( 'langs' => array( 'de' ), 'post_types' => array( 'page' ), 'taxonomies' => array(), 'menus' => false, 'post_ids' => array( $id ) ), 1 );
( new \Lingobridge\Jobs\Runner() )->run_job( $job, microtime( true ) + 8 );
$i = JobRepository::items( $job )[0];
echo $i['status'], ' attempts=', $i['attempts'], ' | ', $i['message'], ' | translation: ', (int) apply_filters( 'wpml_object_id', $id, 'page', false, 'de' ), "\n";
$GLOBALS['wpdb']->query( "UPDATE {$GLOBALS['wpdb']->prefix}lingobridge_job_items SET available_at = '2020-01-01' WHERE job_id = $job" );
( new \Lingobridge\Jobs\Runner() )->run_job( $job, microtime( true ) + 8 );
$i = JobRepository::items( $job )[0]; echo 'second try: ', $i['status'], ' | ', $i['message'], ' | ', JobRepository::status( $job ), "\n"; wp_delete_post( $id, true );
