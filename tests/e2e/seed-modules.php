<?php
/**
 * Demo content for WPML Media Translation, WooCommerce Multilingual and the form addons. Turkish originals.
 * Run after seed.php: run.sh php e2e seed-modules.php. Adds its ids to the lb_seed option under "modules".
 */
global $wpdb;
wp_set_current_user( 1 );
do_action( 'wpml_switch_language', 'tr' );
$ids = (array) get_option( 'lb_seed', array() );
$out = array();

// Remove what an earlier run made.
foreach ( get_posts( array( 'post_type' => array( 'product', 'product_variation', 'wpcf7_contact_form', 'wpforms' ), 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true ) ) as $id ) {
	wp_delete_post( $id, true );
}
foreach ( get_posts( array( 'post_type' => 'attachment', 'post_status' => 'any', 'numberposts' => -1, 'fields' => 'ids', 'suppress_filters' => true, 'meta_key' => '_lb_module_seed' ) ) as $id ) {
	wp_delete_attachment( $id, true );
}

// --- Media: two real images with Turkish texts, used as featured image and inside a page.
$image = static function ( string $name, array $rgb ) {
	$im = imagecreatetruecolor( 40, 30 );
	imagefill( $im, 0, 0, imagecolorallocate( $im, $rgb[0], $rgb[1], $rgb[2] ) );
	ob_start();
	imagepng( $im );
	$up = wp_upload_bits( $name . '.png', null, (string) ob_get_clean() );
	return $up['file'];
};
$media = array();
foreach ( array(
	array( 'kirmizi-makine', array( 200, 30, 30 ), 'Kırmızı paketleme makinesi', 'Üretim hattındaki kırmızı paketleme makinesi', 'Fabrikamızda çekildi.', 'Paketleme hattının ön görünüşü.' ),
	array( 'mavi-konveyor', array( 30, 60, 200 ), 'Mavi konveyör bandı', 'Mavi konveyör bandı yakından', 'Montajdan önce.', '' ),
) as $m ) {
	$file = $image( $m[0], $m[1] );
	$id   = wp_insert_attachment( array( 'post_mime_type' => 'image/png', 'post_title' => $m[2], 'post_excerpt' => $m[4], 'post_content' => $m[5], 'post_status' => 'inherit' ), $file );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $m[3] );
	update_post_meta( $id, '_lb_module_seed', 1 );
	$media[] = $id;
}
$out['media'] = $media;
$page         = wp_insert_post(
	wp_slash(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_title'   => 'Makine parkurumuz',
			'post_content' => '<!-- wp:paragraph --><p>Makinelerimizi yakından görün.</p><!-- /wp:paragraph -->' . "\n"
				. '<!-- wp:image {"id":' . $media[1] . ',"sizeSlug":"full"} --><figure class="wp-block-image size-full"><img src="' . wp_get_attachment_url( $media[1] ) . '" alt="Mavi konveyör bandı yakından" class="wp-image-' . $media[1] . '"/><figcaption class="wp-element-caption">Montajdan önce.</figcaption></figure><!-- /wp:image -->',
		)
	)
);
set_post_thumbnail( $page, $media[0] );
$out['media_page'] = $page;

