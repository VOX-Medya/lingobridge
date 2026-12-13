<?php
/**
 * Creates or updates the translation of a navigation menu.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Writer;

use Lingobridge\Content\Context;
use Lingobridge\Providers\Request;
use Lingobridge\Text\Segment;
use Lingobridge\Translation\Pipeline;
use Lingobridge\Wpml\Wpml;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are stored in the job report and escaped where they are displayed.

/**
 * Rebuilds a menu in the target language: items point to translated pages and terms,
 * custom labels and custom links are translated, the hierarchy is kept. WPML then shows
 * the translated menu in the same theme location.
 */
final class MenuWriter {

	/**
	 * Pipeline.
	 *
	 * @var Pipeline
	 */
	private $pipeline;

	/**
	 * Constructor.
	 *
	 * @param Pipeline $pipeline Pipeline.
	 */
	public function __construct( Pipeline $pipeline ) {
		$this->pipeline = $pipeline;
	}

	/**
	 * Translate a menu.
	 *
	 * @param int     $menu_id Source menu (nav_menu term) id.
	 * @param Context $ctx     Context.
	 * @param Request $request Request.
	 * @return WriteResult
	 * @throws UnitFailed When translation is incomplete.
	 */
	public function translate( int $menu_id, Context $ctx, Request $request ): WriteResult {
		$menu = wp_get_nav_menu_object( $menu_id );
		if ( ! $menu ) {
			throw new UnitFailed( __( 'The source menu no longer exists.', 'lingobridge' ) );
		}

		$existing = Wpml::translation_id( $menu_id, 'nav_menu', $ctx->target );
		// Menus have no reliable sign of hand edits, so only "translate again" rebuilds an existing one.
		if ( $existing && 'overwrite' !== $ctx->option( 'existing', 'skip' ) ) {
			$removed = self::remove_stored_switcher_items( $existing );
			if ( $removed ) {
				/* translators: %d: number of menu items */
				return new WriteResult( WriteResult::DONE, $existing, sprintf( _n( 'The menu was kept; %d empty language switcher item was removed from it.', 'The menu was kept; %d empty language switcher items were removed from it.', $removed, 'lingobridge' ), $removed ) );
			}
			return new WriteResult( WriteResult::SKIPPED, $existing, __( 'A translation already exists.', 'lingobridge' ) );
		}

		$items = Wpml::in_language(
			$ctx->source,
			static function () use ( $menu_id ) {
				return wp_get_nav_menu_items( $menu_id, array( 'post_status' => 'publish' ) );
			}
		);
		$items = is_array( $items ) ? $items : array();
		// Keep stored items only. WPML adds its language switcher (and other plugins their own links) as
		// virtual items when a menu is read; saved as real items they render as empty links.
		$items = array_values(
			array_filter(
				$items,
				static function ( $item ): bool {
					return is_object( $item ) && is_numeric( $item->ID ?? '' ) && 'nav_menu_item' === get_post_type( (int) $item->ID );
				}
			)
		);

		$segments = array();
		foreach ( $items as $item ) {
			$raw = get_post( (int) $item->ID );
			if ( ! $raw ) {
				continue;
			}
			// A stored post_title means a custom label; empty means "use the page title".
			if ( '' !== trim( $raw->post_title ) ) {
				$segments[] = new Segment( 'menu:' . $item->ID . ':title', $raw->post_title, Segment::FORMAT_PLAIN, 'navigation menu label, keep it short' );
			}
			if ( '' !== trim( $raw->post_excerpt ) ) {
				$segments[] = new Segment( 'menu:' . $item->ID . ':attr', $raw->post_excerpt, Segment::FORMAT_PLAIN, 'menu link tooltip' );
			}
			if ( '' !== trim( $raw->post_content ) ) {
				$segments[] = new Segment( 'menu:' . $item->ID . ':desc', $raw->post_content, Segment::FORMAT_PLAIN, 'menu item description' );
			}
		}

		$result = $this->pipeline->translate( $segments, $request );
		if ( ! $result->ok() ) {
			throw new UnitFailed( $result->error_summary( array( 'menu' => __( 'Menu', 'lingobridge' ) ) ) );
		}
		$t = $result->translations;

		if ( $existing ) {
			$target_menu = $existing;
			foreach ( (array) wp_get_nav_menu_items( $target_menu, array( 'post_status' => 'any' ) ) as $old ) {
				wp_delete_post( (int) $old->ID, true );
			}
		} else {
			$name        = $menu->name . ' (' . strtoupper( $ctx->target ) . ')';
			$target_menu = 0;
			for ( $n = 1; $n <= 20 && ! $target_menu; $n++ ) {
				$label = $n > 1 ? $name . ' ' . $n : $name;
				$try   = Wpml::in_language(
					$ctx->target,
					static function () use ( $label ) {
						return wp_create_nav_menu( $label );
					}
				);
				if ( ! is_wp_error( $try ) ) {
					$target_menu = (int) $try;
				}
			}
			if ( ! $target_menu ) {
				throw new UnitFailed( __( 'The translated menu could not be created.', 'lingobridge' ) );
			}
			$target_term = get_term( $target_menu, 'nav_menu' );
			$source_term = get_term( $menu_id, 'nav_menu' );
			if ( $target_term instanceof \WP_Term && $source_term instanceof \WP_Term ) {
				Wpml::set_language( (int) $target_term->term_taxonomy_id, 'tax_nav_menu', Wpml::trid( (int) $source_term->term_taxonomy_id, 'tax_nav_menu' ), $ctx->target, $ctx->source );
			}
		}

		$map     = array();
		$missing = 0;
		foreach ( $items as $item ) {
			$id        = (int) $item->ID;
			$object_id = (int) $item->object_id;
			$url       = (string) $item->url;
			if ( 'post_type' === $item->type ) {
				$object_id = $ctx->map_post( $object_id );
			} elseif ( 'taxonomy' === $item->type ) {
				$object_id = $ctx->map_term( $object_id, (string) $item->object );
			} elseif ( 'custom' === $item->type ) {
				$url = $ctx->map_url( $url );
			}
			if ( in_array( $item->type, array( 'post_type', 'taxonomy' ), true ) && ! $object_id ) {
				++$missing;
				continue;
			}

			$parent = (int) $item->menu_item_parent;
			$new_id = wp_update_nav_menu_item(
				$target_menu,
				0,
				array(
					'menu-item-object-id'   => $object_id,
					'menu-item-object'      => (string) $item->object,
					'menu-item-type'        => (string) $item->type,
					'menu-item-title'       => $t[ 'menu:' . $id . ':title' ] ?? '',
					'menu-item-url'         => 'custom' === $item->type ? $url : '',
					'menu-item-description' => $t[ 'menu:' . $id . ':desc' ] ?? '',
					'menu-item-attr-title'  => $t[ 'menu:' . $id . ':attr' ] ?? '',
					'menu-item-target'      => (string) $item->target,
					'menu-item-classes'     => implode( ' ', array_filter( (array) $item->classes ) ),
					'menu-item-xfn'         => (string) $item->xfn,
					'menu-item-status'      => 'publish',
					'menu-item-position'    => (int) $item->menu_order,
					'menu-item-parent-id'   => $parent && isset( $map[ $parent ] ) ? $map[ $parent ] : 0,
				)
			);
			if ( is_wp_error( $new_id ) || ! $new_id ) {
				continue;
			}
			$map[ $id ] = (int) $new_id;
			Wpml::set_language( (int) $new_id, 'post_nav_menu_item', Wpml::trid( $id, 'post_nav_menu_item' ), $ctx->target, $ctx->source );

			// Copy custom item meta added by themes and mega-menu plugins.
			foreach ( (array) get_post_meta( $id ) as $key => $values ) {
				$key = (string) $key;
				if ( 0 === strpos( $key, '_menu_item_' ) || 0 === strpos( $key, '_edit_' ) ) {
					continue;
				}
				foreach ( (array) $values as $value ) {
					add_post_meta( (int) $new_id, $key, wp_slash( maybe_unserialize( $value ) ) );
				}
			}
		}

		$note = '';
		if ( $missing ) {
			/* translators: %d: number of menu items */
			$note = sprintf( _n( '%d menu item was left out because its page or category has no translation yet.', '%d menu items were left out because their pages or categories have no translation yet.', $missing, 'lingobridge' ), $missing );
		}
		return new WriteResult( WriteResult::DONE, $target_menu, $note );
	}

	/**
	 * Remove language switcher items saved into a menu by version 2.0.0-alpha.2 and older.
	 * WPML adds its switcher items when a menu is displayed and never stores them, so a stored one is always a broken copy.
	 *
	 * @param int $menu_id Translated menu id.
	 * @return int Number removed.
	 */
	public static function remove_stored_switcher_items( int $menu_id ): int {
		$removed = 0;
		$items   = get_objects_in_term( $menu_id, 'nav_menu' );
		foreach ( is_array( $items ) ? $items : array() as $item_id ) {
			if ( 'nav_menu_item' === get_post_type( (int) $item_id ) && 'wpml_ls_menu_item' === get_post_meta( (int) $item_id, '_menu_item_type', true ) && wp_delete_post( (int) $item_id, true ) ) {
				++$removed;
			}
		}
		return $removed;
	}
}
