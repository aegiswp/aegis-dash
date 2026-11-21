<?php
/**
 * Title: Bookshop, Shop
 * Slug: bookshop-store
 * Categories: pages, woocommerce
 * Keywords: bookshop, products, woocommerce
 * Description: The bookshop with a live product grid in place of the nine static volumes.
 * Viewport Width: 1280
 * Post Types: page
 *
 * @package Aegis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<!-- wp:pattern {"slug":"hero-bookshop"} /-->
<!-- wp:pattern {"slug":"product-slipcase-feature"} /-->
<!-- wp:group {"anchor":"catalog","align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|md","bottom":"var:preset|spacing|lg","left":"var:preset|spacing|sm","right":"var:preset|spacing|sm"}},"border":{"top":{"color":"var:preset|color|neutral-200","width":"1px"}}},"backgroundColor":"neutral-50","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-neutral-50-background-color has-background" id="catalog" style="border-top-color:var(--wp--preset--color--neutral-200);border-top-width:1px;padding-top:var(--wp--preset--spacing--md);padding-right:var(--wp--preset--spacing--sm);padding-bottom:var(--wp--preset--spacing--lg);padding-left:var(--wp--preset--spacing--sm)">
	<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|lg"}}}} -->
	<div class="wp-block-columns alignwide">
		<!-- wp:column {"width":"26%"} -->
		<div class="wp-block-column" style="flex-basis:26%"><!-- wp:pattern {"slug":"sidebar-archive"} /--></div>
		<!-- /wp:column -->
		<!-- wp:column {"width":"74%"} -->
		<div class="wp-block-column" style="flex-basis:74%"><!-- wp:pattern {"slug":"product-archive-live"} /--></div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
<!-- wp:pattern {"slug":"product-archive-folio"} /-->
<!-- wp:pattern {"slug":"cta-gift-wrap"} /-->
