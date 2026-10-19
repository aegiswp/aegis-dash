# Code Snippets

Copy-paste examples for every public hook in the Aegis plugin. Each snippet is a working example you can adapt.

## Where to Put Snippets

Use a **child theme** of Aegis, so updates never overwrite your code. Create `wp-content/themes/aegis-child/` with:

**style.css**

```css
/*
Theme Name: Aegis Child
Template:   aegis
Version:    1.0.0
*/
```

**functions.php**

```php
<?php
defined( 'ABSPATH' ) || exit;

// Paste snippets below.
```

Activate **Aegis Child** at **Appearance → Themes**, then paste each snippet at the end of `functions.php`. You can also add them as PHP snippets on the plugin's **Aegis → Snippets** screen.

> Filters must **return** a value. Test on a staging site first.

---

## Updates

### Update the Plugin From a Fork or Mirror

`aegis_plugin_update_repository` — the GitHub repository (`owner/name`) checked for plugin updates. Default: `aegiswp/plugin`.

```php
add_filter( 'aegis_plugin_update_repository', function ( string $repository ): string {
	return 'my-agency/aegis-plugin';
} );
```

The repository's latest release must include an `aegis.zip` asset.

---

## Admin Screens

### Add a Tab to the Aegis Admin

`aegis_admin_tabs` — the tabs across the top of every Aegis screen, as `key => [ label, url, priority ]`.

```php
add_filter( 'aegis_admin_tabs', function ( array $tabs ): array {
	$tabs['site-health'] = array(
		'label'    => 'Site Health',
		'url'      => admin_url( 'site-health.php' ),
		'priority' => 95,
	);
	return $tabs;
} );
```

### Reorder the Tabs

`aegis_admin_tab_priorities` — default sort weights per tab key (lower comes first). Defaults: dashboard 0, blocks 10, modals 20, hook-patterns 30, snippets 40, visibility-presets 45, conditional-logic 50, integrations 60, connectors 65, performance 70, general-settings 90, license 100.

```php
add_filter( 'aegis_admin_tab_priorities', function ( array $priorities ): array {
	$priorities['snippets'] = 5; // Show Snippets right after Dashboard.
	return $priorities;
} );
```

### Add a Notice to an Aegis Screen

`aegis_admin_before_{screen}_page` — runs at the top of each screen. Screens: `blocks`, `conditionals`, `connectors`, `general_settings`, `hooks`, `integrations`, `license`, `modals`, `performance`, `snippets`, `visibility_presets`.

```php
add_action( 'aegis_admin_before_snippets_page', function (): void {
	echo '<div class="notice notice-info"><p>Ask the dev team before adding PHP snippets on production.</p></div>';
} );
```

### Extend the Conditionals and Connectors Screens

`aegis_admin_conditionals_sections` adds markup after the Conditionals sections. `aegis_connectors_nav_items`, `aegis_connectors_maps_section`, and `aegis_connectors_analytics_section` add items to the Connectors sidebar and panels.

```php
add_action( 'aegis_connectors_nav_items', function (): void {
	echo '<a href="#my-service" class="aegis-nav-item">My Service</a>';
} );

add_action( 'aegis_connectors_analytics_section', function (): void {
	echo '<section id="my-service" class="aegis-settings-section"><h2>My Service</h2><p>Settings go here.</p></section>';
} );
```

---

## Hook Locations

### Add a Custom Location

`aegis_injection_locations` — the locations offered by **Aegis → Snippets** and **Aegis → Hooks**, grouped as `global`, `admin`, `login`, `editor`, `theme`, and `integrations`. Each location is `hook => [ label, scope, requires ]`, where `scope` is `frontend`, `admin`, `login`, or `editor`.

```php
add_filter( 'aegis_injection_locations', function ( array $locations ): array {
	$locations['theme']['my_theme_after_hero'] = array(
		'label'    => 'After hero (child theme)',
		'scope'    => 'frontend',
		'requires' => null,
	);
	return $locations;
} );
```

Your theme or plugin must call `do_action( 'my_theme_after_hero' )` where the content should appear.

### Print Content at an Integration Location

The plugin fires `aegis_before_{location}` and `aegis_after_{location}` around integration output while that integration is on. Use them from code like any action:

```php
add_action( 'aegis_before_woocommerce_checkout', function (): void {
	echo '<p class="checkout-note">Orders ship within 24 hours.</p>';
} );
```

