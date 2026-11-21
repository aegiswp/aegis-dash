<?php
/**
 * Title: Book Buy Box
 * Slug: book-buy
 * Categories: product
 * Keywords: product, book, gallery, add to cart, woocommerce
 * Description: WooCommerce monograph for a single novel: gallery, title, price, and add to cart.
 * Viewport Width: 1280
 *
 * @package Aegis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|xl","bottom":"var:preset|spacing|xl","left":"var:preset|spacing|sm","right":"var:preset|spacing|sm"}}},"backgroundColor":"neutral-50","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-neutral-50-background-color has-background" style="padding-top:var(--wp--preset--spacing--xl);padding-right:var(--wp--preset--spacing--sm);padding-bottom:var(--wp--preset--spacing--xl);padding-left:var(--wp--preset--spacing--sm)">
	<!-- wp:woocommerce/store-notices /-->

	<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|xl"}}}} -->
	<div class="wp-block-columns alignwide">
		<!-- wp:column {"width":"38%","className":"haeres-book"} -->
		<div class="wp-block-column haeres-book" style="flex-basis:38%">
			<!-- wp:woocommerce/product-image-gallery /-->
		</div>
		<!-- /wp:column -->

		<!-- wp:column {"width":"62%"} -->
		<div class="wp-block-column" style="flex-basis:62%">
			<!-- wp:paragraph {"style":{"typography":{"fontFamily":"var:preset|font-family|plus-jakarta-sans","fontSize":"0.6875rem","fontWeight":"700","letterSpacing":"0.12em","textTransform":"uppercase"}},"textColor":"primary-600"} -->
			<p class="has-primary-600-color has-text-color" style="font-family:var(--wp--preset--font-family--plus-jakarta-sans);font-size:0.6875rem;font-weight:700;letter-spacing:0.12em;text-transform:uppercase"><?php echo esc_html__( 'A novel', 'aegis-dash' ); ?></p>
			<!-- /wp:paragraph -->

			<!-- wp:post-title {"level":1,"textColor":"zinc-900","style":{"typography":{"lineHeight":"1.1"}}} /-->

			<!-- wp:woocommerce/product-rating {"isDescendentOfSingleProductTemplate":true} /-->

			<!-- wp:woocommerce/product-price {"isDescendentOfSingleProductTemplate":true,"textColor":"zinc-900","style":{"typography":{"fontFamily":"var:preset|font-family|plus-jakarta-sans","fontSize":"1.75rem","fontWeight":"500"}}} /-->

			<!-- wp:post-excerpt {"excerptLength":28,"textColor":"zinc-700","style":{"typography":{"fontStyle":"italic"}}} /-->

			<!-- wp:woocommerce/add-to-cart-form /-->

			<!-- wp:paragraph {"style":{"typography":{"fontFamily":"var:preset|font-family|plus-jakarta-sans","fontSize":"0.8125rem"}},"textColor":"zinc-600"} -->
			<p class="has-zinc-600-color has-text-color" style="font-family:var(--wp--preset--font-family--plus-jakarta-sans);font-size:0.8125rem"><?php echo esc_html__( 'Ships in 2 days · Free delivery over $50 · Signed copies while they last', 'aegis-dash' ); ?></p>
			<!-- /wp:paragraph -->
		</div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
