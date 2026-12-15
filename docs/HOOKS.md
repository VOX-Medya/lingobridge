# Hooks reference

All hooks are prefixed `lingobridge_`. Put examples in a small plugin or a must-use plugin, not in Lingobridge itself, so updates keep them.

## Filters

### `lingobridge_post_adapters`

Adapters extract translatable segments from a post and write the translations back. Add one for a page builder, SEO or field plugin that Lingobridge does not know.

```php
apply_filters( 'lingobridge_post_adapters', Lingobridge\Content\PostAdapter[] $adapters );
```

An adapter implements `Lingobridge\Content\PostAdapter`:

| Method | Returns |
| --- | --- |
| `key(): string` | Unique key; every segment id must start with `key() . ':'`. |
| `label(): string` | Name shown in reports. |
| `applies( WP_Post $source ): bool` | Whether the post uses this plugin. |
| `extract( WP_Post $source, Context $ctx ): Segment[]` | Texts to translate. |
| `apply( WP_Post $source, int $target_id, array $translations, Context $ctx ): void` | Write translations (keyed by segment id) to the target post. |
| `owned_meta_keys( WP_Post $source ): string[]` | Meta keys the adapter writes itself, so they are not copied. |

```php
use Lingobridge\Content\Context;
use Lingobridge\Content\PostAdapter;
use Lingobridge\Text\Segment;

final class My_Subtitle_Adapter implements PostAdapter {
	public function key(): string { return 'subtitle'; }
	public function label(): string { return 'Subtitle'; }
	public function applies( WP_Post $source ): bool { return '' !== (string) get_post_meta( $source->ID, '_my_subtitle', true ); }
	public function extract( WP_Post $source, Context $ctx ): array {
		return array( new Segment( 'subtitle:text', (string) get_post_meta( $source->ID, '_my_subtitle', true ), Segment::FORMAT_PLAIN, 'Page subtitle' ) );
	}
	public function apply( WP_Post $source, int $target_id, array $translations, Context $ctx ): void {
		if ( isset( $translations['subtitle:text'] ) ) {
			update_post_meta( $target_id, '_my_subtitle', $translations['subtitle:text'] );
		}
	}
	public function owned_meta_keys( WP_Post $source ): array { return array( '_my_subtitle' ); }
}

add_filter( 'lingobridge_post_adapters', static function ( array $adapters ): array {
	$adapters[] = new My_Subtitle_Adapter();
	return $adapters;
} );
```

`Segment::FORMAT_HTML` translates markup safely (tags become placeholders), `FORMAT_KEYWORD` is for short keyphrases. The fifth constructor argument is a maximum length, the sixth a list of extra protected strings.

### `lingobridge_elementor_widgets`

Map of Elementor widget type → setting paths that hold text. Append `:html` to a path when the setting contains HTML.

```php
apply_filters( 'lingobridge_elementor_widgets', array $registry ); // 'heading' => [ 'settings.title:html' ], …

add_filter( 'lingobridge_elementor_widgets', static function ( array $map ): array {
	$map['my-price-box'] = array( 'settings.title', 'settings.description:html', 'settings.button_text' );
	return $map;
} );
```

### `lingobridge_block_attributes`

Block name → attributes inside the block comment that hold text.

```php
apply_filters( 'lingobridge_block_attributes', array $map ); // 'core/search' => [ 'label', 'placeholder', 'buttonText' ], …

add_filter( 'lingobridge_block_attributes', static function ( array $map ): array {
	$map['acme/notice'] = array( 'title', 'buttonLabel' );
	return $map;
} );
```

### `lingobridge_translated_custom_fields`

Custom field keys translated for a post, in addition to fields set to *Translate* in WPML.

```php
apply_filters( 'lingobridge_translated_custom_fields', string[] $keys, WP_Post $source );
```

### `lingobridge_meta_denylist`