// --- WooCommerce: a category, a global attribute, a simple and a variable product.
if ( class_exists( 'WooCommerce' ) ) {
	$cat = wp_insert_term( 'Paketleme Makineleri', 'product_cat', array( 'description' => 'Tam otomatik paketleme çözümleri.' ) );
	$cat = is_wp_error( $cat ) ? (int) $cat->get_error_data() : (int) $cat['term_id'];

	if ( ! wc_attribute_taxonomy_id_by_name( 'renk' ) ) {
		wc_create_attribute( array( 'name' => 'Renk', 'slug' => 'renk', 'type' => 'select' ) );
		register_taxonomy( 'pa_renk', array( 'product' ), array() );
	}
	$red  = wp_insert_term( 'Kırmızı', 'pa_renk' );
	$blue = wp_insert_term( 'Mavi', 'pa_renk' );
	$red  = is_wp_error( $red ) ? (int) $red->get_error_data() : (int) $red['term_id'];
	$blue = is_wp_error( $blue ) ? (int) $blue->get_error_data() : (int) $blue['term_id'];

	$simple = new WC_Product_Simple();
	$simple->set_name( 'Dikey Paketleme Makinesi' );
	$simple->set_description( '<p>Saatte <strong>1200 paket</strong> kapasiteli dikey makine.</p>' );
	$simple->set_short_description( 'Gıda ve kimya sektörü için.' );
	$simple->set_regular_price( '150000' );
	$simple->set_sku( 'DPM-1200' );
	$simple->set_purchase_note( 'Kurulum için sizi arayacağız.' );
	$simple->set_category_ids( array( $cat ) );
	$simple->set_image_id( $media[0] );
	$local = new WC_Product_Attribute();
	$local->set_name( 'Malzeme' );
	$local->set_options( array( 'Paslanmaz çelik', 'Alüminyum' ) );
	$local->set_visible( true );
	$simple->set_attributes( array( $local ) );
	$simple->save();

	$variable = new WC_Product_Variable();
	$variable->set_name( 'Konveyör Bandı' );
	$variable->set_description( '<p>Modüler konveyör bandı, iki renk seçeneğiyle.</p>' );
	$variable->set_short_description( 'Hafif ve dayanıklı.' );
	$variable->set_category_ids( array( $cat ) );
	$attr = new WC_Product_Attribute();
	$attr->set_id( wc_attribute_taxonomy_id_by_name( 'renk' ) );
	$attr->set_name( 'pa_renk' );
	$attr->set_options( array( $red, $blue ) );
	$attr->set_visible( true );
	$attr->set_variation( true );
	$variable->set_attributes( array( $attr ) );
	$variable->save();
	$variations = array();
	foreach ( array( array( 'kirmizi', '9000', 'Kırmızı gövdeli model, stokta.' ), array( 'mavi', '9500', 'Mavi gövdeli model, siparişle.' ) ) as $v ) {
		$var = new WC_Product_Variation();
		$var->set_parent_id( $variable->get_id() );
		$var->set_attributes( array( 'pa_renk' => $v[0] ) );
		$var->set_regular_price( $v[1] );
		$var->set_description( $v[2] );
		$var->save();
		$variations[] = $var->get_id();
	}
	WC_Product_Variable::sync( $variable->get_id() );
	$out['wc'] = array(
		'cat'        => $cat,
		'simple'     => $simple->get_id(),
		'variable'   => $variable->get_id(),
		'variations' => $variations,
		'red'        => $red,
		'blue'       => $blue,
	);
}

// --- Contact Form 7: a translatable post with form template and messages.
if ( class_exists( 'WPCF7_ContactForm' ) ) {
	$form = WPCF7_ContactForm::get_template( array( 'title' => 'Teklif formu' ) );
	$form->set_properties(
		array(
			'form'     => "<label> Adınız\n    [text* your-name autocomplete:name] </label>\n\n<label> E-posta adresiniz\n    [email* your-email autocomplete:email] </label>\n\n<label> Mesajınız\n    [textarea your-message] </label>\n\n[submit \"Teklif iste\"]",
			'messages' => array_merge( $form->prop( 'messages' ), array( 'mail_sent_ok' => 'Teşekkürler, mesajınız gönderildi.', 'validation_error' => 'Bir veya daha fazla alanda hata var.' ) ),
			'mail'     => array_merge( $form->prop( 'mail' ), array( 'subject' => 'Yeni teklif isteği: [your-name]', 'body' => "Gönderen: [your-name] <[your-email]>\n\n[your-message]" ) ),
		)
	);
	$form->save();
	$out['cf7'] = $form->id();
}

// --- WPForms: a form stored as a post with JSON content.
if ( function_exists( 'wpforms' ) ) {
	$wpf = wpforms()->obj( 'form' )->add( 'İletişim formu' );
	$data = array(
		'id'       => $wpf,
		'field_id' => 3,
		'fields'   => array(
			array( 'id' => '0', 'type' => 'name', 'label' => 'Adınız Soyadınız', 'format' => 'simple', 'required' => '1' ),
			array( 'id' => '1', 'type' => 'email', 'label' => 'E-posta', 'required' => '1', 'description' => 'Size bu adresten döneceğiz.' ),
			array( 'id' => '2', 'type' => 'select', 'label' => 'Konu', 'choices' => array( 1 => array( 'label' => 'Satış' ), 2 => array( 'label' => 'Teknik servis' ) ) ),
		),
		'settings' => array( 'form_title' => 'İletişim formu', 'submit_text' => 'Gönder', 'submit_text_processing' => 'Gönderiliyor…', 'confirmations' => array( 1 => array( 'type' => 'message', 'message' => 'Teşekkürler, en kısa sürede döneceğiz.' ) ) ),
	);
	wpforms()->obj( 'form' )->update( $wpf, $data );
	$out['wpforms'] = $wpf;
}

// --- Ninja Forms: the form it made on activation.
if ( function_exists( 'Ninja_Forms' ) ) {
	$out['ninja'] = (int) $wpdb->get_var( "SELECT id FROM {$wpdb->prefix}nf3_forms ORDER BY id LIMIT 1" );
}

$ids['modules'] = $out;
update_option( 'lb_seed', $ids );
echo wp_json_encode( $out ), "\n";
