<?php
/**
 * Contact Form 7 forms with Contact Form 7 Multilingual.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Content\Adapters;

use Lingobridge\Content\Context;
use Lingobridge\Content\HtmlField;
use Lingobridge\Content\PostAdapter;
use Lingobridge\Text\Segment;

defined( 'ABSPATH' ) || exit;

/**
 * Translates a form's labels, button texts, messages and the subject and body of its emails.
 * Form tags such as [text* your-name] and mail tags such as [your-name] stay as they are; recipients,
 * senders and headers are copied unchanged.
 */
final class Cf7Adapter implements PostAdapter {

	const TAGS = '/\[[^\[\]]*\]/';

	/**
	 * Adapter key.
	 *
	 * @return string
	 */
	public function key(): string {
		return 'cf7';
	}

	/**
	 * Label for error messages.
	 *
	 * @return string
	 */
	public function label(): string {
		return __( 'Form', 'lingobridge' );
	}

	/**
	 * Whether this is a Contact Form 7 form.
	 *
	 * @param \WP_Post $source Source post.
	 * @return bool
	 */
	public function applies( \WP_Post $source ): bool {
		return 'wpcf7_contact_form' === $source->post_type;
	}

	/**
	 * Quoted texts visitors see inside form tags: the label of a submit button, and the value of a
	 * field that has the "placeholder" option. Returned as tag number => quote number => text.
	 *
	 * @param string $form Form template.
	 * @return array<int,array<int,string>>
	 */
	public static function quoted( string $form ): array {
		$out = array();
		preg_match_all( self::TAGS, $form, $tags );
		foreach ( $tags[0] as $n => $tag ) {
			preg_match_all( '/"[^"]*"|[^\s"\[\]]+/', $tag, $tokens );
			$tokens = $tokens[0];
			$type   = (string) ( $tokens[0] ?? '' );
			$quotes = array_values( array_filter( $tokens, static fn( string $t ): bool => '"' === $t[0] ) );
			$bare   = array_filter( $tokens, static fn( string $t ): bool => '"' !== $t[0] );
			if ( ! $quotes ) {
				continue;
			}
			if ( 'submit' === $type ) {
				$out[ $n ][ count( $quotes ) - 1 ] = trim( (string) end( $quotes ), '"' );
			} elseif ( in_array( 'placeholder', $bare, true ) || in_array( 'watermark', $bare, true ) ) {
				$out[ $n ][0] = trim( $quotes[0], '"' );
			}
		}
		return array_filter( array_map( static fn( array $q ): array => array_filter( $q, array( Segment::class, 'is_translatable' ) ), $out ) );
	}

	/**
	 * Texts of a form (or its translation) for change detection.
	 *
	 * @param int $post_id Form id.
	 * @return string[]
	 */
	public static function texts( int $post_id ): array {
		if ( 'wpcf7_contact_form' !== get_post_type( $post_id ) ) {
			return array();
		}
		$out = array();
		foreach ( array( '_messages', '_mail', '_mail_2' ) as $key ) {
			$value = get_post_meta( $post_id, $key, true );
			if ( is_array( $value ) ) {
				$value = '_messages' === $key ? $value : array_intersect_key( $value, array_flip( array( 'subject', 'body' ) ) );
				$out[] = $key . '=' . wp_json_encode( $value, JSON_UNESCAPED_UNICODE );
			}
		}
		return $out;
	}

