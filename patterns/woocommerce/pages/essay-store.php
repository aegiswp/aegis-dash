<?php
/**
 * Title: Coastline Essay, Shop
 * Slug: essay-store
 * Categories: pages, woocommerce
 * Keywords: essay, product, woocommerce
 * Description: The coastline essay with a live WooCommerce edition in place of the static cloth card.
 * Viewport Width: 1280
 * Post Types: page
 *
 * @package Aegis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<!-- wp:pattern {"slug":"blog-essay-masthead"} /-->
<!-- wp:pattern {"slug":"blog-essay-plate"} /-->
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"0","bottom":"var:preset|spacing|xl","left":"var:preset|spacing|sm","right":"var:preset|spacing|sm"}}},"backgroundColor":"neutral-50","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-neutral-50-background-color has-background" style="padding-top:0;padding-right:var(--wp--preset--spacing--sm);padding-bottom:var(--wp--preset--spacing--xl);padding-left:var(--wp--preset--spacing--sm)">
	<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|lg"}}}} -->
	<div class="wp-block-columns alignwide">
		<!-- wp:column {"width":"22%"} -->
		<div class="wp-block-column" style="flex-basis:22%"><!-- wp:pattern {"slug":"sidebar-marginalia"} /--></div>
		<!-- /wp:column -->
		<!-- wp:column {"width":"54%"} -->
		<div class="wp-block-column" style="flex-basis:54%">
			<!-- wp:pattern {"slug":"blog-essay-opening"} /-->
			<!-- wp:pattern {"slug":"blog-essay-silence"} /-->
			<!-- wp:pattern {"slug":"product-journal-live"} /-->
			<!-- wp:pattern {"slug":"blog-essay-close"} /-->
		</div>
		<!-- /wp:column -->
		<!-- wp:column {"width":"24%"} -->
		<div class="wp-block-column" style="flex-basis:24%"><!-- wp:pattern {"slug":"sidebar-essay-tools"} /--></div>
		<!-- /wp:column -->
	</div>
	<!-- /wp:columns -->
</div>
<!-- /wp:group -->
<!-- wp:pattern {"slug":"blog-essay-notes"} /-->
<!-- wp:pattern {"slug":"blog-essay-author"} /-->
<!-- wp:pattern {"slug":"blog-essay-related"} /-->
<!-- wp:pattern {"slug":"blog-essay-responses"} /-->
