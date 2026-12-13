<?php
/**
 * Masks, batches, translates, validates and restores segments.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Translation;

use Lingobridge\Providers\ProviderError;
use Lingobridge\Providers\ProviderInterface;
use Lingobridge\Providers\Request;
use Lingobridge\Text\Masker;
use Lingobridge\Text\MaskException;
use Lingobridge\Text\Segment;
use Lingobridge\Wpml\Wpml;

defined( 'ABSPATH' ) || exit;

/**
 * The translation pipeline. It never returns source text in place of a translation:
 * a segment either comes back translated and structurally valid, or it is reported as failed.
 */
final class Pipeline {

	/**
	 * Provider.
	 *
	 * @var ProviderInterface
	 */
	private $provider;

	/**
	 * Memory.
	 *
	 * @var MemoryStore
	 */
	private $memory;

	/**
	 * Words never translated.
	 *
	 * @var string[]
	 */
	private $protected_terms;

	/**
	 * Number of provider calls made (for reports and tests).
	 *
	 * @var int
	 */
	public $calls = 0;

	/**
	 * Characters sent to the provider.
	 *
	 * @var int
	 */
	public $chars_sent = 0;

	/**
	 * Called after every answer of the service, so a long text does not look like a dead process.
	 *
	 * @var callable|null
	 */
	public $on_progress = null;

	/**
	 * Constructor.
	 *
	 * @param ProviderInterface $provider        Provider.
	 * @param MemoryStore       $memory          Memory.
	 * @param string[]          $protected_terms Protected terms.
	 */
	public function __construct( ProviderInterface $provider, MemoryStore $memory, array $protected_terms = array() ) {
		$this->provider        = $provider;
		$this->memory          = $memory;
		$this->protected_terms = $protected_terms;
	}

	/**
	 * Translate one short plain text between two languages, for example a title for an English slug.
	 *
	 * @param string $text   Text.
	 * @param string $source Source language code.
	 * @param string $target Target language code.
	 * @return string The translation, or the text itself when the service gave none.
	 * @throws ProviderError When the provider fails.
	 */
	public function translate_one( string $text, string $source, string $target ): string {
		$request = new Request( $source, $target, Wpml::language_name( $source ), Wpml::language_name( $target ) );
		$result  = $this->translate( array( new Segment( 'one', $text, Segment::FORMAT_PLAIN, 'page title, used for a URL slug' ) ), $request );
		return (string) ( $result->translations['one'] ?? $text );
	}

	/**
	 * Translate segments.
	 *
	 * @param Segment[] $segments Segments; ids must be unique.
	 * @param Request   $request  Languages and context.
	 * @return PipelineResult
	 * @throws ProviderError When the provider fails in a way that affects the whole job (auth, quota, retryable).
	 */
	public function translate( array $segments, Request $request ): PipelineResult {
		$result = new PipelineResult();
		$masked = array();

		foreach ( $segments as $segment ) {
			if ( ! Segment::is_translatable( $segment->text ) ) {
				$result->translations[ $segment->id ] = $segment->text;
				continue;
			}
			$m = Masker::mask( $segment->text, $segment->format, $segment->protect, $this->protected_terms );
			if ( ! Masker::has_translatable_text( $m['text'] ) ) {
				$result->translations[ $segment->id ] = $segment->text;
				continue;
			}
			$m['segment']           = $segment;
			$m['key']               = Memory::key( $m['text'], $request->source, $request->target, $segment->format, $request->formality );
			$masked[ $segment->id ] = $m;
		}

		// Translation memory.
		$hits = $this->memory->find( array_column( $masked, 'key' ) );
		foreach ( $masked as $id => $m ) {
			if ( isset( $hits[ $m['key'] ] ) ) {
				try {
					$result->translations[ $id ] = Masker::unmask( $hits[ $m['key'] ], $m['map'], $m['lead'], $m['trail'], $m['text'] );
					++$result->memory_hits;
					unset( $masked[ $id ] );
				} catch ( MaskException $e ) {
					// Stale memory entry; translate again.
					unset( $hits[ $m['key'] ] );
				}
			}
		}

		// The same masked text appears often (buttons, repeated headings): translate it once.
		$by_key = array();
		foreach ( $masked as $id => $m ) {
			$by_key[ $m['key'] ][] = $id;
		}

		$queue = array();
		foreach ( $by_key as $key => $ids ) {
			$queue[ $key ] = $masked[ $ids[0] ];
		}

		foreach ( $this->batches( $queue ) as $batch ) {
			$this->run_batch( $batch, $request, $result, $by_key, $masked );
		}

		return $result;
	}

