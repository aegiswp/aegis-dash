<?php
/**
 * Starter templates for the snippet editor, taken from the Aegis code-snippet docs.
 * Anything the Performance toggles already do is left out.
 *
 * @package Aegis\Plugin\Snippets
 */

declare( strict_types=1 );

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

return array(
	array(
		'group' => 'Aegis Dash',
		'type'  => 'php',
		'label' => 'Add a Custom Location',
		'desc'  => 'aegis_injection_locations — the locations offered by Aegis → Snippets and Aegis → Hooks, grouped as global, admin, login, editor, theme,…',
		'code'  => '<?php
add_filter( \'aegis_injection_locations\', function ( array $locations ): array {
	$locations[\'theme\'][\'my_theme_after_hero\'] = array(
		\'label\'    => \'After hero (custom)\',
		\'scope\'    => \'frontend\',
		\'requires\' => null,
	);
	return $locations;
} );
',
	),
	array(
		'group' => 'Aegis Dash',
		'type'  => 'php',
		'label' => 'Print Content at an Integration Location',
		'desc'  => 'The plugin fires aegis_before_{location} and aegis_after_{location} around integration output while that integration is on. Use them…',
		'code'  => '<?php
add_action( \'aegis_before_woocommerce_checkout\', function (): void {
	echo \'<p class="checkout-note">Orders ship within 24 hours.</p>\';
} );
',
	),
	array(
		'group' => 'Aegis Dash',
		'type'  => 'php',
		'label' => 'Load Extra Google Maps Libraries',
		'desc'  => 'aegis_map_google_libraries — Google Maps JavaScript libraries loaded for a Map block. Receives the list and the block attributes.',
		'code'  => '<?php
add_filter( \'aegis_map_google_libraries\', function ( array $libraries, array $attributes ): array {
	$libraries[] = \'places\';
	return $libraries;
}, 10, 2 );
',
	),
	array(
		'group' => 'Aegis Dash',
		'type'  => 'php',
		'label' => 'Change Co-Author Schema',
		'desc'  => 'aegis_coauthor_schema_person — one Person object per co-author in the article schema. Receives the person array and the co-author object.',
		'code'  => '<?php
add_filter( \'aegis_coauthor_schema_person\', function ( array $person, $coauthor ): array {
	$job = get_user_meta( $coauthor->ID, \'job_title\', true );
	if ( $job ) {
		$person[\'jobTitle\'] = $job;
	}
	return $person;
}, 10, 2 );
',
	),
	array(
		'group' => 'Aegis Dash',
		'type'  => 'php',
		'label' => 'Add Author Schema to More Post Types',
		'desc'  => 'coauthors_supported_post_types (from Co-Authors Plus) — also controls which post types get Aegis author schema.',
		'code'  => '<?php
add_filter( \'coauthors_supported_post_types\', function ( array $post_types ): array {
	$post_types[] = \'case_study\';
	return $post_types;
} );
',
	),
	array(
		'group' => 'Aegis Dash',
		'type'  => 'php',
		'label' => 'Change Schema From Your SEO Plugin',
		'desc'  => 'When an SEO plugin integration is on, Aegis hooks into that plugin\'s schema output (priority 20) and passes it through an Aegis filter,…',
		'code'  => '<?php
// Yoast SEO: the full graph.
add_filter( \'aegis_yoast_schema_graph\', function ( array $graph, $context ): array {
	foreach ( $graph as $i => $piece ) {
		if ( ( $piece[\'@type\'] ?? \'\' ) === \'Organization\' ) {
			$graph[ $i ][\'foundingDate\'] = \'2012\';
		}
	}
	return $graph;
}, 10, 2 );

// Rank Math: the JSON-LD data.
add_filter( \'aegis_rank_math_json_ld\', function ( array $data, $context ): array {
	return $data;
}, 10, 2 );

// All in One SEO: the schema output.
add_filter( \'aegis_aioseo_schema_output\', function ( array $schema ): array {
	return $schema;
} );

// SEOPress: automatic schema. $type is faq, event, local_business, or video.
add_filter( \'aegis_seopress_schemas_auto_schema\', function ( array $schema, string $type ): array {
	if ( \'video\' === $type ) {
		$schema[\'isFamilyFriendly\'] = true;
	}
	return $schema;
}, 10, 2 );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Turn Off Dark Mode',
		'desc'  => 'aegis_dark_mode: return false to remove dark mode from the front end and hide the editor\'s light/dark preview toggle. The site then uses…',
		'code'  => '<?php
add_filter( \'aegis_dark_mode\', \'__return_false\' );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Always Start in Light Mode',
		'desc'  => 'aegis_default_mode: the starting color mode, light or dark.',
		'code'  => '<?php
add_filter( \'aegis_default_mode\', function ( string $mode, array $global_settings ): string {
	return \'light\';
}, 10, 2 );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Always Start in Dark Mode',
		'desc'  => '',
		'code'  => '<?php
add_filter( \'aegis_default_mode\', function ( string $mode, array $global_settings ): string {
	return \'dark\';
}, 10, 2 );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Start in Dark Mode Only on Some Pages',
		'desc'  => 'Use a WordPress conditional tag inside the filter. This example starts the front page and the page with the slug pricing in dark mode…',
		'code'  => '<?php
