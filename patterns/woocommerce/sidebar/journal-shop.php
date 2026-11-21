<?php
/**
 * Title: Journal Shop Sidebar
 * Slug: journal-shop
 * Categories: sidebar
 * Keywords: sidebar, journal, product, woocommerce, haeres
 * Description: The journal rail with a live shop edition in place of the static cloth card.
 * Viewport Width: 400
 *
 * @package Aegis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|md"}},"layout":{"type":"constrained"}} -->
<div class="wp-block-group">
	<!-- wp:pattern {"slug":"sidebar-materials"} /-->
	<!-- wp:pattern {"slug":"cta-dispatch-card"} /-->
	<!-- wp:pattern {"slug":"product-journal-live"} /-->
	<!-- wp:pattern {"slug":"sidebar-volumes"} /-->
</div>
<!-- /wp:group -->
