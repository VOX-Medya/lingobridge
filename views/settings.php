<?php
/**
 * Settings screen.
 *
 * @package Lingobridge
 *
 * @var array<string,mixed> $s    Settings.
 * @var array<string,array> $defs Provider definitions.
 * @var string              $name Option name.
 */

use Lingobridge\Admin\Admin;
use Lingobridge\Admin\Donation;
use Lingobridge\Admin\Icons;
use Lingobridge\I18n;
use Lingobridge\Secrets;
use Lingobridge\Translation\Memory;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- This template is included inside Admin::page_settings(), not in the global scope.
$sections = array(
	'service'  => array( 'connect', 'iris', __( 'Translation service', 'lingobridge' ) ),
	'style'    => array( 'style', 'lilac', __( 'Translation style', 'lingobridge' ) ),
	'defaults' => array( 'defaults', 'peach', __( 'Defaults for new jobs', 'lingobridge' ) ),
	'language' => array( 'language', 'sky', __( 'Plugin language', 'lingobridge' ) ),
	'advanced' => array( 'advanced', 'aqua', __( 'Advanced', 'lingobridge' ) ),
);
// Neutral icons on purpose: the services' own logos are trademarks.
$looks     = array(
	'openai'         => array( 'model', 'mint' ),
	'anthropic'      => array( 'model', 'peach' ),
	'gemini'         => array( 'model', 'sky' ),
	'deepl'          => array( 'language', 'iris' ),
	'google'         => array( 'language', 'butter' ),
	'openrouter'     => array( 'network', 'lilac' ),
	'deepseek'       => array( 'model', 'iris' ),
	'mistral'        => array( 'model', 'butter' ),
	'groq'           => array( 'model', 'rose' ),
	'custom'         => array( 'server', 'aqua' ),
	'libretranslate' => array( 'server', 'mint' ),
);
$hints     = array(
	'custom'         => __( 'Ollama, LM Studio and similar', 'lingobridge' ),
	'libretranslate' => __( 'Your own server', 'lingobridge' ),
	'openrouter'     => __( 'Many models with one key', 'lingobridge' ),
	'deepl'          => __( 'Translation engine', 'lingobridge' ),
	'google'         => __( 'Translation engine', 'lingobridge' ),
);
$groups    = array(
	'post_status' => array(
		'draft',
		'butter',
		__( 'Save translations as', 'lingobridge' ),
		array(
			'draft'   => array( 'draft', 'butter', __( 'Drafts', 'lingobridge' ), __( 'Review first, then publish in one step', 'lingobridge' ) ),
			'source'  => array( 'copy', 'sky', __( 'Like the original', 'lingobridge' ), __( 'Published pages go live at once', 'lingobridge' ) ),
			'publish' => array( 'publish', 'mint', __( 'Published', 'lingobridge' ), __( 'Everything goes live at once', 'lingobridge' ) ),
		),
	),
	'existing'    => array(
		'copy',
		'lilac',
		__( 'Existing translations', 'lingobridge' ),
		array(
			'skip'      => array( 'keep', 'mint', __( 'Keep them', 'lingobridge' ), __( 'Only translate what is missing', 'lingobridge' ) ),
			'outdated'  => array( 'outdated', 'lilac', __( 'Update outdated ones', 'lingobridge' ), __( 'Hand-edited pages and menus are kept', 'lingobridge' ) ),
			'overwrite' => array( 'again', 'peach', __( 'Translate again', 'lingobridge' ), __( 'Replaces texts, also edited ones', 'lingobridge' ) ),
		),
	),
	'slug_mode'   => array(
		'link',
		'aqua',
		__( 'URL slugs', 'lingobridge' ),
		array(
			'translate'     => array( 'link', 'aqua', __( 'Translated slug', 'lingobridge' ), __( 'From the translated title', 'lingobridge' ) ),
			'transliterate' => array( 'latin', 'iris', __( 'Translated, Latin letters', 'lingobridge' ), __( 'For Russian, Arabic, Chinese…', 'lingobridge' ) ),
			'english'       => array( 'language', 'sky', __( 'English slug', 'lingobridge' ), __( 'English words in the URL for every language, e.g. for Arabic or Russian pages. Existing URLs are kept.', 'lingobridge' ) ),
			'keep'          => array( 'lock', 'rose', __( 'Original', 'lingobridge' ), __( 'Keep the slug of the original', 'lingobridge' ) ),
		),
	),
);
$formality = array(
	'default' => array( 'brand', 'iris', __( 'Let the translator decide', 'lingobridge' ) ),
	'more'    => array( 'formality', 'sky', __( 'Formal', 'lingobridge' ) ),
	'less'    => array( 'heart', 'rose', __( 'Informal', 'lingobridge' ) ),
);
$statuses  = array(
	'publish' => array( 'publish', 'mint', __( 'Published', 'lingobridge' ) ),
	'private' => array( 'lock', 'lilac', __( 'Private', 'lingobridge' ) ),
	'future'  => array( 'clock', 'sky', __( 'Scheduled', 'lingobridge' ) ),
	'draft'   => array( 'draft', 'butter', __( 'Drafts', 'lingobridge' ) ),
);