| Location hooks | Arguments |
|----------------|-----------|
| `aegis_{before,after}_woocommerce_checkout`, `aegis_{before,after}_woocommerce_cart` | none |
| `aegis_{before,after}_edd_download` | none |
| `aegis_{before,after}_affwp_dashboard` | none |
| `aegis_{before,after}_learndash_{course,lesson,topic}` | `$post_id, $course_id, $user_id` |
| `aegis_{before,after}_learndash_quiz` | `$quiz_id, $course_id, $user_id` |
| `aegis_learndash_focus_{header,footer}` | `$course_id` |
| `aegis_{before,after}_llms_{course,lesson}` | `$post_id` |
| `aegis_{before,after}_sensei_{course,lesson,quiz}` | `$post_id` |
| `aegis_{before,after}_fluentform` | none |
| `aegis_{before,after}_gform` | `$form` |
| `aegis_{before,after}_nf_form` | `$form_id` |
| `aegis_{before,after}_bbpress_{forum,topic}` | none |
| `aegis_{before,after}_post_author` | none |
| `aegis_{before,after}_map_block` | none (Google Maps connector on) |
| `aegis_{before,after}_video_block` | none (BunnyCDN connector on) |

Hooks with arguments need the argument count:

```php
add_action( 'aegis_after_learndash_lesson', function ( $post_id, $course_id, $user_id ): void {
	if ( learndash_course_completed( $user_id, $course_id ) ) {
		echo '<p class="lesson-note">You finished this course. Nice work!</p>';
	}
}, 10, 3 );

add_action( 'aegis_before_gform', function ( $form ): void {
	if ( is_array( $form ) && 'Contact' === ( $form['title'] ?? '' ) ) {
		echo '<p>We reply within one business day.</p>';
	}
} );
```

---

## Blocks

### Load Extra Google Maps Libraries

`aegis_map_google_libraries` — Google Maps JavaScript libraries loaded for a Map block. Receives the list and the block attributes.

```php
add_filter( 'aegis_map_google_libraries', function ( array $libraries, array $attributes ): array {
	$libraries[] = 'places';
	return $libraries;
}, 10, 2 );
```

---

## SEO and Schema

### Change Co-Author Schema

`aegis_coauthor_schema_person` — one `Person` object per co-author in the article schema. Receives the person array and the co-author object.

```php
add_filter( 'aegis_coauthor_schema_person', function ( array $person, $coauthor ): array {
	$job = get_user_meta( $coauthor->ID, 'job_title', true );
	if ( $job ) {
		$person['jobTitle'] = $job;
	}
	return $person;
}, 10, 2 );
```

### Add Author Schema to More Post Types

`coauthors_supported_post_types` (from Co-Authors Plus) — also controls which post types get Aegis author schema.

```php
add_filter( 'coauthors_supported_post_types', function ( array $post_types ): array {
	$post_types[] = 'case_study';
	return $post_types;
} );
```

### Change Schema From Your SEO Plugin

When an SEO plugin integration is on, Aegis hooks into that plugin's schema output (priority 20) and passes it through an Aegis filter, so you can adjust it in one place.

```php
// Yoast SEO: the full graph.
add_filter( 'aegis_yoast_schema_graph', function ( array $graph, $context ): array {
	foreach ( $graph as $i => $piece ) {
		if ( ( $piece['@type'] ?? '' ) === 'Organization' ) {
			$graph[ $i ]['foundingDate'] = '2012';
		}
	}
	return $graph;
}, 10, 2 );

// Rank Math: the JSON-LD data.
add_filter( 'aegis_rank_math_json_ld', function ( array $data, $context ): array {
	return $data;
}, 10, 2 );

// All in One SEO: the schema output.
add_filter( 'aegis_aioseo_schema_output', function ( array $schema ): array {
	return $schema;
} );

// SEOPress: automatic schema. $type is faq, event, local_business, or video.
add_filter( 'aegis_seopress_schemas_auto_schema', function ( array $schema, string $type ): array {
	if ( 'video' === $type ) {
		$schema['isFamilyFriendly'] = true;
	}
	return $schema;
}, 10, 2 );
```

---

## Uninstall

`aegis_uninstall_purge` — fires when the plugin deletes its data with Aegis Pro still installed (only when **Delete data on uninstall** is on). Use it to clean up your own Aegis-related data.

```php
add_action( 'aegis_uninstall_purge', function (): void {
	delete_option( 'my_child_theme_aegis_settings' );
} );
```

Because this runs during plugin deletion, put it in a plugin or mu-plugin rather than a child theme if you rely on it.

---

## Related

- [Theme Code Snippets](../../../../themes/aegis/docs/reference/code-snippets.md)
- [Pro Code Snippets](../../../aegis-pro/docs/reference/code-snippets.md)
- [Hook Patterns](../features/hook-patterns.md)
- [Code Snippets screen](../features/code-snippets.md)
