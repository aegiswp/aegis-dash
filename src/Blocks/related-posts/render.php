<?php
/**
 * Related Posts Block - Server-side Render
 *
 * @package Aegis
 * @since   1.0.0
 *
 * @var array    $attributes Block attributes.
 * @var string   $content    Block inner content (empty for dynamic blocks).
 * @var WP_Block $block      Block instance.
 */

declare(strict_types=1);

defined( 'ABSPATH' ) || exit;

use Aegis\Plugin\Blocks\RelatedPostsQuery;
use Aegis\Framework\ServiceProvider;

$aegis_is_editor_preview = defined( 'REST_REQUEST' ) && REST_REQUEST;

if ( ! $aegis_is_editor_preview && ( ! is_singular() || is_front_page() ) ) {
	return '';
}

$aegis_posts_per_page = (int) ( $attributes['postsPerPage'] ?? 3 );
$aegis_columns        = max( 1, min( 4, (int) ( $attributes['columns'] ?? 3 ) ) );
// Always fetch enough posts to fill the requested columns.
$aegis_posts_per_page     = max( $aegis_posts_per_page, $aegis_columns );
$aegis_show_image         = (bool) ( $attributes['showFeaturedImage'] ?? true );
$aegis_show_date          = (bool) ( $attributes['showDate'] ?? true );
$aegis_show_excerpt       = (bool) ( $attributes['showExcerpt'] ?? true );
$aegis_show_category      = (bool) ( $attributes['showCategory'] ?? true );
$aegis_heading            = $attributes['heading'] ?? __( 'Related Posts', 'aegis-dash' );
$aegis_heading_tag        = $attributes['headingTag'] ?? 'h2';
$aegis_style_variant      = $attributes['styleVariant'] ?? 'grid';
$aegis_taxonomy_source    = $attributes['taxonomySource'] ?? 'auto';
$aegis_order_by           = $attributes['orderBy'] ?? 'date';
$order                    = $attributes['order'] ?? 'desc';
$aegis_fallback_behavior  = $attributes['fallbackBehavior'] ?? 'latest';
$aegis_excerpt_length     = (int) ( $attributes['excerptLength'] ?? 20 );
$aegis_image_aspect_ratio = $attributes['imageAspectRatio'] ?? '16/9';

if ( ! ServiceProvider::is_block_enabled( 'related_posts_taxonomy_source' ) ) {
	$aegis_taxonomy_source = 'auto';
}

if ( ! ServiceProvider::is_block_enabled( 'related_posts_orderby' ) ) {
	$aegis_order_by = 'date';
	$order          = 'desc';
}

if ( ! ServiceProvider::is_block_enabled( 'related_posts_fallback' ) ) {
	$aegis_fallback_behavior = 'latest';
}

if ( ! ServiceProvider::is_block_enabled( 'related_posts_style_variants' ) ) {
	$aegis_style_variant = 'grid';
}

if ( ! ServiceProvider::is_block_enabled( 'related_posts_excerpt_length' ) ) {
	$aegis_excerpt_length = 20;
}

if ( ! ServiceProvider::is_block_enabled( 'related_posts_image_ratio' ) ) {
	$aegis_image_aspect_ratio = '16/9';
}

$aegis_allowed_tags = array( 'h2', 'h3', 'h4', 'h5', 'h6' );
if ( ! in_array( $aegis_heading_tag, $aegis_allowed_tags, true ) ) {
	$aegis_heading_tag = 'h2';
}

$aegis_current_post_id = (int) ( $block->context['postId'] ?? get_the_ID() );

if ( RelatedPostsQuery::is_public_post( $aegis_current_post_id ) ) {
	$aegis_related_query = RelatedPostsQuery::query(
		$aegis_current_post_id,
		array(
			'postsPerPage'     => $aegis_posts_per_page,
			'taxonomySource'   => $aegis_taxonomy_source,
			'orderBy'          => $aegis_order_by,
			'order'            => $order,
			'fallbackBehavior' => $aegis_fallback_behavior,
		)
	);
} elseif ( $aegis_is_editor_preview ) {
	$aegis_related_query = RelatedPostsQuery::latest(
		$aegis_posts_per_page,
		'post',
		array(
			'orderBy' => $aegis_order_by,
			'order'   => $order,
		)
	);
} else {
	return '';
}