add_filter( \'aegis_default_mode\', function ( string $mode, array $global_settings ): string {
	if ( is_front_page() || is_page( \'pricing\' ) ) {
		return \'dark\';
	}
	return \'light\';
}, 10, 2 );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Hide a Theme Pattern',
		'desc'  => 'aegis_patterns — the pattern list before registration, as category => [ slug => file ].',
		'code'  => '<?php
add_filter( \'aegis_patterns\', function ( array $categories ): array {
	unset( $categories[\'hero\'][\'video\'] );   // patterns/hero/video.php
	unset( $categories[\'event\'] );           // the whole Event category
	return $categories;
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Add Your Own Pattern Folder',
		'desc'  => 'aegis_pattern_dirs — folders scanned for patterns. Each subfolder becomes a category, and each .php file a pattern.',
		'code'  => '<?php
add_filter( \'aegis_pattern_dirs\', function ( array $dirs ): array {
	$dirs[] = get_stylesheet_directory() . \'/patterns\';
	return $dirs;
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Swap a Template Part on Some Pages',
		'desc'  => 'aegis_dynamic_template_part_slug — change which template part renders. Receives the slug and the parsed block.',
		'code'  => '<?php
add_filter( \'aegis_dynamic_template_part_slug\', function ( string $slug, array $parsed_block ): string {
	if ( \'header\' === $slug && is_page( \'landing\' ) ) {
		return \'header-minimal\'; // parts/header-minimal.html must exist in the theme.
	}
	return $slug;
}, 10, 2 );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Add Content Before or After a Template Part',
		'desc'  => 'aegis_before_{slug} and aegis_after_{slug} run around every template part, for example aegis_before_header and aegis_after_footer.',
		'code'  => '<?php
add_action( \'aegis_before_header\', function (): void {
	echo \'<div class="site-announcement">Free shipping on orders over $50.</div>\';
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Add Content Before or After Post Content',
		'desc'  => 'aegis_before_content and aegis_after_content run around the Post Content block.',
		'code'  => '<?php
add_action( \'aegis_after_content\', function (): void {
	if ( is_singular( \'post\' ) ) {
		echo do_blocks( \'<!-- wp:pattern {"slug":"cta-newsletter"} /-->\' );
	}
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Add a LearnDash Focus Mode Header',
		'desc'  => 'aegis_learndash_focus_header and aegis_learndash_focus_footer run in LearnDash Focus Mode. They receive the course ID.',
		'code'  => '<?php
add_action( \'aegis_learndash_focus_header\', function ( int $course_id ): void {
	printf( \'<p class="course-banner">%s</p>\', esc_html( get_the_title( $course_id ) ) );
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Add a Template Tag',
		'desc'  => 'aegis_template_tags — values for {tag} placeholders in text blocks, for example {year} or {site_title}. Receives the tags and the…',
		'code'  => '<?php
add_filter( \'aegis_template_tags\', function ( array $tags, $post_id ): array {
	$tags[\'support_email\'] = \'help@example.com\'; // Use {support_email} in any paragraph.
	return $tags;
}, 10, 2 );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Let Template Tags Print Another Post Field',
		'desc'  => 'aegis_template_tag_post_fields — the post fields that {field} tags can print, for example {post_title}. The default list is post_author,…',
		'code'  => '<?php
add_filter( \'aegis_template_tag_post_fields\', function ( array $fields ): array {
	$fields[] = \'menu_order\'; // Use {menu_order} in any paragraph.
	return $fields;
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Change Reading Speed',
		'desc'  => 'aegis_words_per_minute — words per minute used for reading time. Default: 200.',
		'code'  => '<?php
add_filter( \'aegis_words_per_minute\', function (): int {
	return 250;
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Use an H3 for the Comment Form Title',
		'desc'  => 'aegis_comments_form_title_tag — the "Leave a Reply" heading tag. Default: h4.',
		'code'  => '<?php
add_filter( \'aegis_comments_form_title_tag\', function (): string {
	return \'h3\';
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Add Inline CSS',
		'desc'  => 'aegis_inline_css — the theme\'s inline CSS, printed once per page. Arguments: CSS, template HTML, whether all assets load, and the asset…',
		'code'  => '<?php
add_filter( \'aegis_inline_css\', function ( string $css ): string {
	return $css . \'.site-announcement{padding:.5rem;text-align:center;background:var(--wp--preset--color--primary-500);color:#fff}\';
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Add Inline JavaScript',
		'desc'  => 'aegis_inline_js — same as above, for the theme\'s inline script.',
		'code'  => '<?php
add_filter( \'aegis_inline_js\', function ( string $js ): string {
	return $js . \'document.documentElement.classList.add("js-ready");\';
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Tell Aegis About Extra Markup',
		'desc'  => 'aegis_template_html — the page HTML Aegis scans to decide which assets to load. Add markup that is printed outside the blocks so its CSS…',
		'code'  => '<?php
add_filter( \'aegis_template_html\', function ( string $html ): string {
	return $html . \'<div class="is-style-surface"></div>\';
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Change Inline JavaScript Formatting',
		'desc'  => 'aegis_format_inline_js — runs on inline JavaScript before output (Aegis Pro uses it to minify).',
		'code'  => '<?php
add_filter( \'aegis_format_inline_js\', function ( string $js ): string {
	return trim( $js );
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Add or Change CSS Custom Properties',
		'desc'  => 'aegis_dynamic_custom_properties — the --wp--… custom properties Aegis generates from global styles. Receives the properties and the…',
		'code'  => '<?php
add_filter( \'aegis_dynamic_custom_properties\', function ( array $styles, array $global_styles ): array {
	$styles[\'--wp--custom--header--height\'] = \'72px\';
	return $styles;
}, 10, 2 );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Change the System Font Stacks',
		'desc'  => 'aegis_system_fonts — the Sans Serif, Serif, and Monospace system stacks offered in typography settings.',
		'code'  => '<?php
add_filter( \'aegis_system_fonts\', function ( array $fonts ): array {
	$fonts[] = array(
		\'name\'       => \'Rounded\',
		\'slug\'       => \'rounded\',
		\'fontFamily\' => \'ui-rounded, "SF Pro Rounded", system-ui, sans-serif\',
	);
	return $fonts;
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Pass Data to Editor Scripts',
		'desc'  => 'aegis_editor_data — data available to editor scripts. Includes siteUrl and adminUrl.',
		'code'  => '<?php
add_filter( \'aegis_editor_data\', function ( array $data ): array {
	$data[\'brandName\'] = get_bloginfo( \'name\' );
	return $data;
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Filter or Sort Query Loops by a Protected Meta Key',
		'desc'  => 'aegis_query_protected_meta_keys — the _-prefixed meta keys that Query Loop meta filters and meta sorting accept. Other _ keys are…',
		'code'  => '<?php
add_filter( \'aegis_query_protected_meta_keys\', function ( array $keys ): array {
	$keys[] = \'_event_start_date\';
	return $keys;
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Change Query Loop Editor Options',
		'desc'  => 'aegis_query_enhancements_data — options in the theme\'s Query Loop controls: postTypes, taxonomies, metaCompareOperators, metaTypes,…',
		'code'  => '<?php
add_filter( \'aegis_query_enhancements_data\', function ( array $data ): array {
	$data[\'orderByOptions\'][] = array( \'value\' => \'menu_order\', \'label\' => \'Menu Order\' );
	return $data;
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Add an Icon Set',
		'desc'  => 'aegis_icon_sets — icon sets as name => folder path. Every .svg file in the folder becomes an icon in the icon pickers.',
		'code'  => '<?php
add_filter( \'aegis_icon_sets\', function ( array $icon_sets ): array {
	$icon_sets[\'brand-icons\'] = get_stylesheet_directory() . \'/assets/icons\';
	return $icon_sets;
} );
',
	),
	array(
		'group' => 'Aegis Theme',
		'type'  => 'php',
		'label' => 'Change the Image Placeholder',
		'desc'  => 'aegis_placeholder_svg — the SVG shown where an image is missing. Receives the SVG markup and its title.',
		'code'  => '<?php
add_filter( \'aegis_placeholder_svg\', function ( string $svg, string $title ): string {
	return \'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" role="img" aria-label="\' . esc_attr( $title ) . \'"><rect width="24" height="24" fill="currentColor" opacity=".1"/></svg>\';
}, 10, 2 );
',
	),
);
