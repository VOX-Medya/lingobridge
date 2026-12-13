<?php
/**
 * Elementor page data.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Content\Adapters;

use Lingobridge\Content\Context;
use Lingobridge\Content\HtmlField;
use Lingobridge\Content\Media;
use Lingobridge\Content\PostAdapter;
use Lingobridge\Text\Segment;

defined( 'ABSPATH' ) || exit;

/**
 * Translates widget texts inside _elementor_data, keeps every other setting, maps template ids.
 */
final class ElementorAdapter implements PostAdapter {

	/**
	 * Widget text fields. Path syntax: "settings.key", "settings.list[].field", ":html" suffix for rich text.
	 * An empty list skips the widget.
	 *
	 * @return array<string,string[]>
	 */
	public static function registry(): array {
		$registry = array(
			'heading'              => array( 'settings.title:html' ),
			'text-editor'          => array( 'settings.editor:html' ),
			'button'               => array( 'settings.text' ),
			'image'                => array( 'settings.caption' ),
			'html'                 => array( 'settings.html:html' ),
			'icon-box'             => array( 'settings.title_text', 'settings.description_text:html' ),
			'image-box'            => array( 'settings.title_text', 'settings.description_text:html' ),
			'testimonial'          => array( 'settings.testimonial_content:html', 'settings.testimonial_name', 'settings.testimonial_job' ),
			'alert'                => array( 'settings.alert_title', 'settings.alert_description:html' ),
			'text-path'            => array( 'settings.text' ),
			'counter'              => array( 'settings.title', 'settings.prefix', 'settings.suffix' ),
			'divider'              => array( 'settings.text' ),
			'progress'             => array( 'settings.title', 'settings.inner_text' ),
			'progress-bar'         => array( 'settings.title' ),
			'blockquote'           => array( 'settings.blockquote_content:html', 'settings.author_name', 'settings.tweet_button_label' ),
			'star-rating'          => array( 'settings.title' ),
			'call-to-action'       => array( 'settings.title', 'settings.description:html', 'settings.button', 'settings.ribbon_title' ),
			'flip-box'             => array( 'settings.title_text_a', 'settings.description_text_a:html', 'settings.title_text_b', 'settings.description_text_b:html', 'settings.button_text' ),
			'price-table'          => array( 'settings.heading', 'settings.sub_heading', 'settings.period', 'settings.features_list[].item_text', 'settings.footer_additional_info:html', 'settings.button_text', 'settings.ribbon_title' ),
			'price-list'           => array( 'settings.price_list[].title', 'settings.price_list[].item_description:html' ),
			'icon-list'            => array( 'settings.icon_list[].text' ),
			'accordion'            => array( 'settings.tabs[].tab_title', 'settings.tabs[].tab_content:html' ),
			'toggle'               => array( 'settings.tabs[].tab_title', 'settings.tabs[].tab_content:html' ),
			'tabs'                 => array( 'settings.tabs[].tab_title', 'settings.tabs[].tab_content:html' ),
			'nested-tabs'          => array( 'settings.tabs[].tab_title' ),
			'nested-accordion'     => array( 'settings.items[].item_title' ),
			'slides'               => array( 'settings.slides[].heading', 'settings.slides[].description:html', 'settings.slides[].button_text' ),
			'countdown'            => array( 'settings.label_days', 'settings.label_hours', 'settings.label_minutes', 'settings.label_seconds', 'settings.message_after_expire:html' ),
			'animated-headline'    => array( 'settings.before_text', 'settings.highlighted_text', 'settings.rotating_text', 'settings.after_text' ),
			'review'               => array( 'settings.review_content:html', 'settings.review_author' ),
			'reviews'              => array( 'settings.slides[].content:html', 'settings.slides[].name', 'settings.slides[].title' ),
			'testimonial-carousel' => array( 'settings.slides[].content:html', 'settings.slides[].name', 'settings.slides[].title' ),
			'hotspot'              => array( 'settings.hotspot[].hotspot_label', 'settings.hotspot[].hotspot_tooltip_content:html' ),
			'form'                 => array( 'settings.form_name', 'settings.button_text', 'settings.success_message', 'settings.error_message', 'settings.required_field_message', 'settings.invalid_message', 'settings.step_next_label', 'settings.step_previous_label', 'settings.form_fields[].field_label', 'settings.form_fields[].placeholder', 'settings.form_fields[].acceptance_text:html', 'settings.form_fields[].field_options', 'settings.form_fields[].previous_button', 'settings.form_fields[].next_button' ),
			'login'                => array( 'settings.button_text', 'settings.user_label', 'settings.user_placeholder', 'settings.password_label', 'settings.password_placeholder' ),
			'search-form'          => array( 'settings.placeholder', 'settings.button_text' ),
			'author-box'           => array( 'settings.author_name', 'settings.author_bio:html', 'settings.link_text' ),
			'posts'                => array( 'settings.classic_read_more_text', 'settings.cards_read_more_text', 'settings.pagination_prev_label', 'settings.pagination_next_label', 'settings.nothing_found_message' ),
			'archive-posts'        => array( 'settings.archive_classic_read_more_text', 'settings.archive_cards_read_more_text', 'settings.nothing_found_message' ),
			'table-of-contents'    => array( 'settings.title' ),
			'share-buttons'        => array(),
			'theme-post-title'     => array(),
			'theme-post-content'   => array(),
			'theme-post-excerpt'   => array(),
			'theme-site-title'     => array(),
			'theme-site-logo'      => array(),
			'post-info'            => array(),
			'post-navigation'      => array( 'settings.prev_label', 'settings.next_label' ),
			'breadcrumbs'          => array(),
			'nav-menu'             => array(),
			'sitemap'              => array(),
			'spacer'               => array(),
			'google_maps'          => array(),
			'shortcode'            => array(),
			'video'                => array(),
			'audio'                => array(),
			'image-gallery'        => array(),
			'image-carousel'       => array(),
			'gallery'              => array(),
			'lottie'               => array(),
			'icon'                 => array(),
			'social-icons'         => array(),
			'menu-anchor'          => array(),
			'sidebar'              => array(),
			'template'             => array(),
			'global'               => array(),
		);

		/**
		 * Filters the Elementor widget text map. Add your own widgets here.
		 *
		 * @param array<string,string[]> $registry Map of widgetType => field paths.
		 */
		return (array) apply_filters( 'lingobridge_elementor_widgets', $registry );
	}

