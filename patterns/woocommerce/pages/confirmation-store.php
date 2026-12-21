<?php
/**
 * Title: Bindery Confirmation, Shop
 * Slug: confirmation-store
 * Categories: pages, woocommerce
 * Keywords: confirmation, woocommerce, order, bindery
 * Description: The bindery heading with the live WooCommerce order confirmation in place of the sample folio.
 * Viewport Width: 1280
 * Post Types: page
 *
 * @package Aegis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<!-- wp:pattern {"slug":"checkout-confirmation-hero"} /-->
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"0","bottom":"var:preset|spacing|xl","left":"var:preset|spacing|sm","right":"var:preset|spacing|sm"}}},"backgroundColor":"neutral-50","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-neutral-50-background-color has-background" style="padding-top:0;padding-right:var(--wp--preset--spacing--sm);padding-bottom:var(--wp--preset--spacing--xl);padding-left:var(--wp--preset--spacing--sm)">
	<!-- wp:woocommerce/order-confirmation-status {"align":"wide","fontSize":"large"} /-->
	<!-- wp:woocommerce/order-confirmation-summary {"align":"wide"} /-->
	<!-- wp:woocommerce/order-confirmation-totals-wrapper {"align":"wide"} -->
	<div class="wp-block-woocommerce-order-confirmation-totals-wrapper alignwide">
		<!-- wp:woocommerce/order-confirmation-totals {"lock":{"remove":true}} /-->
	</div>
	<!-- /wp:woocommerce/order-confirmation-totals-wrapper -->
	<!-- wp:woocommerce/order-confirmation-downloads-wrapper {"align":"wide"} -->
	<div class="wp-block-woocommerce-order-confirmation-downloads-wrapper alignwide">
		<!-- wp:woocommerce/order-confirmation-downloads {"lock":{"remove":true}} /-->
	</div>
	<!-- /wp:woocommerce/order-confirmation-downloads-wrapper -->
</div>
<!-- /wp:group -->
