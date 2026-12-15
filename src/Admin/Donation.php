<?php
/**
 * Optional, dismissible donation card.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * The donation card only appears on the plugin's own screens, only after a successful
 * site translation, never loads remote images or trackers, and stays hidden once dismissed.
 */
final class Donation {

	const USER_META = 'lingobridge_donation_dismissed';

	/**
	 * Donation URL, empty when none is configured.
	 *
	 * @return string
	 */
	public static function url(): string {
		/**
		 * Filters the donation page URL. Return an empty string to hide all donation links.
		 *
		 * @param string $url URL.
		 */
		return esc_url_raw( (string) apply_filters( 'lingobridge_donate_url', (string) LINGOBRIDGE_DONATE_URL ) );
	}

	/**
	 * Where the author's name links to, empty for plain text.
	 *
	 * @return string
	 */
	public static function author_url(): string {
		$url = defined( 'LINGOBRIDGE_AUTHOR_URL' ) ? (string) LINGOBRIDGE_AUTHOR_URL : '';
		/**
		 * Filters the address the author's name links to. Return an empty string for plain text.
		 *
		 * @param string $url URL.
		 */
		$url = (string) apply_filters( 'lingobridge_author_url', $url );
		return 0 === strpos( $url, 'https://' ) ? esc_url_raw( $url ) : '';
	}

	/**
	 * Whether to show the card to a user.
	 *
	 * @param int $user_id User.
	 * @return bool
	 */
	public static function visible( int $user_id ): bool {
		return '' !== self::url()
			&& (int) get_option( 'lingobridge_completed_jobs', 0 ) > 0
			&& ! get_user_meta( $user_id, self::USER_META, true );
	}

	/**
	 * Hide the card for a user.
	 *
	 * @param int $user_id User.
	 */
	public static function dismiss( int $user_id ): void {
		update_user_meta( $user_id, self::USER_META, time() );
	}

	/**
	 * Data for the scripts.
	 *
	 * @param int $user_id User.
	 * @return array{url:string,author:string,visible:bool}
	 */
	public static function payload( int $user_id ): array {
		return array(
			'url'     => self::url(),
			'author'  => self::author_url(),
			'visible' => self::visible( $user_id ),
		);
	}

	/**
	 * Who makes the plugin, shown above the support text.
	 *
	 * @return string
	 */
	public static function byline(): string {
		/* translators: %s: author name */
		return sprintf( __( 'Made by %s', 'lingobridge' ), 'Mehmet Aksoy' );
	}

	/**
	 * The byline with the author's name linked to LINGOBRIDGE_AUTHOR_URL, escaped.
	 *
	 * @return string
	 */
	public static function byline_html(): string {
		$url  = self::author_url();
		$name = '' === $url
			? esc_html( 'Mehmet Aksoy' )
			: '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( 'Mehmet Aksoy' ) . '</a>';
		/* translators: %s: author name */
		return sprintf( esc_html__( 'Made by %s', 'lingobridge' ), $name );
	}

	/**
	 * Footer line on the plugin's own screens, in place of "Thank you for creating with WordPress".
	 *
	 * @param string $text Default footer text.
	 * @return string
	 */
	public static function footer_text( $text ): string {
		$url = self::url();
		if ( '' === $url ) {
			return (string) $text;
		}
		return sprintf(
			'<span class="lb-footer-credit">Lingobridge · %1$s · <a href="%2$s" target="_blank" rel="noopener noreferrer">%3$s</a></span>',
			self::byline_html(),
			esc_url( $url ),
			esc_html__( 'Support the project', 'lingobridge' ) . ' ♥'
		);
	}

	/**
	 * Print the card.
	 *
	 * @param string $variant Card layout: wide or side.
	 */
	public static function render( string $variant = 'wide' ): void {
		if ( ! self::visible( get_current_user_id() ) ) {
			return;
		}
		?>
		<aside class="lingobridge-donate lb-donate<?php echo 'side' === $variant ? ' lb-donate--side' : ''; ?>" id="lingobridge-donate" aria-label="<?php esc_attr_e( 'Support Lingobridge', 'lingobridge' ); ?>">
			<span class="lb-donate__art" aria-hidden="true">
				<?php Icons::tile( 'heart', 'rose' ); ?>
				<?php Icons::tile( 'language', 'lilac' ); ?>
				<?php Icons::tile( 'coffee', 'peach' ); ?>
			</span>
			<div class="lb-donate__text">
				<span class="lb-donate__eyebrow"><?php echo self::byline_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in byline_html(). ?></span>
				<strong><?php esc_html_e( 'This plugin is free and open source.', 'lingobridge' ); ?></strong>
				<span><?php esc_html_e( 'If it saved you time, you can support its development.', 'lingobridge' ); ?></span>
			</div>
			<div class="lb-donate__actions">
				<a class="lb-btn lb-btn--rose" href="<?php echo esc_url( self::url() ); ?>" target="_blank" rel="noopener noreferrer"><?php Icons::render( 'coffee' ); ?><span><?php esc_html_e( 'Support the project', 'lingobridge' ); ?></span></a>
				<button type="button" class="lb-btn lb-btn--quiet lingobridge-donate-dismiss"><?php esc_html_e( 'Don’t show again', 'lingobridge' ); ?></button>
			</div>
		</aside>
		<?php
	}
}
