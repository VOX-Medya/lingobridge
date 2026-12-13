<?php
/**
 * The admin screens only use icons that exist, load nothing from other servers and are fully translated.
 *
 * @package Lingobridge\Tests
 */

use PHPUnit\Framework\TestCase;

class AdminAssetsTest extends TestCase {

	private static function read( string $file ): string {
		return (string) file_get_contents( dirname( __DIR__, 2 ) . '/' . $file );
	}

	public function test_every_icon_exists_in_the_sprite(): void {
		preg_match_all( '/id="lingobridge-i-([\w-]+)"/', self::read( 'views/icons.php' ), $m );
		$sprite = $m[1];
		$this->assertSame( $sprite, array_unique( $sprite ) );

		$js = self::read( 'assets/js/admin.js' );
		preg_match_all( "/\b(?:icon|tile|act|count|button|linkButton|cardHead|group)\( '([\w-]+)'/", $js, $a );
		preg_match_all( "/icon: '([\w-]+)'/", $js, $b );
		$php = self::read( 'views/settings.php' ) . self::read( 'src/Admin/Admin.php' ) . self::read( 'src/Admin/Donation.php' );
		preg_match_all( "/Icons::(?:render|tile)\( '([\w-]+)'/", $php, $c );
		preg_match_all( "/array\( '([\w-]+)', '(?:iris|sky|aqua|mint|butter|peach|rose|lilac)'/", $php, $d );
		$used = array_unique( array_merge( $a[1], $b[1], $c[1], $d[1] ) );
		$this->assertGreaterThan( 40, count( $used ) );
		$this->assertSame( array(), array_values( array_diff( $used, $sprite ) ) );
	}

	public function test_nothing_is_loaded_from_another_server(): void {
		$css = self::read( 'assets/css/admin.css' );
		$this->assertStringNotContainsString( 'url(', $css );
		$this->assertStringNotContainsString( '@import', $css );
		$js = self::read( 'assets/js/admin.js' );
		$this->assertStringNotContainsString( 'innerHTML', $js );
		$this->assertSame( array( 'http://www.w3.org/2000/svg' ), preg_match_all( '#https?://[\w./-]+#', $js, $m ) ? array_values( array_unique( $m[0] ) ) : array() );
		$this->assertDoesNotMatchRegularExpression( '/<script|\son\w+=|https?:(?!\/\/www\.w3\.org\/2000\/svg)\/\/(?!github)/i', self::read( 'views/icons.php' ) );
	}

	public function test_turkish_is_complete(): void {
		preg_match_all( '/^msgid "(.*)"$/m', self::read( 'languages/lingobridge.pot' ), $pot );
		$po = str_replace( "\"\n\"", '', self::read( 'languages/lingobridge-tr_TR.po' ) ); // Joins wrapped lines.
		foreach ( array_filter( $pot[1] ) as $id ) {
			$this->assertSame( 1, preg_match( '/^msgid "' . preg_quote( $id, '/' ) . '"\n(?:msgid_plural .*\n)?msgstr(?:\[0\])? "[^"]/m', $po ), $id );
		}
	}
}