if ( ! $aegis_related_query instanceof WP_Query ) {
	return '';
}

$aegis_wrapper_attrs = get_block_wrapper_attributes(
	array(
		'class'      => implode(
			' ',
			array(
				'is-style-' . sanitize_html_class( $aegis_style_variant ),
				'columns-' . $aegis_columns,
			)
		),
		'style'      => '--aegis-related-columns:' . $aegis_columns . ';',
		'aria-label' => ! empty( $aegis_heading ) ? $aegis_heading : __( 'Related Posts', 'aegis-dash' ),
	)
);

$aegis_excerpt_filter = static function () use ( $aegis_excerpt_length ) {
	return $aegis_excerpt_length;
};
add_filter( 'excerpt_length', $aegis_excerpt_filter, 999 );

$aegis_excerpt_more_filter = static function () {
	return '&hellip;';
};
add_filter( 'excerpt_more', $aegis_excerpt_more_filter, 999 );

?>
<section <?php echo $aegis_wrapper_attrs; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>

	<?php if ( ! empty( $aegis_heading ) ) : ?>
		<<?php echo esc_attr( $aegis_heading_tag ); ?> class="wp-block-aegis-related-posts__heading">
			<?php echo esc_html( $aegis_heading ); ?>
		</<?php echo esc_attr( $aegis_heading_tag ); ?>>
	<?php endif; ?>

	<div class="wp-block-aegis-related-posts__grid">
		<?php
		while ( $aegis_related_query->have_posts() ) :
			$aegis_related_query->the_post();
			?>
			<article class="wp-block-aegis-related-posts__post">

				<?php if ( $aegis_show_image && has_post_thumbnail() ) : ?>
					<a href="<?php the_permalink(); ?>" class="wp-block-aegis-related-posts__image" aria-hidden="true" tabindex="-1">
						<?php
						the_post_thumbnail(
							'medium_large',
							array(
								'loading' => 'lazy',
								'style'   => 'aspect-ratio: ' . esc_attr( $aegis_image_aspect_ratio ) . '; object-fit: cover;',
							)
						);
						?>
					</a>
				<?php endif; ?>

				<div class="wp-block-aegis-related-posts__content">

					<?php
					if ( $aegis_show_category ) :
						$aegis_categories = get_the_category();
						if ( ! empty( $aegis_categories ) ) :
							?>
							<span class="wp-block-aegis-related-posts__category">
								<a href="<?php echo esc_url( get_category_link( $aegis_categories[0]->term_id ) ); ?>">
									<?php echo esc_html( $aegis_categories[0]->name ); ?>
								</a>
							</span>
							<?php
						endif;
					endif;
					?>

					<h3 class="wp-block-aegis-related-posts__title">
						<a href="<?php the_permalink(); ?>">
							<?php the_title(); ?>
						</a>
					</h3>

					<?php if ( $aegis_show_date ) : ?>
						<time class="wp-block-aegis-related-posts__date" datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>">
							<?php echo esc_html( get_the_date() ); ?>
						</time>
					<?php endif; ?>

					<?php if ( $aegis_show_excerpt ) : ?>
						<p class="wp-block-aegis-related-posts__excerpt">
							<?php echo esc_html( get_the_excerpt() ); ?>
						</p>
					<?php endif; ?>

				</div>
			</article>
		<?php endwhile; ?>
	</div>

</section>
<?php

wp_reset_postdata();

remove_filter( 'excerpt_length', $aegis_excerpt_filter, 999 );
remove_filter( 'excerpt_more', $aegis_excerpt_more_filter, 999 );
