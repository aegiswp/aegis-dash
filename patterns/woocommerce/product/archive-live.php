<?php
/**
 * Title: Bookshop Catalog (Shop)
 * Slug: archive-live
 * Categories: product
 * Keywords: products, catalog, woocommerce, bookshop
 * Description: Nine products from the shop, in the bookshop grid.
 * Viewport Width: 960
 *
 * @package Aegis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<!-- wp:woocommerce/product-collection {"queryId":51,"query":{"perPage":9,"pages":0,"offset":0,"postType":"product","order":"desc","orderBy":"date","search":"","exclude":[],"inherit":false,"taxQuery":{},"isProductCollectionBlock":true,"featured":false,"woocommerceOnSale":false,"woocommerceStockStatus":["instock","onbackorder"],"woocommerceAttributes":[],"woocommerceHandPickedProducts":[],"filterable":false},"tagName":"div","displayLayout":{"type":"flex","columns":3,"shrinkColumns":true},"dimensions":{"widthType":"fill"},"queryContextIncludes":["collection"]} -->
<div class="wp-block-woocommerce-product-collection">
	<!-- wp:woocommerce/product-template -->
	<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|xs"}},"layout":{"type":"flex","orientation":"vertical"}} -->
	<div class="wp-block-group">
		<!-- wp:woocommerce/product-image {"showSaleBadge":false,"imageSizing":"single","isDescendentOfQueryLoop":true,"style":{"border":{"radius":"0px"}}} /-->
		<!-- wp:post-title {"level":3,"isLink":true,"textColor":"zinc-900","style":{"typography":{"fontSize":"1.2rem"},"spacing":{"margin":{"top":"var:preset|spacing|xs","bottom":"0"}}},"__woocommerceNamespace":"woocommerce/product-collection/product-title"} /-->
		<!-- wp:woocommerce/product-price {"isDescendentOfQueryLoop":true,"textColor":"zinc-800","style":{"typography":{"fontFamily":"var:preset|font-family|plus-jakarta-sans","fontWeight":"600"}}} /-->
		<!-- wp:woocommerce/product-button {"isDescendentOfQueryLoop":true,"fontSize":"14"} /-->
	</div>
	<!-- /wp:group -->
	<!-- /wp:woocommerce/product-template -->
</div>
<!-- /wp:woocommerce/product-collection -->
