<?php
/**
 * Title: Archival Checkout, Shop
 * Slug: checkout-store
 * Categories: pages, woocommerce
 * Keywords: checkout, woocommerce, fulfillment
 * Description: The archival checkout heading with the live WooCommerce checkout in place of the sample folio.
 * Viewport Width: 1280
 * Post Types: page
 *
 * @package Aegis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<!-- wp:pattern {"slug":"checkout-progress"} /-->
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"0","bottom":"var:preset|spacing|xl","left":"var:preset|spacing|sm","right":"var:preset|spacing|sm"}}},"backgroundColor":"neutral-50","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-neutral-50-background-color has-background" style="padding-top:0;padding-right:var(--wp--preset--spacing--sm);padding-bottom:var(--wp--preset--spacing--xl);padding-left:var(--wp--preset--spacing--sm)">
	<!-- wp:woocommerce/checkout {"align":"wide"} -->
	<div class="wp-block-woocommerce-checkout alignwide is-loading">
		<!-- wp:woocommerce/checkout-fields-block -->
		<div class="wp-block-woocommerce-checkout-fields-block">
			<!-- wp:woocommerce/checkout-express-payment-block /-->
			<!-- wp:woocommerce/checkout-contact-information-block /-->
			<!-- wp:woocommerce/checkout-shipping-address-block /-->
			<!-- wp:woocommerce/checkout-billing-address-block /-->
			<!-- wp:woocommerce/checkout-shipping-methods-block /-->
			<!-- wp:woocommerce/checkout-payment-block /-->
			<!-- wp:woocommerce/checkout-order-note-block /-->
			<!-- wp:woocommerce/checkout-terms-block /-->
			<!-- wp:woocommerce/checkout-actions-block /-->
		</div>
		<!-- /wp:woocommerce/checkout-fields-block -->
		<!-- wp:woocommerce/checkout-totals-block -->
		<div class="wp-block-woocommerce-checkout-totals-block">
			<!-- wp:woocommerce/checkout-order-summary-block -->
			<div class="wp-block-woocommerce-checkout-order-summary-block">
				<!-- wp:woocommerce/checkout-order-summary-cart-items-block /-->
				<!-- wp:woocommerce/checkout-order-summary-subtotal-block /-->
				<!-- wp:woocommerce/checkout-order-summary-discount-block /-->
				<!-- wp:woocommerce/checkout-order-summary-shipping-block /-->
				<!-- wp:woocommerce/checkout-order-summary-fee-block /-->
				<!-- wp:woocommerce/checkout-order-summary-taxes-block /-->
			</div>
			<!-- /wp:woocommerce/checkout-order-summary-block -->
		</div>
		<!-- /wp:woocommerce/checkout-totals-block -->
	</div>
	<!-- /wp:woocommerce/checkout -->
</div>
<!-- /wp:group -->
