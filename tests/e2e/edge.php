<?php
/** Service failures and unusual content against the mock service. Usage: run.sh php e2e edge.php */
use Lingobridge\Jobs\JobService;
use Lingobridge\Translation\Memory;
$ctl = static fn( $a ) => wp_remote_post( 'http://llm:8096/control', array( 'body' => wp_json_encode( $a ) ) );
$ids = get_option( 'lb_seed' );
$run = static function ( $label, $post, $mode, $lang = 'en', $extra = array() ) use ( $ctl ) {
	global $wpdb;
	Memory::clear(); $ctl( $mode ); $t = microtime( true );
	$r = JobService::trial( $post, $lang, array_merge( array( 'existing' => 'overwrite', 'post_status' => 'draft' ), $extra ), 1 );
	$ctl( array( 'mode' => 'ok' ) );
	if ( is_wp_error( $r ) ) { echo "$label: WP_Error ", $r->get_error_message(), "\n"; return 0; }
	$job = $wpdb->get_row( $wpdb->prepare( "SELECT status,message FROM {$wpdb->prefix}lingobridge_jobs WHERE id=%d", $r['job_id'] ) );
	printf( "%-12s %.1fs item=%s attempts=%s msg=%s | job=%s %s\n", $label, microtime( true ) - $t, $r['status'], $r['attempts'], $r['message'], $job->status, $job->message );
	$wpdb->update( "{$wpdb->prefix}lingobridge_jobs", array( 'status' => 'cancelled' ), array( 'id' => $r['job_id'] ) );
	return (int) $r['result_id'];
};
foreach ( array( '429', '500', '401', 'quota', 'html', 'length', 'drop', 'dup', 'empty' ) as $m ) { $run( $m, $ids['contact'], array( 'mode' => $m, 'count' => -1 ) ); }
$run( '1x500+ok', $ids['contact'], array( 'mode' => '500', 'count' => 1 ) );
$run( '1xlength', $ids['about'], array( 'mode' => 'length', 'count' => 1 ) );
$id = $run( 'script', $ids['contact'], array( 'mode' => 'script', 'count' => -1 ) );
echo 'content after script mode: ', get_post( $id )->post_content, "\n";

$mk = static fn( $title, $content ) => wp_insert_post( wp_slash( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_content' => $content ) ) );
do_action( 'wpml_switch_language', 'tr' );
$js   = "<p>Giriş metni burada.</p>\n<script>\n" . str_repeat( "var metin = 'merhaba dünya';\n\nfunction calistir() { return metin; }\n\n", 80 ) . "</script>\n<p>Son metin.</p>";
$tabs = '<p>Kısa kod: [button url="https://a.b/c" text="Şimdi al"]İçerideki yazı[/button] ve [gallery ids="1"] ile &lt;b&gt; &amp; &nbsp; boşluk 😀 “tırnak” %d %s {{degisken}} $1 \\0</p>';
$big  = '<p>' . str_repeat( 'Çok güzel şöyle böyle ğüşıöç ', 2500 ) . '</p>';
$tag  = '<p>Önce <span data-x="a > b" title="Büyük > küçük">ortadaki yazı</span> sonra</p><img src="/a.png" alt="Alternatif metin">';
foreach ( array( 'uzun-script' => $js, 'kisa-kod' => $tabs, 'noktasiz-dev' => $big, 'attr' => $tag, 'sadece-html' => '<hr><img src="/x.png">', 'bozuk' => '<div><p>Kapanmayan <b>etiket <i>iç</p>' ) as $k => $c ) {
	$pid = $mk( "Uç $k", $c ); do_action( 'wpml_set_element_language_details', array( 'element_id' => $pid, 'element_type' => 'post_page', 'trid' => false, 'language_code' => 'tr', 'source_language_code' => null ) );
	$id = $run( $k, $pid, array( 'mode' => 'ok' ), 'bozuk' === $k ? 'ar' : 'en' );
	if ( ! $id ) { wp_delete_post( $pid, true ); continue; }
	$out = get_post( $id )->post_content;
	if ( 'uzun-script' === $k ) { preg_match( '#<script>.*</script>#s', $c, $a ); preg_match( '#<script>.*</script>#s', $out, $b ); echo '   script unchanged: ', var_export( ( $a[0] ?? 1 ) === ( $b[0] ?? 2 ), true ), "\n"; }
	else { echo '   ', mb_substr( $out, 0, 420 ), "\n"; }
	wp_delete_post( $id, true ); wp_delete_post( $pid, true );
}
