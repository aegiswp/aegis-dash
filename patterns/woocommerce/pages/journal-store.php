<?php
/**
 * Title: Journal Shop Page
 * Slug: journal-store
 * Categories: pages
 * Keywords: page, journal, woocommerce, dispatches, haeres
 * Description: The journal page with a live shop edition in the rail.
 * Viewport Width: 1280
 * Block Types: core/post-content
 * Post Types: page
 *
 * @package Aegis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<!-- wp:group {"align":"full","layout":{"type":"default"}} -->
<div class="wp-block-group alignfull">
	<!-- wp:pattern {"slug":"hero-journal"} /-->
	<!-- wp:pattern {"slug":"blog-journal-filters"} /-->
	<!-- wp:pattern {"slug":"blog-feature-essay"} /-->
	<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"0","bottom":"var:preset|spacing|xl","left":"var:preset|spacing|sm","right":"var:preset|spacing|sm"}}},"backgroundColor":"neutral-50","layout":{"type":"constrained"}} -->
	<div class="wp-block-group alignfull has-neutral-50-background-color has-background" style="padding-top:0;padding-right:var(--wp--preset--spacing--sm);padding-bottom:var(--wp--preset--spacing--xl);padding-left:var(--wp--preset--spacing--sm)">
		<!-- wp:columns {"align":"wide","style":{"spacing":{"blockGap":{"left":"var:preset|spacing|lg"}}}} -->
		<div class="wp-block-columns alignwide">
			<!-- wp:column {"width":"68%"} -->
			<div class="wp-block-column" style="flex-basis:68%">
				<!-- wp:pattern {"slug":"blog-journal-entries"} /-->
			</div>
			<!-- /wp:column -->
			<!-- wp:column {"width":"32%"} -->
			<div class="wp-block-column" style="flex-basis:32%">
				<!-- wp:pattern {"slug":"sidebar-journal-shop"} /-->
			</div>
			<!-- /wp:column -->
		</div>
		<!-- /wp:columns -->
	</div>
	<!-- /wp:group -->
	<!-- wp:pattern {"slug":"editorial-journal-quote"} /-->
</div>
<!-- /wp:group -->
