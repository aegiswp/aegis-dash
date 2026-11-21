<?php
/**
 * Title: Selected Works (Shop)
 * Slug: works-live
 * Categories: product
 * Keywords: products, books, woocommerce, catalog, haeres
 * Description: Four products from the shop, in the selected-works layout. Needs a product archive context only for the query, which is self-contained.
 * Viewport Width: 1280
 *
 * @package Aegis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<!-- wp:group {"anchor":"works","align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|xl","bottom":"var:preset|spacing|xl","left":"var:preset|spacing|sm","right":"var:preset|spacing|sm"}},"border":{"top":{"color":"var:preset|color|neutral-200","width":"1px"}}},"backgroundColor":"neutral-50","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-neutral-50-background-color has-background" id="works" style="border-top-color:var(--wp--preset--color--neutral-200);border-top-width:1px;padding-top:var(--wp--preset--spacing--xl);padding-right:var(--wp--preset--spacing--sm);padding-bottom:var(--wp--preset--spacing--xl);padding-left:var(--wp--preset--spacing--sm)">
	<!-- wp:group {"align":"wide","style":{"spacing":{"blockGap":"var:preset|spacing|xs","margin":{"bottom":"var:preset|spacing|md"}}},"layout":{"type":"constrained","justifyContent":"left"}} -->
	<div class="wp-block-group alignwide" style="margin-bottom:var(--wp--preset--spacing--md)">
		<!-- wp:paragraph {"style":{"typography":{"fontFamily":"var:preset|font-family|plus-jakarta-sans","fontSize":"0.6875rem","fontWeight":"700","letterSpacing":"0.12em","textTransform":"uppercase"}},"textColor":"primary-600"} -->
		<p class="has-primary-600-color has-text-color" style="font-family:var(--wp--preset--font-family--plus-jakarta-sans);font-size:0.6875rem;font-weight:700;letter-spacing:0.12em;text-transform:uppercase"><?php echo esc_html__( 'The list', 'aegis-dash' ); ?></p>
		<!-- /wp:paragraph -->
		<!-- wp:heading {"textColor":"zinc-900"} -->
		<h2 class="wp-block-heading has-zinc-900-color has-text-color"><?php echo esc_html__( 'Selected Works & Series', 'aegis-dash' ); ?></h2>
		<!-- /wp:heading -->
		<!-- wp:paragraph {"textColor":"zinc-600"} -->
		<p class="has-zinc-600-color has-text-color"><?php echo esc_html__( 'Novels and essays currently in the shop.', 'aegis-dash' ); ?></p>
		<!-- /wp:paragraph -->
	</div>
	<!-- /wp:group -->

	<!-- wp:woocommerce/product-collection {"queryId":31,"query":{"perPage":4,"pages":0,"offset":0,"postType":"product","order":"desc","orderBy":"date","search":"","exclude":[],"inherit":false,"taxQuery":{},"isProductCollectionBlock":true,"featured":false,"woocommerceOnSale":false,"woocommerceStockStatus":["instock","onbackorder"],"woocommerceAttributes":[],"woocommerceHandPickedProducts":[],"filterable":false},"tagName":"div","displayLayout":{"type":"flex","columns":4,"shrinkColumns":true},"dimensions":{"widthType":"fill"},"queryContextIncludes":["collection"],"align":"wide"} -->
	<div class="wp-block-woocommerce-product-collection alignwide">
		<!-- wp:woocommerce/product-template -->
		<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|xs"}},"layout":{"type":"flex","orientation":"vertical"}} -->
		<div class="wp-block-group">
			<!-- wp:woocommerce/product-image {"showSaleBadge":false,"imageSizing":"single","isDescendentOfQueryLoop":true,"style":{"border":{"radius":"0px"}}} /-->
			<!-- wp:post-title {"level":3,"isLink":true,"textColor":"zinc-900","style":{"typography":{"fontSize":"1.25rem"},"spacing":{"margin":{"top":"var:preset|spacing|xs","bottom":"0"}}},"__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->
			<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true,"textColor":"zinc-600","style":{"typography":{"fontFamily":"var:preset|font-family|plus-jakarta-sans","fontSize":"0.875rem"}}} /-->
			<!-- wp:woocommerce/product-button {"isDescendentOfQueryLoop":true,"fontSize":"14"} /-->
		</div>
		<!-- /wp:group -->
		<!-- /wp:woocommerce/product-template -->
	</div>
	<!-- /wp:woocommerce/product-collection -->
</div>
<!-- /wp:group -->