	/**
	 * Segments.
	 *
	 * @param \WP_Post $source Source post.
	 * @param Context  $ctx    Context.
	 * @return Segment[]
	 */
	public function extract( \WP_Post $source, Context $ctx ): array {
		$segments = array();
		$form     = (string) get_post_meta( $source->ID, '_form', true );
		if ( Segment::is_translatable( (string) preg_replace( self::TAGS, '', $form ) ) ) {
			$segments[] = new Segment( 'cf7:form', $form, HtmlField::guess_format( $form ), 'contact form template: translate the labels, keep every [tag] exactly', 0, array( self::TAGS ) );
		}
		foreach ( self::quoted( $form ) as $n => $quotes ) {
			foreach ( $quotes as $q => $text ) {
				$segments[] = new Segment( 'cf7:quoted:' . $n . ':' . $q, $text, Segment::FORMAT_PLAIN, 'button label or placeholder of a contact form' );
			}
		}
		foreach ( (array) get_post_meta( $source->ID, '_messages', true ) as $key => $text ) {
			if ( is_string( $text ) && Segment::is_translatable( $text ) ) {
				$segments[] = new Segment( 'cf7:message:' . $key, $text, Segment::FORMAT_PLAIN, 'message a contact form shows to the visitor', 0, array( self::TAGS ) );
			}
		}
		foreach ( array( '_mail', '_mail_2' ) as $mail ) {
			$data = get_post_meta( $source->ID, $mail, true );
			if ( ! is_array( $data ) || ( '_mail_2' === $mail && empty( $data['active'] ) ) ) {
				continue;
			}
			foreach ( array( 'subject', 'body' ) as $part ) {
				$text = (string) ( $data[ $part ] ?? '' );
				if ( Segment::is_translatable( (string) preg_replace( self::TAGS, '', $text ) ) ) {
					$format     = 'body' === $part && ! empty( $data['use_html'] ) ? Segment::FORMAT_HTML : Segment::FORMAT_PLAIN;
					$segments[] = new Segment( 'cf7:' . $mail . ':' . $part, $text, $format, 'email ' . $part . ' sent by a contact form: keep every [tag] exactly', 0, array( self::TAGS ) );
				}
			}
		}
		return $segments;
	}

	/**
	 * Write the translated form.
	 *
	 * @param \WP_Post             $source       Source post.
	 * @param int                  $target_id    Translated form.
	 * @param array<string,string> $translations Translations.
	 * @param Context              $ctx          Context.
	 * @return void
	 */
	public function apply( \WP_Post $source, int $target_id, array $translations, Context $ctx ): void {
		$form = (string) ( $translations['cf7:form'] ?? get_post_meta( $source->ID, '_form', true ) );
		// Form tags were protected, so each tag of the source is still in the translated template as it
		// was; replace each one whose label was translated. Tags are matched by their text, not their
		// position, because a translation may itself contain brackets.
		$source_form = (string) get_post_meta( $source->ID, '_form', true );
		preg_match_all( self::TAGS, $source_form, $tags );
		$swap = array();
		foreach ( self::quoted( $source_form ) as $n => $quotes ) {
			$q   = -1;
			$tag = (string) $tags[0][ $n ];
			$new = (string) preg_replace_callback(
				'/"[^"]*"/',
				static function ( array $quote ) use ( &$q, $n, $quotes, $translations ): string {
					++$q;
					$text = isset( $quotes[ $q ] ) ? ( $translations[ 'cf7:quoted:' . $n . ':' . $q ] ?? null ) : null;
					return null === $text ? $quote[0] : '"' . str_replace( array( '"', '[', ']' ), '', $text ) . '"';
				},
				$tag
			);
			if ( $new !== $tag ) {
				$swap[ $tag ] = $new;
			}
		}
		$form = strtr( $form, $swap );
		update_post_meta( $target_id, '_form', wp_slash( $form ) );

		$messages = get_post_meta( $source->ID, '_messages', true );
		if ( is_array( $messages ) ) {
			foreach ( $messages as $key => $text ) {
				$messages[ $key ] = $translations[ 'cf7:message:' . $key ] ?? $text;
			}
			update_post_meta( $target_id, '_messages', wp_slash( $messages ) );
		}
		foreach ( array( '_mail', '_mail_2' ) as $mail ) {
			$data = get_post_meta( $source->ID, $mail, true );
			if ( ! is_array( $data ) ) {
				continue;
			}
			foreach ( array( 'subject', 'body' ) as $part ) {
				if ( isset( $translations[ 'cf7:' . $mail . ':' . $part ] ) ) {
					$data[ $part ] = $translations[ 'cf7:' . $mail . ':' . $part ];
				}
			}
			update_post_meta( $target_id, $mail, wp_slash( $data ) );
		}
	}

	/**
	 * Meta keys this adapter writes itself.
	 *
	 * @param \WP_Post $source Source post.
	 * @return string[]
	 */
	public function owned_meta_keys( \WP_Post $source ): array {
		return array( '_form', '_messages', '_mail', '_mail_2' );
	}
}