	/**
	 * Fields tried for widgets missing from the registry.
	 *
	 * @var string[]
	 */
	private const GENERIC_FIELDS = array( 'settings.title', 'settings.title_text', 'settings.heading', 'settings.sub_heading', 'settings.subtitle', 'settings.description:html', 'settings.description_text:html', 'settings.text', 'settings.content:html', 'settings.editor:html', 'settings.button_text', 'settings.btn_text', 'settings.label' );

	/**
	 * Decoded source data cache.
	 *
	 * @var array<int,array|null>
	 */
	private $cache = array();

	/**
	 * {@inheritDoc}
	 */
	public function key(): string {
		return 'elementor';
	}

	/**
	 * {@inheritDoc}
	 */
	public function label(): string {
		return 'Elementor';
	}

	/**
	 * {@inheritDoc}
	 */
	public function applies( \WP_Post $source ): bool {
		return 'builder' === get_post_meta( $source->ID, '_elementor_edit_mode', true ) && null !== $this->data( $source->ID );
	}

	/**
	 * Decoded _elementor_data.
	 *
	 * @param int $post_id Post id.
	 * @return array|null
	 */
	private function data( int $post_id ): ?array {
		if ( ! array_key_exists( $post_id, $this->cache ) ) {
			$raw = get_post_meta( $post_id, '_elementor_data', true );
			if ( is_string( $raw ) && '' !== $raw ) {
				$decoded = json_decode( $raw, true );
				$raw     = is_array( $decoded ) ? $decoded : null;
			}
			$this->cache[ $post_id ] = is_array( $raw ) ? $raw : null;
		}
		return $this->cache[ $post_id ];
	}

	/**
	 * {@inheritDoc}
	 */
	public function extract( \WP_Post $source, Context $ctx ): array {
		$data = $this->data( $source->ID );
		if ( null === $data ) {
			return array();
		}
		$segments = array();
		foreach ( self::collect( $data ) as $n => $item ) {
			$format = $item['html'] ? Segment::FORMAT_HTML : Segment::FORMAT_PLAIN;
			$id     = 'elementor:' . $n;
			if ( $item['html'] ) {
				foreach ( HtmlField::segments( $id, $item['text'], 'Elementor ' . $item['widget'] ) as $s ) {
					$segments[] = $s;
				}
			} else {
				$segments[] = new Segment( $id . '#0', $item['text'], $format, 'Elementor ' . $item['widget'] );
			}
		}
		return $segments;
	}

