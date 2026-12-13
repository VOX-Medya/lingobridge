<?php
/**
 * Known providers and how to build them.
 *
 * @package Lingobridge
 */

namespace Lingobridge\Providers;

use Lingobridge\Secrets;
use Lingobridge\Settings;

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- Exception messages are stored in the job report and escaped where they are displayed.

/**
 * Provider catalogue.
 */
final class Registry {

	/**
	 * Provider definitions: label, whether a key is needed, whether a model is chosen, documentation.
	 *
	 * @return array<string,array{label:string,needs_key:bool,has_model:bool,privacy:string,terms:string,base_url?:string}>
	 */
	public static function definitions(): array {
		$defs = array(
			'openai'         => array(
				'label'     => 'OpenAI',
				'needs_key' => true,
				'has_model' => true,
				'base_url'  => 'https://api.openai.com/v1',
				'privacy'   => 'https://openai.com/policies/privacy-policy/',
				'terms'     => 'https://openai.com/policies/terms-of-use/',
			),
			'anthropic'      => array(
				'label'     => 'Anthropic Claude',
				'needs_key' => true,
				'has_model' => true,
				'privacy'   => 'https://www.anthropic.com/legal/privacy',
				'terms'     => 'https://www.anthropic.com/legal/commercial-terms',
			),
			'gemini'         => array(
				'label'     => 'Google Gemini',
				'needs_key' => true,
				'has_model' => true,
				'privacy'   => 'https://policies.google.com/privacy',
				'terms'     => 'https://ai.google.dev/gemini-api/terms',
			),
			'deepl'          => array(
				'label'     => 'DeepL',
				'needs_key' => true,
				'has_model' => false,
				'privacy'   => 'https://www.deepl.com/privacy',
				'terms'     => 'https://www.deepl.com/pro-license',
			),
			'google'         => array(
				'label'     => 'Google Cloud Translation',
				'needs_key' => true,
				'has_model' => false,
				'privacy'   => 'https://policies.google.com/privacy',
				'terms'     => 'https://cloud.google.com/terms',
			),
			'openrouter'     => array(
				'label'     => 'OpenRouter',
				'needs_key' => true,
				'has_model' => true,
				'base_url'  => 'https://openrouter.ai/api/v1',
				'privacy'   => 'https://openrouter.ai/privacy',
				'terms'     => 'https://openrouter.ai/terms',
			),
			'deepseek'       => array(
				'label'     => 'DeepSeek',
				'needs_key' => true,
				'has_model' => true,
				'base_url'  => 'https://api.deepseek.com/v1',
				'privacy'   => 'https://platform.deepseek.com/downloads/DeepSeek%20Privacy%20Policy.html',
				'terms'     => 'https://platform.deepseek.com/downloads/DeepSeek%20Open%20Platform%20Terms%20of%20Service.html',
			),
			'mistral'        => array(
				'label'     => 'Mistral AI',
				'needs_key' => true,
				'has_model' => true,
				'base_url'  => 'https://api.mistral.ai/v1',
				'privacy'   => 'https://mistral.ai/terms#privacy-policy',
				'terms'     => 'https://mistral.ai/terms',
			),
			'groq'           => array(
				'label'     => 'Groq',
				'needs_key' => true,
				'has_model' => true,
				'base_url'  => 'https://api.groq.com/openai/v1',
				'privacy'   => 'https://groq.com/privacy-policy/',
				'terms'     => 'https://groq.com/terms-of-use/',
			),
			'custom'         => array(
				'label'     => __( 'OpenAI-compatible endpoint', 'lingobridge' ),
				'needs_key' => false,
				'has_model' => true,
				'privacy'   => '',
				'terms'     => '',
			),
			'libretranslate' => array(
				'label'     => 'LibreTranslate',
				'needs_key' => false,
				'has_model' => false,
				'privacy'   => '',
				'terms'     => '',
			),
		);

		/**
		 * Filters the provider catalogue. Add-ons register their own provider here and build it
		 * through the lingobridge_make_provider filter.
		 *
		 * @param array $defs Definitions.
		 */
		return (array) apply_filters( 'lingobridge_provider_definitions', $defs );
	}

	/**
	 * Build the provider currently selected in the settings.
	 *
	 * @param string|null $id Provider id, defaults to the selected one.
	 * @return ProviderInterface
	 * @throws ProviderError When the provider is not configured.
	 */
	public static function make( ?string $id = null ): ProviderInterface {
		$settings = Settings::all();
		$id       = $id ?? (string) $settings['provider'];
		$defs     = self::definitions();
		if ( ! isset( $defs[ $id ] ) ) {
			throw new ProviderError( ProviderError::AUTH, 'Unknown translation provider.' );
		}
		$key   = Secrets::get( $id );
		$model = (string) ( $settings['models'][ $id ] ?? '' );
		/**
		 * Lets add-ons build a provider. Return a ProviderInterface to take over.
		 *
		 * @param ProviderInterface|null $provider Provider.
		 * @param string                 $id       Provider id.
		 * @param string                 $key      API key.
		 * @param string                 $model    Model.
		 */
		$custom = apply_filters( 'lingobridge_make_provider', null, $id, $key, $model );
		if ( $custom instanceof ProviderInterface ) {
			return $custom;
		}

		if ( $defs[ $id ]['needs_key'] && '' === $key ) {
			/* translators: %s: provider name */
			throw new ProviderError( ProviderError::AUTH, sprintf( __( 'No API key is set for %s.', 'lingobridge' ), $defs[ $id ]['label'] ) );
		}

		switch ( $id ) {
			case 'anthropic':
				return new Anthropic( $key, $model );
			case 'gemini':
				return new Gemini( $key, $model );
			case 'deepl':
				return new DeepL( $key );
			case 'google':
				return new GoogleTranslate( $key );
			case 'libretranslate':
				return new LibreTranslate( (string) $settings['libre_base_url'], $key, (bool) $settings['allow_local'] );
			case 'custom':
				return new OpenAiCompatible( 'custom', (string) $settings['custom_base_url'], $key, $model, (bool) $settings['allow_local'] );
			default:
				if ( empty( $defs[ $id ]['base_url'] ) ) {
					throw new ProviderError( ProviderError::AUTH, 'Provider is missing its endpoint.' );
				}
				return new OpenAiCompatible( $id, (string) $defs[ $id ]['base_url'], $key, $model );
		}
	}
}
