<?php
/**
 * Admin notices for active plugins with disabled Aegis integrations.
 *
 * @package Aegis\Plugin\Integrations
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Integrations;

use function __;
use function add_action;
use function admin_url;
use function check_ajax_referer;
use function current_user_can;
use function esc_attr;
use function esc_html;
use function esc_url;
use function function_exists;
use function get_current_screen;
use function get_user_meta;
use function get_current_user_id;
use function in_array;
use function sanitize_key;
use function sprintf;
use function str_ends_with;
use function update_user_meta;
use function wp_create_nonce;
use function wp_json_encode;
use function wp_send_json_error;
use function wp_send_json_success;
use function wp_unslash;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows one admin notice per active plugin whose integration toggle is off.
 */
final class Notices {

	public const DISMISS_META_PREFIX = 'aegis_integration_notice_dismissed_';

	public const AJAX_ACTION = 'aegis_dismiss_integration_notice';

	/**
	 * How long a dismissal hides one integration's notice.
	 */
	public const DISMISS_SECONDS = 15 * DAY_IN_SECONDS;

	/**
	 * Initializes.
	 *
	 * @return void
	 */
	public function init(): void {
		add_action( 'admin_notices', array( $this, 'render_notices' ) );
		add_action( 'wp_ajax_' . self::AJAX_ACTION, array( $this, 'ajax_dismiss' ) );
	}

	/**
	 * Render one notice per pending integration on admin screens.
	 */
	public function render_notices(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// The screen id ends with the menu slug, so no request value is read here.
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		if ( $screen && ( str_ends_with( $screen->id, 'aegis-integrations' ) || str_ends_with( $screen->id, 'aegis-connectors' ) ) ) {
			return;
		}

		$pending = $this->get_pending_integrations();

		if ( $pending === array() ) {
			return;
		}

		$nonce = wp_create_nonce( 'aegis_settings_nonce' );

		foreach ( $pending as $integration ) {
			?>
			<div class="notice notice-warning is-dismissible aegis-integration-notice" data-aegis-integration="<?php echo esc_attr( $integration['key'] ); ?>">
				<p>
					<strong><?php esc_html_e( 'Aegis Integrations', 'aegis-dash' ); ?></strong>
					<?php
					echo esc_html(
						sprintf(
							/* translators: %s: plugin name */
							__( '%s is active and not connected to Aegis.', 'aegis-dash' ),
							$integration['label']
						)
					);
					?>
					<a href="<?php echo esc_url( $this->get_settings_url( $integration ) ); ?>">
						<?php esc_html_e( 'Manage integrations', 'aegis-dash' ); ?>
					</a>
				</p>
			</div>
			<?php
		}
		?>
		<script>
		( function () {
			const nonce = <?php echo wp_json_encode( $nonce ); ?>;

			document.addEventListener( 'click', function ( event ) {
				const button = event.target.closest( '.aegis-integration-notice .notice-dismiss' );

				if ( ! button ) {
					return;
				}

				const notice = button.closest( '.aegis-integration-notice' );
				const key = notice ? notice.getAttribute( 'data-aegis-integration' ) : '';

				if ( ! key ) {
					return;
				}

				const body = new URLSearchParams( {
					action: <?php echo wp_json_encode( self::AJAX_ACTION ); ?>,
					nonce: nonce,
					key: key,
				} );

				fetch( ajaxurl, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
					body: body.toString(),
				} );
			} );
		} )();
		</script>
		<?php
	}

	/**
	 * AJAX handler — snooze one integration notice for the current user.
	 */
	public function ajax_dismiss(): void {
		if ( ! check_ajax_referer( 'aegis_settings_nonce', 'nonce', false ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed.', 'aegis-dash' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'aegis-dash' ) ) );
		}

		$key = isset( $_POST['key'] ) ? sanitize_key( wp_unslash( (string) $_POST['key'] ) ) : '';

		if ( $key === '' || Registry::get( $key ) === null ) {
			wp_send_json_error( array( 'message' => __( 'No integration specified.', 'aegis-dash' ) ) );
		}

		update_user_meta( get_current_user_id(), self::DISMISS_META_PREFIX . $key, time() );

		wp_send_json_success( array( 'message' => __( 'Notice dismissed.', 'aegis-dash' ) ) );
	}

	/**
	 * Integrations that are active but disabled and not dismissed.
	 *
	 * @return array<int, array{key: string, label: string, section: string}>
	 */
	private function get_pending_integrations(): array {
		$pending = array();
		$user_id = get_current_user_id();

		foreach ( Registry::get_all() as $integration ) {
			$key = $integration['key'];

			if ( in_array( $key, array( 'bunny_cdn', 'google_maps' ), true ) ) {
				continue;
			}

			if ( ! Registry::is_plugin_active( $key ) ) {
				continue;
			}

			if ( Settings::is_integration_enabled( $key ) ) {
				continue;
			}

			if ( $this->is_dismissed( $user_id, $key ) ) {
				continue;
			}

			$pending[] = array(
				'key'     => $key,
				'label'   => $integration['label'],
				'section' => $integration['section'],
			);
		}

		return $pending;
	}

	/**
	 * Whether this user dismissed the notice within the snooze window.
	 *
	 * Older saves stored "1" instead of a timestamp. Those count as expired.
	 *
	 * @param int    $user_id User ID.
	 * @param string $key     Integration key.
	 */
	private function is_dismissed( int $user_id, string $key ): bool {
		$dismissed_at = (int) get_user_meta( $user_id, self::DISMISS_META_PREFIX . $key, true );

		if ( $dismissed_at <= 1 ) {
			return false;
		}

		return ( time() - $dismissed_at ) < self::DISMISS_SECONDS;
	}

	/**
	 * Build deep-link URL to a specific integration toggle.
	 *
	 * @param array{key: string, label: string, section: string} $integration Integration row.
	 */
	private function get_settings_url( array $integration ): string {
		$page = in_array( $integration['key'], array( 'bunny_cdn', 'google_maps' ), true )
			? 'aegis-connectors'
			: 'aegis-integrations';

		$hash = $page === 'aegis-connectors'
			? Registry::tab_id( $integration['key'] )
			: Registry::section_id_for_plugin( $integration['key'] );

		return admin_url(
			sprintf(
				'admin.php?page=%s#%s',
				$page,
				rawurlencode( $hash )
			)
		);
	}
}
