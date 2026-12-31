<?php
/**
 * Shared admin UI markup helpers.
 *
 * PHP-rendered Aegis screens use these to print the same markup that the
 * add-on apps build with window.aegisUI (assets/admin/src/js/admin-ui.js).
 * Styles live in assets/admin/src/css/admin-ui.css (handle: aegis-admin-ui).
 *
 * @package Aegis\Plugin\Admin
 * @since   1.0.3
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Admin;

use function esc_attr;
use function esc_html;
use function esc_url;
use function in_array;
use function sprintf;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Static helpers that return escaped HTML for the shared admin components.
 */
final class UI {

	/**
	 * Style handle for admin-ui.css.
	 */
	public const STYLE_HANDLE = 'aegis-admin-ui';

	/**
	 * Script handle for admin-ui.js (exposes window.aegisUI).
	 */
	public const SCRIPT_HANDLE = 'aegis-admin-ui';

	/**
	 * Tones shared by pills and notices.
	 */
	private const TONES = array( 'ok', 'warn', 'err', 'info' );

	/**
	 * Dashicon markup.
	 *
	 * @param string $icon Dashicon slug without the `dashicons-` prefix.
	 */
	public static function icon( string $icon ): string {
		if ( $icon === '' ) {
			return '';
		}

		return sprintf( '<span class="dashicons dashicons-%s" aria-hidden="true"></span>', esc_attr( $icon ) );
	}

	/**
	 * Stat tile.
	 *
	 * @param string $label Label above the value.
	 * @param string $value Display value.
	 * @param string $icon  Optional dashicon slug.
	 * @param string $meta  Optional line under the value.
	 * @param string $href  Optional link target; the tile becomes a link.
	 */
	public static function stat( string $label, string $value, string $icon = '', string $meta = '', string $href = '' ): string {
		$tag  = $href !== '' ? 'a' : 'div';
		$attr = $href !== '' ? sprintf( ' href="%s"', esc_url( $href ) ) : '';

		return sprintf(
			'<%1$s class="aegis-ui-stat"%2$s><span class="aegis-ui-stat-label">%3$s%4$s</span><strong class="aegis-ui-stat-value">%5$s</strong>%6$s</%1$s>',
			$tag,
			$attr,
			self::icon( $icon ),
			esc_html( $label ),
			esc_html( $value ),
			$meta !== '' ? '<span class="aegis-ui-stat-meta">' . esc_html( $meta ) . '</span>' : ''
		);
	}

	/**
	 * Status pill.
	 *
	 * @param string $label Text.
	 * @param string $tone  ok | warn | err | info, or '' for neutral.
	 */
	public static function pill( string $label, string $tone = '' ): string {
		$class = in_array( $tone, self::TONES, true ) ? ' aegis-ui-pill--' . $tone : '';

		return sprintf( '<span class="aegis-ui-pill%s">%s</span>', esc_attr( $class ), esc_html( $label ) );
	}

	/**
	 * Notice.
	 *
	 * @param string $title   Bold first line.
	 * @param string $message Supporting text.
	 * @param string $tone    ok | warn | err | info.
	 * @param string $icon    Optional dashicon slug.
	 */
	public static function notice( string $title, string $message = '', string $tone = 'info', string $icon = '' ): string {
		$tone = in_array( $tone, self::TONES, true ) ? $tone : 'info';

		return sprintf(
			'<div class="aegis-ui-notice aegis-ui-notice--%1$s" role="%2$s">%3$s<div class="aegis-ui-notice-body"><strong>%4$s</strong>%5$s</div></div>',
			esc_attr( $tone ),
			$tone === 'err' ? 'alert' : 'status',
			self::icon( $icon ),
			esc_html( $title ),
			$message !== '' ? '<p>' . esc_html( $message ) . '</p>' : ''
		);
	}

	/**
	 * Empty state.
	 *
	 * @param string $title       Heading.
	 * @param string $message     Supporting text.
	 * @param string $icon        Dashicon slug.
	 * @param string $action_html Already-escaped button or link markup.
	 */
	public static function empty_state( string $title, string $message, string $icon = '', string $action_html = '' ): string {
		return sprintf(
			'<div class="aegis-ui-empty">%1$s<h2>%2$s</h2><p>%3$s</p>%4$s</div>',
			$icon !== '' ? '<span class="aegis-ui-icon">' . self::icon( $icon ) . '</span>' : '',
			esc_html( $title ),
			esc_html( $message ),
			$action_html
		);
	}

