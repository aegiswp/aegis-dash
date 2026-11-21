<?php
/**
 * Answers the Aegis theme framework's questions with this plugin's settings and detection.
 *
 * @package Aegis\Plugin
 * @since   1.1.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin;

use Aegis\Framework\Companion;
use Aegis\Plugin\Blocks\Settings as BlocksSettings;
use Aegis\Plugin\Conditionals\Capabilities;
use Aegis\Plugin\Conditionals\Evaluator;
use Aegis\Plugin\Conditionals\Settings as ConditionalsSettings;
use Aegis\Plugin\Settings\Repository;
use function class_exists;
use function defined;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Hooked to `aegis_framework_companion` in aegis-dash.php, and only constructed when the framework
 * defines the Companion interface, so the plugin also loads under a theme without it.
 */
final class FrameworkBridge implements Companion {

	/**
	 * Integration key => detection class in this plugin.
	 *
	 * @var array<string, class-string>
	 */
	private const INTEGRATIONS = array(
		Companion::INTEGRATION_AFFILIATEWP      => Integrations\AffiliateWP::class,
		Companion::INTEGRATION_CODE_BLOCK_PRO   => Integrations\CodeBlockPro::class,
		Companion::INTEGRATION_EDD              => Integrations\EasyDigitalDownloads::class,
		Companion::INTEGRATION_FLUENT_BOOKING   => Integrations\FluentBooking::class,
		Companion::INTEGRATION_FLUENT_FORMS     => Integrations\FluentForms::class,
		Companion::INTEGRATION_GRAVITY_FORMS    => Integrations\GravityForms::class,
		Companion::INTEGRATION_LEARNDASH        => Integrations\LearnDash::class,
		Companion::INTEGRATION_LIFTERLMS        => Integrations\LifterLMS::class,
		Companion::INTEGRATION_META_BOX         => Integrations\MetaBox::class,
		Companion::INTEGRATION_NINJA_FORMS      => Integrations\NinjaForms::class,
		Companion::INTEGRATION_SENSEI_LMS       => Integrations\SenseiLMS::class,
		Companion::INTEGRATION_SYNTAX_HIGHLIGHT => Integrations\SyntaxHighlighting::class,
		Companion::INTEGRATION_WOOCOMMERCE      => Integrations\WooCommerce::class,
	);

	/**
	 * {@inheritDoc}
	 *
	 * @param string $integration Integration key.
	 */
	public function integration_active( string $integration ): ?bool {
		$class = self::INTEGRATIONS[ $integration ] ?? null;

		if ( null === $class || ! class_exists( $class ) ) {
			return null;
		}

		return $class::is_plugin_active();
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $setting_key Integration setting key.
	 */
	public function is_integration_enabled( string $setting_key ): bool {
		return Repository::is_integration_enabled( $setting_key );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $block Block feature key.
	 */
	public function is_block_enabled( string $block ): bool {
		return Repository::is_block_enabled( $block );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $schema_type Schema type.
	 */
	public function is_schema_delegated_to_seo( string $schema_type ): bool {
		return Repository::is_schema_delegated_to_seo( $schema_type );
	}

	/**
	 * {@inheritDoc}
	 */
	public function is_embed_facade_enabled(): bool {
		return BlocksSettings::is_enabled( 'embed_facades' );
	}

	/**
	 * {@inheritDoc}
	 */
	public function owns_emoji_removal(): bool {
		return class_exists( BlocksSettings::class );
	}

	/**
	 * {@inheritDoc}
	 */
	public function owns_co_authors_plus(): bool {
		return class_exists( CoAuthors\CoAuthorsPlus::class );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param array<string, mixed> $visibility Visibility settings.
	 */
	public function should_hide_for_visibility( array $visibility ): ?bool {
		return ! ( new Evaluator() )->should_render_visibility( $visibility );
	}

	/**
	 * {@inheritDoc}
	 *
	 * @param string $group Settings group.
	 * @param string $key Setting key.
	 */
	public function is_conditionals_extra_enabled( string $group, string $key ): bool {
		return ConditionalsSettings::is_enabled( $group, $key );
	}

	/**
	 * {@inheritDoc}
	 */
	public function conditionals_editor_settings(): array {
		return ConditionalsSettings::get_for_editor();
	}

	/**
	 * {@inheritDoc}
	 */
	public function conditionals_timezone_choices(): array {
		return ConditionalsSettings::timezone_choices();
	}

	/**
	 * {@inheritDoc}
	 */
	public function current_user_can_manage_conditionals(): bool {
		return Capabilities::current_user_can_manage();
	}

	/**
	 * {@inheritDoc}
	 */
	public function wp_fusion_editor_data(): ?array {
		if ( ! class_exists( Integrations\WPFusion::class ) ) {
			return null;
		}

		return array(
			'tags'  => Integrations\WPFusion::editor_tags(),
			'lists' => Integrations\WPFusion::editor_lists(),
		);
	}
}