Meta keys that are never copied from the original to a translation (Lingobridge's own bookkeeping, WPML internals, edit locks…).

```php
apply_filters( 'lingobridge_meta_denylist', string[] $keys );
```

### `lingobridge_post_segments`

Change, add or remove segments of a post right before they are sent to the service.

```php
apply_filters( 'lingobridge_post_segments', Segment[] $segments, WP_Post $source, Context $ctx );

// Do not translate excerpts.
add_filter( 'lingobridge_post_segments', static function ( array $segments ): array {
	return array_values( array_filter( $segments, static fn( $s ) => 0 !== strpos( $s->id, 'core:excerpt' ) ) );
} );
```

### `lingobridge_job_units`

The list of items (terms, posts, menus, site texts, images) of a new job, after the inventory.

```php
apply_filters( 'lingobridge_job_units', array $units, string $source_language, array $scope );
```

### `lingobridge_provider_definitions` and `lingobridge_make_provider`

Register a translation service and build it. The definition drives the settings screen; the factory returns an object implementing `Lingobridge\Providers\ProviderInterface` (`id()`, `max_batch_chars()`, `max_batch_items()`, `translate( array $items, Request $request ): array`, `test_connection()`).

```php
add_filter( 'lingobridge_provider_definitions', static function ( array $defs ): array {
	$defs['acme'] = array(
		'label'     => 'Acme Translate',
		'needs_key' => true,
		'has_model' => false,
		'privacy'   => 'https://acme.example/privacy',
		'terms'     => 'https://acme.example/terms',
	);
	return $defs;
} );

add_filter( 'lingobridge_make_provider', static function ( $provider, string $id, string $key, string $model ) {
	return 'acme' === $id ? new Acme_Provider( $key ) : $provider;
}, 10, 4 );
```

`translate()` receives items keyed by id (`text`, `context`, `max_length`, `format`) with placeholders already in place and must return translated texts keyed by the same ids. A missing id fails only that item. Throw `Lingobridge\Providers\ProviderError` for a failure of the whole call; its type (auth, quota, rate limit, server, network) decides whether the job pauses or retries.

### `lingobridge_deepl_target_code`

```php
apply_filters( 'lingobridge_deepl_target_code', string $deepl_code, string $wpml_code ); // e.g. 'en' → 'EN-US'
```

### `lingobridge_interface_languages`

Languages offered under *Settings → Plugin language* (locale → name in that language). A locale you add needs its `.mo`/`.l10n.php` and JSON files in `languages/`.

```php
apply_filters( 'lingobridge_interface_languages', array $languages );
```

### `lingobridge_author_url`

Address the author's name links to on the Plugins screen, the support card and the footer. Return an empty string for plain text (same as `define( 'LINGOBRIDGE_AUTHOR_URL', '' )`).

```php
apply_filters( 'lingobridge_author_url', string $url );
```

### `lingobridge_donate_url`

Support page URL used by the support card and links. Return an empty string to hide them all (same as `define( 'LINGOBRIDGE_DONATE_URL', '' )`).

```php
apply_filters( 'lingobridge_donate_url', string $url );
```

## Actions

### `lingobridge_post_translated`

Fires after a translation of a post was written.

```php
do_action( 'lingobridge_post_translated', int $target_id, int $source_id, Context $ctx );

// Purge a page cache for the new translation.
add_action( 'lingobridge_post_translated', static function ( int $target_id ): void {
	if ( function_exists( 'rocket_clean_post' ) ) {
		rocket_clean_post( $target_id );
	}
} );
```

### `lingobridge_job_finished`

Fires when a job has ended.

```php
do_action( 'lingobridge_job_finished', int $job_id, array $counts ); // counts: pending, running, done, skipped, error, total

add_action( 'lingobridge_job_finished', static function ( int $job_id, array $counts ): void {
	wp_mail( get_option( 'admin_email' ), 'Translation job finished', print_r( $counts, true ) );
}, 10, 2 );
```

## Constants

| Constant | Purpose |
| --- | --- |
| `LINGOBRIDGE_API_KEY_<SERVICE>` | API key for a service (`OPENAI`, `ANTHROPIC`, `GEMINI`, `DEEPL`, `GOOGLE`, `OPENROUTER`, `DEEPSEEK`, `MISTRAL`, `GROQ`, `CUSTOM`, `LIBRETRANSLATE`). Wins over a saved key. |
| `LINGOBRIDGE_ENCRYPTION_KEY` | Own key material for encrypting stored API keys. Changing it makes saved keys unreadable; enter them again. |
| `LINGOBRIDGE_AUTHOR_URL` | Where the author's name links to; empty string shows plain text. |
| `LINGOBRIDGE_DONATE_URL` | Support page (Buy Me a Coffee); empty string hides all support links. |
