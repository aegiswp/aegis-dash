<?php
/**
 * Title: Book Product Page
 * Slug: book-store
 * Categories: pages
 * Keywords: page, product, book, woocommerce, haeres
 * Description: Full novel page with the WooCommerce buy box and related products, plus the Haeres excerpt, notes, slipcase, and press footer.
 * Viewport Width: 1280
 * Block Types: core/post-content
 * Post Types: product
 *
 * @package Aegis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<!-- wp:group {"align":"full","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull">
	<!-- wp:pattern {"slug":"product-book-buy"} /-->
	<!-- wp:pattern {"slug":"featured-book-excerpt"} /-->
	<!-- wp:pattern {"slug":"featured-book-notes"} /-->
	<!-- wp:pattern {"slug":"product-book-related"} /-->
	<!-- wp:pattern {"slug":"cta-slipcase"} /-->
</div>
<!-- /wp:group -->
