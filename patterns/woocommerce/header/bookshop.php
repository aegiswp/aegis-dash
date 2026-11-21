<?php
/**
 * Title: Bookshop Store Header
 * Slug: store-bookshop
 * Categories: header
 * Keywords: header, cart, account, woocommerce, bookshop
 * Description: Bookshop masthead with search, the customer account, and the mini cart.
 * Viewport Width: 1280
 * Block Types: core/template-part/header
 *
 * @package Aegis
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

?>
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"var:preset|spacing|xs","bottom":"var:preset|spacing|xs","left":"var:preset|spacing|sm","right":"var:preset|spacing|sm"}},"border":{"bottom":{"color":"var:preset|color|neutral-200","width":"1px"}}},"backgroundColor":"neutral-50","layout":{"type":"constrained"}} -->
<div class="wp-block-group alignfull has-neutral-50-background-color has-background" style="border-bottom-color:var(--wp--preset--color--neutral-200);border-bottom-width:1px;padding-top:var(--wp--preset--spacing--xs);padding-right:var(--wp--preset--spacing--sm);padding-bottom:var(--wp--preset--spacing--xs);padding-left:var(--wp--preset--spacing--sm)">
	<!-- wp:group {"align":"wide","layout":{"type":"flex","flexWrap":"wrap","justifyContent":"space-between","verticalAlignment":"center"}} -->
	<div class="wp-block-group alignwide">
		<!-- wp:paragraph {"style":{"typography":{"fontFamily":"var:preset|font-family|newsreader","fontSize":"1.35rem","fontWeight":"500"}},"textColor":"zinc-900"} -->
		<p class="has-zinc-900-color has-text-color" style="font-family:var(--wp--preset--font-family--newsreader);font-size:1.35rem;font-weight:500"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo esc_html__( 'Haeres', 'aegis-dash' ); ?></a></p>
		<!-- /wp:paragraph -->
		<!-- wp:navigation {"overlayMenu":"mobile","metadata":{"ignoredHookedBlocks":["woocommerce/customer-account"]},"style":{"typography":{"fontFamily":"var:preset|font-family|plus-jakarta-sans","fontSize":"0.75rem","fontWeight":"600","letterSpacing":"0.06em","textTransform":"uppercase"}},"layout":{"type":"flex","justifyContent":"right"}} -->
			<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Novels', 'aegis-dash' ); ?>","url":"<?php echo esc_url( home_url( '/the-quiet-horizon/' ) ); ?>","kind":"custom"} /-->
			<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'The Author', 'aegis-dash' ); ?>","url":"<?php echo esc_url( home_url( '/julian-haeres/' ) ); ?>","kind":"custom"} /-->
			<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Bookshop', 'aegis-dash' ); ?>","url":"#catalog","kind":"custom"} /-->
			<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Readings', 'aegis-dash' ); ?>","url":"<?php echo esc_url( home_url( '/julian-haeres/#readings' ) ); ?>","kind":"custom"} /-->
			<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Dispatches', 'aegis-dash' ); ?>","url":"<?php echo esc_url( home_url( '/dispatches/' ) ); ?>","kind":"custom"} /-->
			<!-- wp:navigation-link {"label":"<?php echo esc_attr__( 'Correspondence', 'aegis-dash' ); ?>","url":"#correspondence","kind":"custom"} /-->
		<!-- /wp:navigation -->
		<!-- wp:group {"style":{"spacing":{"blockGap":"var:preset|spacing|xs"}},"layout":{"type":"flex","flexWrap":"nowrap","verticalAlignment":"center"}} -->
		<div class="wp-block-group">
			<!-- wp:search {"label":"<?php echo esc_attr__( 'Search', 'aegis-dash' ); ?>","showLabel":false,"placeholder":"<?php echo esc_attr__( 'Search the bookshop', 'aegis-dash' ); ?>","buttonText":"<?php echo esc_attr__( 'Search', 'aegis-dash' ); ?>","buttonPosition":"button-inside","buttonUseIcon":true} /-->
			<!-- wp:woocommerce/customer-account {"displayStyle":"icon_only","iconStyle":"line","iconClass":"wc-block-customer-account__account-icon"} /-->
			<!-- wp:woocommerce/mini-cart /-->
		</div>
		<!-- /wp:group -->
	</div>
	<!-- /wp:group -->
</div>
<!-- /wp:group -->
