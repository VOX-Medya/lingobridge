<?php
/** Translate the demo pages with a different set of plugins active and print what was written. */
use Lingobridge\Jobs\JobService;
$ids = get_option( 'lb_seed' );
foreach ( \Lingobridge\Environment::checks() as $c ) { echo $c['status'], ' ', $c['id'], ' | ', $c['label'], ' | ', $c['detail'], "\n"; }
foreach ( array( 'about', 'services', 'acf' ) as $k ) {
	$r = JobService::trial( $ids[ $k ], 'de', array( 'existing' => 'overwrite' ), 1 );
	if ( is_wp_error( $r ) ) { echo $k, ' ', $r->get_error_message(), "\n"; continue; }
	echo "== $k ", $r['status'], ' ', $r['message'], "\n";
	foreach ( get_post_meta( $r['result_id'] ) as $m => $v ) { if ( preg_match( '/rank_math|yoast|aioseo|_elementor_data|slogan|sss|bolum_1/', $m ) ) { echo "   $m = ", mb_substr( $v[0], 0, 160 ), "\n"; } }
}