$head = static function ( string $id ) use ( $sections ): void {
	Icons::tile( $sections[ $id ][0], $sections[ $id ][1] );
	echo '<div><h2>' . esc_html( $sections[ $id ][2] ) . '</h2>';
};

/*
 * A checkbox or radio drawn as a card: field name, value, whether it is picked, look (icon, tone, label, hint) and
 * an extra class for the input.
 */
$choice = static function ( string $type, string $field, string $value, bool $checked, array $look, string $extra = '' ): void {
	$hint_id = ! empty( $look[3] ) ? wp_unique_id( 'lb-choice-hint-php-' ) : '';
	?>
	<div class="lb-choice-wrap<?php echo $hint_id ? ' lb-choice-wrap--hint' : ''; ?>">
		<label class="lb-choice">
			<input type="<?php echo esc_attr( $type ); ?>" class="<?php echo esc_attr( $extra ); ?>" name="<?php echo esc_attr( $field ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $checked ); ?>
			<?php
			if ( $hint_id ) :
				?>
				aria-describedby="<?php echo esc_attr( $hint_id ); ?>"<?php endif; ?> />
			<span class="lb-choice__box">
				<?php Icons::tile( $look[0], $look[1] ); ?>
				<span class="lb-choice__text"><?php echo esc_html( $look[2] ); ?></span>
				<span class="lb-choice__mark" aria-hidden="true"><?php Icons::render( 'check' ); ?></span>
			</span>
		</label>
		<?php if ( $hint_id ) : ?>
			<?php /* translators: %s: choice card title. */ ?>
			<button type="button" class="lb-choice__info" aria-label="<?php echo esc_attr( sprintf( __( 'More about: %s', 'lingobridge' ), $look[2] ) ); ?>" aria-expanded="false" aria-controls="<?php echo esc_attr( $hint_id ); ?>"><?php Icons::render( 'info' ); ?></button>
			<div class="lb-choice__popover" role="tooltip" id="<?php echo esc_attr( $hint_id ); ?>" hidden><?php echo esc_html( $look[3] ); ?></div>
		<?php endif; ?>
	</div>
	<?php
};
$show_donation = Donation::visible( get_current_user_id() );
?>
<div class="wrap lingobridge-wrap"<?php echo I18n::wrap_attributes(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped inside. ?>>
	<?php
	Admin::header( Admin::SLUG . '-settings', __( 'Lingobridge settings', 'lingobridge' ), __( 'Connect your translation service and decide how translations should read and be saved.', 'lingobridge' ) );
	settings_errors();
	?>

	<?php if ( isset( $_GET['lingobridge_cleared'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Translation memory emptied.', 'lingobridge' ); ?></p></div>
	<?php endif; ?>

	<form method="post" action="options.php" class="lingobridge-settings lb-settings<?php echo $show_donation ? ' lb-settings--aside' : ''; ?>">
		<nav class="lb-sidenav" aria-label="<?php esc_attr_e( 'Sections', 'lingobridge' ); ?>">
			<?php foreach ( $sections as $section_id => $section ) : ?>
				<a href="#lingobridge-<?php echo esc_attr( $section_id ); ?>">
					<span class="lb-tile lb-tile--small lb-tone-<?php echo esc_attr( $section[1] ); ?>"><?php Icons::render( $section[0] ); ?></span>
					<?php echo esc_html( $section[2] ); ?>
				</a>
			<?php endforeach; ?>
		</nav>

		<div>
			<?php settings_fields( 'lingobridge' ); ?>
			<input type="hidden" name="<?php echo esc_attr( $name ); ?>[_form]" value="1" />

			<section class="lb-card" id="lingobridge-service">
				<div class="lb-card__head">
					<?php $head( 'service' ); ?>
					<p class="lb-hint"><?php esc_html_e( 'Your content is sent to the service you choose, with your own API key. Costs are billed by that service.', 'lingobridge' ); ?></p></div>
				</div>

				<fieldset class="lb-group">
					<legend class="screen-reader-text"><?php esc_html_e( 'Service', 'lingobridge' ); ?></legend>
					<div class="lb-choices">
						<?php
						foreach ( $defs as $provider_id => $def ) {
							$look = $looks[ $provider_id ] ?? array( 'cloud', 'sky' );
							$choice(
								'radio',
								$name . '[provider]',
								(string) $provider_id,
								$s['provider'] === $provider_id,
								array( $look[0], $look[1], $def['label'], $hints[ $provider_id ] ?? '' ),
								'lingobridge-provider'
							);
						}
						?>
					</div>

					<?php foreach ( $defs as $provider_id => $def ) : ?>
						<div class="lingobridge-provider-row lb-provider" data-provider="<?php echo esc_attr( $provider_id ); ?>">
							<div class="lb-provider__grid">
								<?php if ( 'custom' === $provider_id || 'libretranslate' === $provider_id ) : ?>
									<?php $url_field = 'custom' === $provider_id ? 'custom_base_url' : 'libre_base_url'; ?>
									<label class="lb-field">
										<span class="lb-field__label"><?php Icons::render( 'link' ); ?><?php echo 'custom' === $provider_id ? esc_html__( 'Endpoint URL (ending in /v1)', 'lingobridge' ) : esc_html__( 'Server URL', 'lingobridge' ); ?></span>
										<input type="url" class="lb-input" dir="ltr" name="<?php echo esc_attr( $name ); ?>[<?php echo esc_attr( $url_field ); ?>]" value="<?php echo esc_attr( (string) $s[ $url_field ] ); ?>" />
									</label>
								<?php endif; ?>
								<?php if ( ! empty( $def['needs_key'] ) || in_array( $provider_id, array( 'custom', 'libretranslate' ), true ) ) : ?>
									<?php $has_key = Secrets::has( (string) $provider_id ); ?>
									<div class="lb-field">
										<label class="lb-field__label" for="lingobridge-key-<?php echo esc_attr( $provider_id ); ?>"><?php Icons::render( 'key' ); ?><?php esc_html_e( 'API key', 'lingobridge' ); ?></label>
										<input type="password" class="lb-input" dir="ltr" id="lingobridge-key-<?php echo esc_attr( $provider_id ); ?>" aria-describedby="lingobridge-key-state-<?php echo esc_attr( $provider_id ); ?>" autocomplete="new-password" name="<?php echo esc_attr( $name ); ?>[api_keys][<?php echo esc_attr( $provider_id ); ?>]" value="" />
										<span class="lb-badge lb-tone-<?php echo $has_key ? 'mint' : ( empty( $def['needs_key'] ) ? 'iris' : 'butter' ); ?>" id="lingobridge-key-state-<?php echo esc_attr( $provider_id ); ?>"><?php Icons::render( $has_key ? 'lock' : 'info' ); ?><?php echo esc_html( Admin::key_status( (string) $provider_id ) ); ?></span>
									</div>
								<?php endif; ?>
								<?php if ( ! empty( $def['has_model'] ) ) : ?>
									<label class="lb-field">
										<span class="lb-field__label"><?php Icons::render( 'model' ); ?><?php esc_html_e( 'Model', 'lingobridge' ); ?></span>
										<input type="text" class="lb-input" dir="ltr" name="<?php echo esc_attr( $name ); ?>[models][<?php echo esc_attr( $provider_id ); ?>]" value="<?php echo esc_attr( (string) ( $s['models'][ $provider_id ] ?? '' ) ); ?>" />
									</label>
								<?php endif; ?>
							</div>
							<?php if ( ! empty( $def['privacy'] ) ) : ?>
								<div class="lb-provider__foot">
									<a class="lb-link" href="<?php echo esc_url( $def['privacy'] ); ?>" target="_blank" rel="noopener noreferrer"><?php Icons::render( 'privacy' ); ?><?php esc_html_e( 'Privacy policy', 'lingobridge' ); ?></a>
									<?php if ( ! empty( $def['terms'] ) ) : ?>
										<a class="lb-link" href="<?php echo esc_url( $def['terms'] ); ?>" target="_blank" rel="noopener noreferrer"><?php Icons::render( 'terms' ); ?><?php esc_html_e( 'Terms', 'lingobridge' ); ?></a>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</div>
					<?php endforeach; ?>
				</fieldset>

				<div class="lb-connection">
					<button type="button" class="lb-btn" id="lingobridge-test-provider"><?php Icons::render( 'connect' ); ?><span><?php esc_html_e( 'Test saved connection', 'lingobridge' ); ?></span></button>
					<div id="lingobridge-test-result" class="lingobridge-inline-result" aria-live="polite"></div>
				</div>

				<div class="lb-switch">
					<span class="lb-tile lb-tone-aqua"><?php Icons::render( 'server' ); ?></span>
					<div class="lb-switch__text">
						<label for="lingobridge-local"><?php esc_html_e( 'Local servers', 'lingobridge' ); ?></label>
						<small id="lingobridge-local-help"><?php esc_html_e( 'Allow endpoints on this server or the local network (Ollama, LM Studio, self-hosted LibreTranslate)', 'lingobridge' ); ?></small>
					</div>
					<input type="checkbox" role="switch" class="lb-toggle" id="lingobridge-local" aria-describedby="lingobridge-local-help" name="<?php echo esc_attr( $name ); ?>[allow_local]" value="1" <?php checked( $s['allow_local'] ); ?> />
				</div>
			</section>

			<section class="lb-card" id="lingobridge-style">
				<div class="lb-card__head">
					<?php $head( 'style' ); ?>
					<p class="lb-hint"><?php esc_html_e( 'The more the translator knows about your site, the better the texts.', 'lingobridge' ); ?></p></div>
				</div>
				<div class="lb-fields-2">
					<div class="lb-field">
						<label class="lb-field__label" for="lingobridge-context"><?php Icons::render( 'context' ); ?><?php esc_html_e( 'Site description and translation instructions', 'lingobridge' ); ?></label>
						<textarea id="lingobridge-context" class="lb-input" rows="8" maxlength="2000" placeholder="<?php esc_attr_e( 'Example: Industrial dough machines for bakeries; readers are bakery owners and engineers. Formal, technical tone. Translate “hamur kesme makinesi” as “dough divider”. Keep sentences short.', 'lingobridge' ); ?>" aria-describedby="lingobridge-context-help lingobridge-context-count" name="<?php echo esc_attr( $name ); ?>[site_context]"><?php echo esc_textarea( (string) $s['site_context'] ); ?></textarea>
						<p class="lb-hint" id="lingobridge-context-count">
							<?php
							/* translators: %1$s: current character count, %2$s: character limit. */
							echo esc_html( sprintf( __( '%1$s / %2$s characters', 'lingobridge' ), number_format_i18n( preg_match_all( '/./us', (string) $s['site_context'] ) ), number_format_i18n( 2000 ) ) );
							?>
						</p>
						<p class="lb-hint" id="lingobridge-context-help"><?php esc_html_e( 'Sent with every request to AI translation services (OpenAI, Anthropic, Gemini, OpenRouter, DeepSeek, Mistral, Groq, custom endpoint). Describe the site, its readers and tone, and add any rules: preferred terms, things to avoid, style. DeepL uses it only as background, Google Translate and LibreTranslate ignore it. Texts already in the translation memory keep their wording until you translate them again.', 'lingobridge' ); ?></p>
					</div>
					<div class="lb-field">
						<label class="lb-field__label" for="lingobridge-terms"><?php Icons::render( 'protect' ); ?><?php esc_html_e( 'Never translate', 'lingobridge' ); ?></label>
						<textarea id="lingobridge-terms" class="lb-input" rows="5" aria-describedby="lingobridge-terms-help" name="<?php echo esc_attr( $name ); ?>[protected_terms]"><?php echo esc_textarea( (string) $s['protected_terms'] ); ?></textarea>
						<p class="lb-hint" id="lingobridge-terms-help"><?php esc_html_e( 'Brand, product and place names, one per line. They stay exactly as written.', 'lingobridge' ); ?></p>
					</div>
				</div>
				<fieldset class="lb-group">
					<legend class="lb-legend lb-tone-sky"><?php Icons::render( 'formality' ); ?><?php esc_html_e( 'Form of address', 'lingobridge' ); ?></legend>
					<div class="lb-choices">
						<?php
						foreach ( $formality as $value => $look ) {
							$choice( 'radio', $name . '[formality]', $value, $s['formality'] === $value, $look );
						}
						?>
					</div>
				</fieldset>
			</section>

			<section class="lb-card" id="lingobridge-defaults">
				<div class="lb-card__head">
					<?php $head( 'defaults' ); ?>
					<p class="lb-hint"><?php esc_html_e( 'You can change these again for every translation.', 'lingobridge' ); ?></p></div>
				</div>
				<?php foreach ( $groups as $field => $group ) : ?>
					<fieldset class="lb-group">
						<legend class="lb-legend lb-tone-<?php echo esc_attr( $group[1] ); ?>"><?php Icons::render( $group[0] ); ?><?php echo esc_html( $group[2] ); ?></legend>
						<div class="lb-choices">
							<?php
							foreach ( $group[3] as $value => $look ) {
								$choice( 'radio', $name . '[' . $field . ']', $value, $s[ $field ] === $value, $look );
							}
							?>
						</div>
					</fieldset>
				<?php endforeach; ?>
				<fieldset class="lb-group">
					<legend class="lb-legend lb-tone-sky"><?php Icons::render( 'page' ); ?><?php esc_html_e( 'Which originals', 'lingobridge' ); ?></legend>
					<div class="lb-choices">
						<?php
						foreach ( $statuses as $value => $look ) {
							$choice( 'checkbox', $name . '[source_statuses][]', $value, in_array( $value, (array) $s['source_statuses'], true ), $look );
						}
						?>
					</div>
				</fieldset>
			</section>

			<section class="lb-card" id="lingobridge-language">
				<div class="lb-card__head">
					<?php $head( 'language' ); ?>
					<p class="lb-hint"><?php esc_html_e( 'Language of the Lingobridge screens, menus and messages. It does not change the language of your site or of other plugins.', 'lingobridge' ); ?></p></div>
				</div>
				<div class="lb-fields-2">
					<div class="lb-field">
						<label class="lb-field__label" for="lingobridge-ui-language"><?php Icons::render( 'language' ); ?><?php esc_html_e( 'Show Lingobridge in', 'lingobridge' ); ?></label>
						<select id="lingobridge-ui-language" class="lb-input" aria-describedby="lingobridge-ui-language-help" name="<?php echo esc_attr( $name ); ?>[ui_language]">
							<option value="" <?php selected( (string) $s['ui_language'], '' ); ?>><?php esc_html_e( 'Same as WordPress (your profile language)', 'lingobridge' ); ?></option>
							<?php foreach ( I18n::languages() as $language_code => $language_name ) : ?>
								<option value="<?php echo esc_attr( $language_code ); ?>" lang="<?php echo esc_attr( str_replace( '_', '-', $language_code ) ); ?>" <?php selected( (string) $s['ui_language'], $language_code ); ?>><?php echo esc_html( $language_name ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="lb-hint" id="lingobridge-ui-language-help"><?php esc_html_e( 'Applies to every user of this site. Right-to-left languages are shown right to left.', 'lingobridge' ); ?></p>
					</div>
				</div>
			</section>

			<section class="lb-card" id="lingobridge-advanced">
				<div class="lb-card__head">
					<?php $head( 'advanced' ); ?></div>
				</div>
				<div class="lb-switch">
					<?php Icons::tile( 'memory', 'lilac' ); ?>
					<div class="lb-switch__text">
						<label for="lingobridge-memory"><?php esc_html_e( 'Translation memory', 'lingobridge' ); ?></label>
						<small id="lingobridge-memory-help">
							<?php
							esc_html_e( 'Reuse earlier translations of the same text (saves cost)', 'lingobridge' );
							echo ' · ';
							/* translators: %s: number of stored segments */
							echo esc_html( sprintf( __( '%s segments stored.', 'lingobridge' ), number_format_i18n( Memory::count() ) ) );
							?>
						</small>
					</div>
					<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=lingobridge_clear_memory' ), 'lingobridge_clear_memory' ) ); ?>" class="lb-btn lb-btn--quiet lb-btn--danger lingobridge-confirm" data-confirm="<?php esc_attr_e( 'Empty the translation memory?', 'lingobridge' ); ?>" data-text="<?php esc_attr_e( 'Translated pages stay. Texts translated again later are sent to your translation service again.', 'lingobridge' ); ?>"><?php Icons::render( 'trash' ); ?><span><?php esc_html_e( 'Empty memory', 'lingobridge' ); ?></span></a>
					<input type="checkbox" role="switch" class="lb-toggle" id="lingobridge-memory" aria-describedby="lingobridge-memory-help" name="<?php echo esc_attr( $name ); ?>[use_memory]" value="1" <?php checked( $s['use_memory'] ); ?> />
				</div>
				<div class="lb-switch">
					<?php Icons::tile( 'bug', 'butter' ); ?>
					<div class="lb-switch__text">
						<label for="lingobridge-debug"><?php esc_html_e( 'Debug log', 'lingobridge' ); ?></label>
						<small id="lingobridge-debug-help"><?php esc_html_e( 'Write errors to the PHP error log when WP_DEBUG_LOG is on (no content or keys are logged)', 'lingobridge' ); ?></small>
					</div>
					<input type="checkbox" role="switch" class="lb-toggle" id="lingobridge-debug" aria-describedby="lingobridge-debug-help" name="<?php echo esc_attr( $name ); ?>[debug]" value="1" <?php checked( $s['debug'] ); ?> />
				</div>
				<div class="lb-switch">
					<?php Icons::tile( 'trash', 'rose' ); ?>
					<div class="lb-switch__text">
						<label for="lingobridge-delete"><?php esc_html_e( 'Clean up when uninstalling', 'lingobridge' ); ?></label>
						<small id="lingobridge-delete-help"><?php esc_html_e( 'Delete settings, keys, jobs and translation memory. Translated pages always stay.', 'lingobridge' ); ?></small>
					</div>
					<input type="checkbox" role="switch" class="lb-toggle" id="lingobridge-delete" aria-describedby="lingobridge-delete-help" name="<?php echo esc_attr( $name ); ?>[delete_data]" value="1" <?php checked( $s['delete_data'] ); ?> />
				</div>
			</section>

			<div class="lb-savebar">
				<span id="lingobridge-save-hint" aria-live="polite"></span>
				<button type="submit" class="lb-btn lb-btn--primary"><?php Icons::render( 'save' ); ?><span><?php esc_html_e( 'Save changes', 'lingobridge' ); ?></span></button>
			</div>
		</div>
		<?php if ( $show_donation ) : ?>
			<aside class="lb-settings__aside">
				<?php Donation::render( 'side' ); ?>
			</aside>
		<?php endif; ?>
	</form>
</div>