	/**
	 * Toolbar above a list screen: search, a Tools menu and the add button.
	 *
	 * Every list screen (Modals, Hooks, Code Snippets, Presets) prints this, so they look the same.
	 * With `locked` true, all three controls stay in place but disabled, for features that need Aegis Pro.
	 *
	 * @since 1.2.0
	 *
	 * @param array{search_id: string, search_label: string, add_label: string, add_url?: string, add_class?: string, tools_html?: string, extra_html?: string, locked?: bool} $args Toolbar settings. `tools_html` and `extra_html` are already-escaped markup: menu items for the Tools menu, and anything printed after the add button.
	 * @return string Escaped markup.
	 */
	public static function list_toolbar( array $args ): string {
		$locked = ! empty( $args['locked'] );
		$tools  = (string) ( $args['tools_html'] ?? '' );
		$label  = (string) $args['search_label'];
		$id     = (string) $args['search_id'];

		$out  = '<div class="aegis-ui-toolbar">';
		$out .= '<div class="aegis-ui-scope aegis-ui-scope--search">';
		$out .= '<label class="screen-reader-text" for="' . esc_attr( $id ) . '">' . esc_html( $label ) . '</label>' . self::icon( 'search' );
		$out .= '<input type="search" id="' . esc_attr( $id ) . '" class="aegis-ui-input aegis-search-input" placeholder="' . esc_attr( $label ) . '"' . ( $locked ? ' disabled' : '' ) . '>';
		$out .= '</div><div class="aegis-ui-toolbar-actions">';

		$tools_button = self::icon( 'admin-tools' ) . esc_html__( 'Tools', 'aegis-dash' ) . '<span class="dashicons dashicons-arrow-down-alt2 aegis-ui-caret" aria-hidden="true"></span>';

		if ( $locked || $tools === '' ) {
			$out .= '<button type="button" class="button aegis-ui-btn" disabled>' . $tools_button . '</button>';
		} else {
			$out .= '<div class="aegis-ui-menu-wrap"><button type="button" class="button aegis-ui-btn" data-ui-menu aria-haspopup="true" aria-expanded="false">' . $tools_button . '</button>';
			$out .= '<div class="aegis-ui-menu" role="menu" hidden>' . $tools . '</div></div>';
		}

		$out .= self::add_button( (string) $args['add_label'], (string) ( $args['add_url'] ?? '' ), (string) ( $args['add_class'] ?? '' ), $locked );
		$out .= (string) ( $args['extra_html'] ?? '' );

		return $out . '</div></div>';
	}

	/**
	 * Primary "Add …" button, disabled when the feature needs Aegis Pro.
	 *
	 * @since 1.2.0
	 *
	 * @param string $label  Button text.
	 * @param string $url    Link target. Ignored when locked.
	 * @param string $class_name Extra classes.
	 * @param bool   $locked Whether to show it disabled.
	 * @return string Escaped markup.
	 */
	public static function add_button( string $label, string $url = '', string $class_name = '', bool $locked = false ): string {
		$classes = trim( 'button button-primary aegis-ui-btn ' . $class_name );

		if ( $locked ) {
			return '<button type="button" class="' . esc_attr( $classes ) . '" disabled>' . self::icon( 'plus-alt2' ) . esc_html( $label ) . '</button>';
		}

		return '<a href="' . esc_url( $url ) . '" class="' . esc_attr( $classes ) . '">' . self::icon( 'plus-alt2' ) . esc_html( $label ) . '</a>';
	}

	/**
	 * Toggle setting row.
	 *
	 * @param string $name     Input name.
	 * @param bool   $checked  Current value.
	 * @param string $title    Label.
	 * @param string $desc     Help text.
	 * @param bool   $disabled Whether the switch is locked.
	 */
	public static function toggle( string $name, bool $checked, string $title, string $desc = '', bool $disabled = false ): string {
		return sprintf(
			'<div class="aegis-ui-setting"><div><strong>%1$s</strong>%2$s</div><label class="aegis-ui-switch"><input type="checkbox" name="%3$s" value="1" aria-label="%1$s"%4$s%5$s><span></span></label></div>',
			esc_html( $title ),
			$desc !== '' ? '<small>' . esc_html( $desc ) . '</small>' : '',
			esc_attr( $name ),
			$checked ? ' checked' : '',
			$disabled ? ' disabled' : ''
		);
	}
}