	/**
	 * Group queued items into provider-sized batches.
	 *
	 * @param array<string,array<string,mixed>> $queue Items keyed by memory key.
	 * @return array<int,array<string,array<string,mixed>>>
	 */
	private function batches( array $queue ): array {
		$batches   = array();
		$current   = array();
		$chars     = 0;
		$max_chars = $this->provider->max_batch_chars();
		$max_items = $this->provider->max_batch_items();
		foreach ( $queue as $key => $item ) {
			$len = strlen( $item['text'] );
			if ( $current && ( $chars + $len > $max_chars || count( $current ) >= $max_items ) ) {
				$batches[] = $current;
				$current   = array();
				$chars     = 0;
			}
			$current[ $key ] = $item;
			$chars          += $len;
		}
		if ( $current ) {
			$batches[] = $current;
		}
		return $batches;
	}

	/**
	 * Translate one batch, splitting it when the answer is cut off or partly invalid.
	 *
	 * @param array<string,array<string,mixed>> $batch   Items keyed by memory key.
	 * @param Request                           $request Request.
	 * @param PipelineResult                    $result  Result being filled.
	 * @param array<string,string[]>            $by_key  Segment ids per memory key.
	 * @param array<string,array<string,mixed>> $masked  Masked items by segment id.
	 * @param int                               $depth   Recursion depth.
	 * @throws ProviderError On job-level failure.
	 */
	private function run_batch( array $batch, Request $request, PipelineResult $result, array $by_key, array $masked, int $depth = 0 ): void {
		$items = array();
		foreach ( $batch as $key => $m ) {
			/** Segment for this item. @var Segment $segment */
			$segment           = $m['segment'];
			$items[ $key ]     = array(
				'text'       => $m['text'],
				'context'    => $segment->context,
				'max_length' => $segment->max_length,
				'format'     => $segment->format,
			);
			$this->chars_sent += strlen( $m['text'] );
		}

		try {
			++$this->calls;
			$answer = $this->provider->translate( $items, $request );
			if ( null !== $this->on_progress ) {
				call_user_func( $this->on_progress );
			}
		} catch ( ProviderError $e ) {
			if ( in_array( $e->kind, array( ProviderError::TRUNCATED, ProviderError::INVALID_RESPONSE ), true ) ) {
				if ( count( $batch ) > 1 && $depth < 6 ) {
					foreach ( $this->halves( $batch ) as $half ) {
						$this->run_batch( $half, $request, $result, $by_key, $masked, $depth + 1 );
					}
					return;
				}
				foreach ( $batch as $key => $m ) {
					foreach ( $by_key[ $key ] as $sid ) {
						$result->errors[ $sid ] = ProviderError::TRUNCATED === $e->kind
							? __( 'The text is too long for the answer limit of this model. Choose a model with a larger output limit.', 'lingobridge' )
							: __( 'The service returned an unreadable answer.', 'lingobridge' ) . ' (' . $e->getMessage() . ')';
					}
				}
				return;
			}
			if ( ProviderError::BAD_REQUEST === $e->kind ) {
				foreach ( $batch as $key => $m ) {
					foreach ( $by_key[ $key ] as $sid ) {
						$result->errors[ $sid ] = $e->getMessage();
					}
				}
				return;
			}
			throw $e;
		}

		$retry = array();
		foreach ( $batch as $key => $m ) {
			$text  = isset( $answer[ $key ] ) && is_string( $answer[ $key ] ) ? $answer[ $key ] : '';
			$error = '';
			$done  = array();
			if ( '' === trim( $text ) ) {
				$error = __( 'The translation came back empty.', 'lingobridge' );
			} else {
				try {
					// Segments with the same masked text can hide different links, classes or images behind
					// the same placeholders, so each one is restored with its own map and whitespace.
					foreach ( $by_key[ $key ] as $sid ) {
						$own          = $masked[ $sid ];
						$done[ $sid ] = Masker::unmask( $text, $own['map'], $own['lead'], $own['trail'], $own['text'] );
					}
				} catch ( MaskException $e ) {
					$error = $e->getMessage();
				}
			}

			if ( '' === $error ) {
				foreach ( $done as $sid => $final ) {
					$result->translations[ $sid ] = $final;
				}
				$this->memory->save( $key, $request->source, $request->target, $m['text'], $text, $this->provider->id() );
				continue;
			}

			$retry[ $key ]               = $m;
			$retry[ $key ]['last_error'] = $error;
		}

		if ( $retry ) {
			if ( count( $batch ) > 1 && $depth < 6 ) {
				// Try failed items again on their own; a smaller request is usually answered correctly.
				foreach ( $retry as $key => $m ) {
					$this->run_batch( array( $key => $m ), $request, $result, $by_key, $masked, $depth + 1 );
				}
				return;
			}
			foreach ( $retry as $key => $m ) {
				foreach ( $by_key[ $key ] as $sid ) {
					$result->errors[ $sid ] = (string) $m['last_error'];
				}
			}
		}
	}

	/**
	 * Split a batch in two.
	 *
	 * @param array<string,mixed> $batch Batch.
	 * @return array<int,array<string,mixed>>
	 */
	private function halves( array $batch ): array {
		$size = (int) ceil( count( $batch ) / 2 );
		return array(
			array_slice( $batch, 0, $size, true ),
			array_slice( $batch, $size, null, true ),
		);
	}
}
