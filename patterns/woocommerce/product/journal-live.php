<?php
/**
 * Title: Journal Edition (Shop)
 * Slug: journal-live
 * Categories: product
 * Keywords: product, book, sidebar, woocommerce, haeres
 * Description: One shop product in the journal rail, with its price and add to cart.
 * Viewport Width: 400
 *
 * @package Aegis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<!-- wp:group {"style":{"border":{"color":"var:preset|color|neutral-200","width":"1px","radius":"4px"},"spacing":{"padding":{"top":"var:preset|spacing|sm","bottom":"var:preset|spacing|sm","left":"var:preset|spacing|sm","right":"var:preset|spacing|sm"},"blockGap":"var:preset|spacing|xs"}},"backgroundColor":"neutral-0","layout":{"type":"constrained"}} -->
<div class="wp-block-group has-border-color has-neutral-0-background-color has-background" style="border-color:var(--wp--preset--color--neutral-200);border-width:1px;border-radius:4px;padding-top:var(--wp--preset--spacing--sm);padding-right:var(--wp--preset--spacing--sm);padding-bottom:var(--wp--preset--spacing--sm);padding-left:var(--wp--preset--spacing--sm)">
	<!-- wp:paragraph {"style":{"typography":{"fontFamily":"var:preset|font-family|plus-jakarta-sans","fontSize":"0.6875rem","fontWeight":"700","letterSpacing":"0.12em","textTransform":"uppercase"}},"textColor":"zinc-500"} -->
	<p class="has-zinc-500-color has-text-color" style="font-family:var(--wp--preset--font-family--plus-jakarta-sans);font-size:0.6875rem;font-weight:700;letter-spacing:0.12em;text-transform:uppercase"><?php echo esc_html__( 'From the bookshop', 'aegis-dash' ); ?></p>
	<!-- /wp:paragraph -->
	<!-- wp:woocommerce/product-collection {"queryId":41,"query":{"perPage":1,"pages":0,"offset":0,"postType":"product","order":"desc","orderBy":"date","search":"","exclude":[],"inherit":false,"taxQuery":{},"isProductCollectionBlock":true,"featured":false,"woocommerceOnSale":false,"woocommerceStockStatus":["instock","onbackorder"],"woocommerceAttributes":[],"woocommerceHandPickedProducts":[],"filterable":false},"tagName":"div","displayLayout":{"type":"flex","columns":1,"shrinkColumns":true},"dimensions":{"widthType":"fill"},"queryContextIncludes":["collection"]} -->
	<div class="wp-block-woocommerce-product-collection">
		<!-- wp:woocommerce/product-template -->
		<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|xxs"}},"layout":{"type":"flex","orientation":"vertical"}} -->
		<div class="wp-block-group">
			<!-- wp:woocommerce/product-image {"showSaleBadge":false,"imageSizing":"thumbnail","isDescendentOfQueryLoop":true,"style":{"border":{"radius":"0px"}}} /-->
			<!-- wp:post-title {"level":3,"isLink":true,"textColor":"zinc-900","style":{"typography":{"fontSize":"1.15rem"},"spacing":{"margin":{"top":"var:preset|spacing|xs","bottom":"0"}}},"__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->
			<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true,"textColor":"zinc-700","style":{"typography":{"fontFamily":"var:preset|font-family|plus-jakarta-sans"}}} /-->
			<!-- wp:woocommerce/product-button {"isDescendentOfQueryLoop":true,"fontSize":"14"} /-->
		</div>
		<!-- /wp:group -->
		<!-- /wp:woocommerce/product-template -->
	</div>
	<!-- /wp:woocommerce/product-collection -->
</div>
<!-- /wp:group -->
