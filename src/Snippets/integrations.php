<?php
/**
 * Library entries for integrations Aegis Dash already supports.
 *
 * Nothing here overlaps a Performance toggle (cart fragments, embeds, emoji, and similar).
 *
 * @package Aegis\Plugin\Snippets
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	// WooCommerce.
	array(
		'group'    => 'WooCommerce',
		'requires' => 'woocommerce',
		'type'     => 'php',
		'label'    => 'Change the Add to Cart Button Text',
		'desc'     => 'Rename the button on product pages and in shop loops.',
		'code'     => "<?php\nadd_filter( 'woocommerce_product_single_add_to_cart_text', function () {\n\treturn __( 'Buy Now', 'woocommerce' );\n} );\n\nadd_filter( 'woocommerce_product_add_to_cart_text', function () {\n\treturn __( 'Buy Now', 'woocommerce' );\n} );\n",
	),
	array(
		'group'    => 'WooCommerce',
		'requires' => 'woocommerce',
		'type'     => 'php',
		'label'    => 'Hide the Sale Badge',
		'desc'     => 'Remove the "Sale!" flash from products.',
		'code'     => "<?php\nadd_filter( 'woocommerce_sale_flash', '__return_false' );\n",
	),
	array(
		'group'    => 'WooCommerce',
		'requires' => 'woocommerce',
		'type'     => 'php',
		'label'    => 'Require a Minimum Order Amount',
		'desc'     => 'Block checkout below a cart total and show a notice.',
		'code'     => "<?php\nadd_action( 'woocommerce_check_cart_items', function () {\n\t\$minimum = 25;\n\n\tif ( WC()->cart && WC()->cart->get_subtotal() < \$minimum ) {\n\t\twc_add_notice(\n\t\t\tsprintf( __( 'Your order must be at least %s to check out.', 'woocommerce' ), wc_price( \$minimum ) ),\n\t\t\t'error'\n\t\t);\n\t}\n} );\n",
	),
	array(
		'group'    => 'WooCommerce',
		'requires' => 'woocommerce',
		'type'     => 'php',
		'label'    => 'Remove the Reviews Tab',
		'desc'     => 'Take the Reviews tab off single product pages.',
		'code'     => "<?php\nadd_filter( 'woocommerce_product_tabs', function ( \$tabs ) {\n\tunset( \$tabs['reviews'] );\n\n\treturn \$tabs;\n} );\n",
	),
	array(
		'group'    => 'WooCommerce',
		'requires' => 'woocommerce',
		'type'     => 'php',
		'label'    => 'Show Only Free Shipping When Available',
		'desc'     => 'Hide the other shipping rates when free shipping applies.',
		'code'     => "<?php\nadd_filter( 'woocommerce_package_rates', function ( \$rates ) {\n\t\$free = array();\n\n\tforeach ( \$rates as \$id => \$rate ) {\n\t\tif ( 'free_shipping' === \$rate->method_id ) {\n\t\t\t\$free[ \$id ] = \$rate;\n\t\t\tbreak;\n\t\t}\n\t}\n\n\treturn \$free ? \$free : \$rates;\n}, 100 );\n",
	),

	// SEO.
	array(
		'group'    => 'Yoast SEO',
		'requires' => 'yoast',
		'type'     => 'php',
		'label'    => 'Remove the Yoast Comment From Page Source',
		'desc'     => 'Hide the Yoast SEO markers in the HTML.',
		'code'     => "<?php\nadd_filter( 'wpseo_debug_markers', '__return_false' );\n",
	),

	// Forms.
	array(
		'group'    => 'Gravity Forms',
		'requires' => 'gravityforms',
		'type'     => 'php',
		'label'    => 'Turn Off the Gravity Forms Stylesheet',
		'desc'     => 'Style forms with your own CSS instead.',
		'code'     => "<?php\nadd_filter( 'gform_disable_css', '__return_true' );\n",
	),
	array(
		'group'    => 'Gravity Forms',
		'requires' => 'gravityforms',
		'type'     => 'php',
		'label'    => 'Load Gravity Forms Scripts in the Footer',
		'desc'     => 'Move the form scripts out of the head.',
		'code'     => "<?php\nadd_filter( 'gform_init_scripts_footer', '__return_true' );\n",
	),
);