	/**
	 * {@inheritDoc}
	 */
	public function apply( \WP_Post $source, int $target_id, array $translations, Context $ctx ): void {
		$data = $this->data( $source->ID );
		if ( null === $data ) {
			return;
		}
		$items = self::collect( $data );
		foreach ( $items as $n => $item ) {
			$text = HtmlField::join( 'elementor:' . $n, $translations, $item['html'] ? $item['text'] : '' );
			if ( null !== $text ) {
				$data = self::set_path( $data, $item['path'], $text );
			}
		}
		$data    = Media::map_elementor( $this->map_ids( $data, $ctx ), $ctx );
		$unknown = self::unknown_widgets( $data );
		if ( $unknown ) {
			/* translators: %s: list of widget names */
			$ctx->notes[] = sprintf( __( 'Check the texts of these Elementor widgets, they are not in our list: %s.', 'lingobridge' ), implode( ', ', array_slice( $unknown, 0, 8 ) ) );
		}

		update_post_meta( $target_id, '_elementor_data', wp_slash( (string) wp_json_encode( $data ) ) );
		update_post_meta( $target_id, '_elementor_edit_mode', 'builder' );
		foreach ( array( '_elementor_template_type', '_elementor_version', '_elementor_pro_version', '_elementor_page_settings', '_elementor_conditions' ) as $key ) {
			$value = get_post_meta( $source->ID, $key, true );
			if ( '' !== $value && null !== $value ) {
				update_post_meta( $target_id, $key, wp_slash( $value ) );
			}
		}
		// Generated CSS belongs to the source; Elementor rebuilds it for the translation.
		delete_post_meta( $target_id, '_elementor_css' );
		delete_post_meta( $target_id, '_elementor_element_cache' );
		delete_post_meta( $target_id, '_elementor_page_assets' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function owned_meta_keys( \WP_Post $source ): array {
		return array( '_elementor_data', '_elementor_css', '_elementor_element_cache', '_elementor_page_assets', '_elementor_screenshot', '_elementor_screenshot_failed' );
	}

	/**
	 * Walk the element tree and collect translatable strings.
	 *
	 * @param array      $elements Elements.
	 * @param array<int> $prefix   Path prefix.
	 * @return array<int,array{path:array,text:string,html:bool,widget:string}>
	 */
	public static function collect( array $elements, array $prefix = array() ): array {
		$out      = array();
		$registry = self::registry();
		foreach ( $elements as $idx => $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			$path   = array_merge( $prefix, array( $idx ) );
			$widget = (string) ( $element['widgetType'] ?? '' );
			if ( '' !== $widget ) {
				$fields = array_key_exists( $widget, $registry ) ? $registry[ $widget ] : self::GENERIC_FIELDS;
				// Elementor 4 ("atomic") elements wrap every value with its type.
				foreach ( self::atomic( is_array( $element['settings'] ?? null ) ? $element['settings'] : array(), array_merge( $path, array( 'settings' ) ) ) as $hit ) {
					$out[] = $hit + array(
						'html'   => true,
						'widget' => $widget,
					);
				}
				foreach ( $fields as $field ) {
					$html = ':html' === substr( $field, -5 );
					$spec = $html ? substr( $field, 0, -5 ) : $field;
					foreach ( self::resolve( $element, explode( '.', $spec ), $path ) as $hit ) {
						$out[] = array(
							'path'   => $hit['path'],
							'text'   => $hit['text'],
							'html'   => $html,
							'widget' => $widget,
						);
					}
				}
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				foreach ( self::collect( $element['elements'], array_merge( $path, array( 'elements' ) ) ) as $child ) {
					$out[] = $child;
				}
			}
		}
		return $out;
	}

	/**
	 * Texts of an Elementor 4 element: values typed as HTML, wherever they are nested.
	 *
	 * @param array $node Settings or part of them.
	 * @param array $path Path so far.
	 * @return array<int,array{path:array,text:string}>
	 */
	private static function atomic( array $node, array $path ): array {
		$out  = array();
		$type = $node['$$type'] ?? null;
		if ( is_string( $type ) && preg_match( '/^(?:escaped-html|html(?:-v\d+)?)$/', $type ) && array_key_exists( 'value', $node ) ) {
			$value = $node['value'];
			$at    = array_merge( $path, array( 'value' ) );
			// Newer versions nest the text once more under "content", next to its parsed children.
			while ( is_array( $value ) && array_key_exists( 'content', $value ) ) {
				$value = $value['content'];
				$at[]  = 'content';
				if ( is_array( $value ) && array_key_exists( 'value', $value ) ) {
					$value = $value['value'];
					$at[]  = 'value';
				}
			}
			if ( is_string( $value ) && Segment::is_translatable( $value ) ) {
				$out[] = array(
					'path' => $at,
					'text' => $value,
				);
			}
			return $out;
		}
		foreach ( $node as $key => $child ) {
			if ( is_array( $child ) ) {
				foreach ( self::atomic( $child, array_merge( $path, array( $key ) ) ) as $hit ) {
					$out[] = $hit;
				}
			}
		}
		return $out;
	}

	/**
	 * Widgets that are not in the registry. Only their usual text fields are translated, so the
	 * report asks for a second look.
	 *
	 * @param array $elements Elements.
	 * @return string[]
	 */
	public static function unknown_widgets( array $elements ): array {
		$out      = array();
		$registry = self::registry();
		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			$widget = (string) ( $element['widgetType'] ?? '' );
			if ( '' !== $widget && ! array_key_exists( $widget, $registry ) && 0 !== strpos( $widget, 'e-' ) ) {
				$out[ $widget ] = $widget;
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$out = array_merge( $out, self::unknown_widgets( $element['elements'] ) );
			}
		}
		return array_values( array_unique( $out ) );
	}

	/**
	 * Resolve a field path within an element.
	 *
	 * @param array    $node     Node.
	 * @param string[] $segments Path segments.
	 * @param array    $path     Path so far.
	 * @return array<int,array{path:array,text:string}>
	 */
	private static function resolve( array $node, array $segments, array $path ): array {
		$segment = array_shift( $segments );
		if ( null === $segment ) {
			return array();
		}
		$iterate = '[]' === substr( $segment, -2 );
		$segment = $iterate ? substr( $segment, 0, -2 ) : $segment;
		if ( ! array_key_exists( $segment, $node ) ) {
			return array();
		}
		$path[] = $segment;
		$value  = $node[ $segment ];

		if ( $iterate ) {
			if ( ! is_array( $value ) ) {
				return array();
			}
			$out = array();
			foreach ( $value as $i => $row ) {
				if ( is_array( $row ) ) {
					foreach ( self::resolve( $row, $segments, array_merge( $path, array( $i ) ) ) as $hit ) {
						$out[] = $hit;
					}
				}
			}
			return $out;
		}
		if ( empty( $segments ) ) {
			return ( is_string( $value ) && Segment::is_translatable( $value ) ) ? array(
				array(
					'path' => $path,
					'text' => $value,
				),
			) : array();
		}
		return is_array( $value ) ? self::resolve( $value, $segments, $path ) : array();
	}

	/**
	 * Set a value at a path.
	 *
	 * @param array  $data  Data.
	 * @param array  $path  Path.
	 * @param string $value Value.
	 * @return array
	 */
	public static function set_path( array $data, array $path, string $value ): array {
		$key = array_shift( $path );
		if ( null === $key ) {
			return $data;
		}
		if ( empty( $path ) ) {
			$data[ $key ] = $value;
			return $data;
		}
		$data[ $key ] = self::set_path( is_array( $data[ $key ] ?? null ) ? $data[ $key ] : array(), $path, $value );
		return $data;
	}

	/**
	 * Point template and global widget references to their translations.
	 *
	 * @param array   $elements Elements.
	 * @param Context $ctx      Context.
	 * @return array
	 */
	private function map_ids( array $elements, Context $ctx ): array {
		foreach ( $elements as $i => $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			if ( isset( $element['templateID'] ) && is_numeric( $element['templateID'] ) ) {
				$elements[ $i ]['templateID'] = $ctx->map_post( (int) $element['templateID'], (int) $element['templateID'] );
			}
			if ( isset( $element['settings']['template_id'] ) && is_numeric( $element['settings']['template_id'] ) ) {
				$elements[ $i ]['settings']['template_id'] = (string) $ctx->map_post( (int) $element['settings']['template_id'], (int) $element['settings']['template_id'] );
			}
			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				$elements[ $i ]['elements'] = $this->map_ids( $element['elements'], $ctx );
			}
		}
		return $elements;
	}
}
