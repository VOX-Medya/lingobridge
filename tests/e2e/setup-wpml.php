<?php
/**
 * Finish WPML's own setup without its wizard: Turkish original, English, German and Arabic translations,
 * languages in directories, "translate everything automatically" off. Run with: run.sh wp e2e eval-file
 */
if ( ! icl_get_setting( 'setup_complete' ) ) {
	$setup = wpml_get_setup_instance();
	$setup->finish_step1( 'tr' );
	$setup->finish_step2( array( 'tr', 'en', 'de', 'ar' ) );
	$setup->finish_installation();
}
\WPML\Setup\Option::setTranslateEverything( false );
icl_set_setting( 'language_negotiation_type', 1, true );
global $sitepress, $wpml_custom_fields;
echo 'setup_complete: ', (int) $sitepress->get_setting( 'setup_complete' ), ' default: ', $sitepress->get_default_language(), ' active: ', implode( ',', array_keys( $sitepress->get_active_languages() ) ), "\n";
