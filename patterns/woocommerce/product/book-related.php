<?php
/**
 * Title: Related Novels
 * Slug: book-related
 * Categories: product
 * Keywords: related, products, books, woocommerce, cycle
 * Description: WooCommerce related products laid out as a three-book cycle.
 * Viewport Width: 1280
 *
 * @package Aegis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|xl","bottom":"var:preset|spacing|xl","left":"var:preset|spacing|sm","right":"var:preset|spacing|sm"}},"border":{"top":{"color":"var:preset|color|neutral-200","width":"1px"}}},"backgroundColor":"neutral-50","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-neutral-50-background-color has-background" style="border-top-color:var(--wp--preset--color--neutral-200);border-top-width:1px;padding-top:var(--wp--preset--spacing--xl);padding-right:var(--wp--preset--spacing--sm);padding-bottom:var(--wp--preset--spacing--xl);padding-left:var(--wp--preset--spacing--sm)">
	<!-- wp:heading {"align":"wide","textColor":"zinc-900"} -->
	<h2 class="wp-block-heading alignwide has-zinc-900-color has-text-color"><?php echo esc_html__( 'Complete the cycle', 'aegis-dash' ); ?></h2>
	<!-- /wp:heading -->

	<!-- wp:woocommerce/related-products {"align":"wide"} -->
	<div class="wp-block-woocommerce-related-products alignwide">
		<!-- wp:query {"queryId":21,"query":{"perPage":3,"pages":0,"offset":0,"postType":"product","order":"asc","orderBy":"title","author":"","search":"","exclude":[],"sticky":"","inherit":false},"namespace":"woocommerce/related-products","lock":{"remove":true,"move":true}} -->
		<div class="wp-block-query">
			<!-- wp:post-template {"style":{"spacing":{"blockGap":"var:preset|spacing|md"}},"layout":{"type":"grid","columnCount":3},"className":"haeres-book"} -->
				<!-- wp:woocommerce/product-image {"showSaleBadge":false,"imageSizing":"single","isDescendentOfQueryLoop":true,"style":{"border":{"radius":"0px"}}} /-->
				<!-- wp:post-title {"level":3,"isLink":true,"textColor":"zinc-900","style":{"typography":{"fontSize":"1.5rem"},"spacing":{"margin":{"top":"var:preset|spacing|xs","bottom":"0"}}}} /-->
				<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true,"textColor":"zinc-600","style":{"typography":{"fontFamily":"var:preset|font-family|plus-jakarta-sans","fontSize":"0.875rem"}}} /-->
				<!-- wp:woocommerce/product-button {"isDescendentOfQueryLoop":true,"fontSize":"14"} /-->
			<!-- /wp:post-template -->
		</div>
		<!-- /wp:query -->
	</div>
	<!-- /wp:woocommerce/related-products -->
</div>
<!-- /wp:group -->
