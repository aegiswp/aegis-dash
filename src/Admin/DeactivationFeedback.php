<?php
/**
 * Feedback dialog when an Aegis plugin is deactivated on the Plugins screen.
 *
 * Aegis and its add-ons register through the `aegis_deactivation_feedback_plugins`
 * filter. Clicking **Deactivate** on one of them opens a dialog with a reason and
 * an optional note. **Send and deactivate** posts the answer to the Atmostfear
 * Entertainment feedback endpoint, then deactivates; **Skip and deactivate** only
 * deactivates. Nothing is sent unless the person presses Send, and the site
 * address and an email address are added only when they tick those boxes.
 *
 * @package Aegis\Plugin\Admin
 * @since   1.0.3
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use function __;
use function add_action;
use function admin_url;
use function apply_filters;
use function array_key_exists;
use function check_ajax_referer;
use function current_user_can;
use function esc_attr;
use function esc_attr_e;
use function esc_html;
use function esc_html_e;
use function esc_url;
use function file_exists;
use function filemtime;
use function function_exists;
use function get_bloginfo;
use function get_current_screen;
use function get_locale;
use function home_url;
use function in_array;
use function is_array;
use function is_email;
use function mb_substr;
use function plugins_url;
use function sanitize_email;
use function sanitize_key;
use function sanitize_text_field;
use function sanitize_textarea_field;
use function wp_create_nonce;
use function wp_enqueue_script;
use function wp_enqueue_style;
use function wp_get_current_user;
use function wp_json_encode;
use function wp_localize_script;
use function wp_remote_post;
use function wp_send_json_error;
use function wp_send_json_success;
use function wp_unslash;


/**
 * Deactivation feedback for Aegis, Aegis Pro, and the Aegis add-ons.
 */
final class DeactivationFeedback {

	/**
	 * Where answers are sent. Filter: `aegis_deactivation_feedback_endpoint`.
	 */
	public const ENDPOINT = 'https://www.atmostfear-entertainment.com/wp-json/aegis-feedback/v1/submit';

	/**
	 * Privacy page linked under the form. Filter: `aegis_deactivation_feedback_privacy_url`.
	 */
	public const PRIVACY_URL = 'https://www.atmostfear-entertainment.com/legal/privacy-policy/';

	/**
	 * Longest note sent, in characters.
	 */
	private const MAX_DETAILS = 2000;

	/**
	 * Register hooks.
	 */
	public function init(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_footer', array( $this, 'render' ) );
		add_action( 'wp_ajax_aegis_deactivation_feedback', array( $this, 'ajax_send' ) );
	}

	/**
	 * Plugins that ask for feedback, keyed by plugin basename.
	 *
	 * @return array<string, array{slug: string, name: string, version: string}>
	 */
	public static function plugins(): array {
		/**
		 * Plugins that show the feedback dialog when deactivated.
		 *
		 * @param array<string, array{slug: string, name: string, version: string}> $plugins Keyed by plugin basename (`aegis-ads/aegis-ads.php`).
		 */
		$plugins = (array) apply_filters( 'aegis_deactivation_feedback_plugins', array() );
		$clean   = array();

		foreach ( $plugins as $basename => $plugin ) {
			if ( ! is_array( $plugin ) || empty( $plugin['slug'] ) || empty( $plugin['name'] ) ) {
				continue;
			}

			$clean[ (string) $basename ] = array(
				'slug'    => sanitize_key( (string) $plugin['slug'] ),
				'name'    => (string) $plugin['name'],
				'version' => (string) ( $plugin['version'] ?? '' ),
			);
		}

		return $clean;
	}

	/**
	 * Reasons offered in the dialog. A reason with a prompt shows a text field.
	 *
	 * @return array<string, array{label: string, prompt: string}>
	 */
	public static function reasons(): array {
		return array(
			'temporary'   => array(
				'label'  => __( 'I’m only deactivating it for a moment or to debug something', 'aegis-dash' ),
				'prompt' => '',
			),
			'broke'       => array(
				'label'  => __( 'It broke something or conflicted with another plugin', 'aegis-dash' ),
				'prompt' => __( 'What happened, and with which plugin or theme?', 'aegis-dash' ),
			),
			'feature'     => array(
				'label'  => __( 'It’s missing a feature I need', 'aegis-dash' ),
				'prompt' => __( 'Which feature?', 'aegis-dash' ),
			),
			'better'      => array(
				'label'  => __( 'I found a better plugin', 'aegis-dash' ),
				'prompt' => __( 'Which plugin, and what does it do better?', 'aegis-dash' ),
			),
			'not_working' => array(
				'label'  => __( 'I couldn’t get it to work', 'aegis-dash' ),
				'prompt' => __( 'What did you try?', 'aegis-dash' ),
			),
			'other'       => array(
				'label'  => __( 'Other', 'aegis-dash' ),
				'prompt' => __( 'Tell Us More', 'aegis-dash' ),
			),
		);
	}

	/**
	 * Whether this is the Plugins screen and the person may deactivate plugins.
	 */
	private function is_plugins_screen(): bool {
		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		return $screen !== null
			&& in_array( $screen->id, array( 'plugins', 'plugins-network' ), true )
			&& current_user_can( 'activate_plugins' )
			&& self::plugins() !== array();
	}

	/**
	 * Dialog script and styles, on the Plugins screen only.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue( string $hook_suffix ): void {
		if ( $hook_suffix !== 'plugins.php' || ! $this->is_plugins_screen() ) {
			return;
		}

		$css = \Aegis\Plugin\DIR . 'assets/admin/deactivation-feedback.css';
		$js  = \Aegis\Plugin\DIR . 'assets/admin/deactivation-feedback.js';

		wp_enqueue_style(
			'aegis-deactivation-feedback',
			plugins_url( 'assets/admin/deactivation-feedback.css', \Aegis\Plugin\FILE ),
			array(),
			file_exists( $css ) ? (string) filemtime( $css ) : \Aegis\Plugin\VERSION
		);

		wp_enqueue_script(
			'aegis-deactivation-feedback',
			plugins_url( 'assets/admin/deactivation-feedback.js', \Aegis\Plugin\FILE ),
			array(),
			file_exists( $js ) ? (string) filemtime( $js ) : \Aegis\Plugin\VERSION,
			true
		);

		$plugins = array();

		foreach ( self::plugins() as $basename => $plugin ) {
			$plugins[ $basename ] = $plugin['name'];
		}

		wp_localize_script(
			'aegis-deactivation-feedback',
			'aegisDeactivationFeedback',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'aegis_deactivation_feedback' ),
				'plugins' => $plugins,
				/* translators: %s: plugin name, e.g. Aegis Ads. */
				'title'   => __( 'Before you deactivate %s', 'aegis-dash' ),
				'sending' => __( 'Sending…', 'aegis-dash' ),
			)
		);
	}

	/**
	 * The dialog markup, printed once on the Plugins screen.
	 */
	public function render(): void {
		if ( ! $this->is_plugins_screen() ) {
			return;
		}

		$user        = wp_get_current_user();
		$privacy_url = (string) apply_filters( 'aegis_deactivation_feedback_privacy_url', self::PRIVACY_URL );
		?>
		<dialog id="aegis-deactivation-feedback" class="aegis-feedback" aria-labelledby="aegis-feedback-title">
			<form method="dialog" class="aegis-feedback-form">
				<div class="aegis-feedback-head">
					<h2 id="aegis-feedback-title"></h2>
					<button type="button" class="aegis-feedback-close" data-feedback="cancel">
						<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Cancel', 'aegis-dash' ); ?></span>
					</button>
				</div>

				<div class="aegis-feedback-body">
					<p><?php esc_html_e( 'If you have a moment, tell us why. It helps us decide what to fix and build next.', 'aegis-dash' ); ?></p>

					<fieldset class="aegis-feedback-reasons">
						<legend class="screen-reader-text"><?php esc_html_e( 'Reason for Deactivating', 'aegis-dash' ); ?></legend>
						<?php foreach ( self::reasons() as $key => $reason ) : ?>
							<div class="aegis-feedback-reason">
								<label>
									<input type="radio" name="aegis_feedback_reason" value="<?php echo esc_attr( $key ); ?>" />
									<?php echo esc_html( $reason['label'] ); ?>
								</label>
								<?php if ( $reason['prompt'] !== '' ) : ?>
									<textarea class="large-text" rows="3" maxlength="<?php echo esc_attr( (string) self::MAX_DETAILS ); ?>" data-reason="<?php echo esc_attr( $key ); ?>" aria-label="<?php echo esc_attr( $reason['prompt'] ); ?>" placeholder="<?php echo esc_attr( $reason['prompt'] ); ?>" hidden></textarea>
								<?php endif; ?>
							</div>
						<?php endforeach; ?>
					</fieldset>

					<div class="aegis-feedback-options">
						<label>
							<input type="checkbox" name="aegis_feedback_site" value="1" />
							<?php esc_html_e( 'Include my site address and WordPress and PHP versions', 'aegis-dash' ); ?>
						</label>
						<label>
							<input type="checkbox" name="aegis_feedback_contact" value="1" />
							<?php esc_html_e( 'You may email me about this', 'aegis-dash' ); ?>
						</label>
						<input type="email" class="regular-text" name="aegis_feedback_email" value="<?php echo esc_attr( (string) $user->user_email ); ?>" aria-label="<?php esc_attr_e( 'Email Address', 'aegis-dash' ); ?>" hidden />
					</div>

					<p class="description">
						<?php esc_html_e( 'Only what you choose here is sent to Atmostfear Entertainment: the plugin, its version, your reason, and your note.', 'aegis-dash' ); ?>
						<?php if ( $privacy_url !== '' ) : ?>
							<a href="<?php echo esc_url( $privacy_url ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Privacy Policy', 'aegis-dash' ); ?></a>
						<?php endif; ?>
					</p>
				</div>

				<div class="aegis-feedback-foot">
					<button type="button" class="button" data-feedback="cancel"><?php esc_html_e( 'Cancel', 'aegis-dash' ); ?></button>
					<span class="aegis-feedback-actions">
						<button type="button" class="button" data-feedback="skip"><?php esc_html_e( 'Skip and Deactivate', 'aegis-dash' ); ?></button>
						<button type="button" class="button button-primary" data-feedback="send" disabled><?php esc_html_e( 'Send and Deactivate', 'aegis-dash' ); ?></button>
					</span>
				</div>
			</form>
		</dialog>
		<?php
	}

	/**
	 * Relay the answer to the feedback endpoint. Always succeeds for the browser,
	 * so a failed send never stops the plugin from deactivating.
	 */
	public function ajax_send(): void {
		if ( ! check_ajax_referer( 'aegis_deactivation_feedback', 'nonce', false ) || ! current_user_can( 'activate_plugins' ) ) {
			wp_send_json_error( null, 403 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Checked above.
		$basename = isset( $_POST['plugin'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['plugin'] ) ) : '';
		$reason   = isset( $_POST['reason'] ) ? sanitize_key( wp_unslash( (string) $_POST['reason'] ) ) : '';
		$details  = isset( $_POST['details'] ) ? sanitize_textarea_field( wp_unslash( (string) $_POST['details'] ) ) : '';
		$site     = ! empty( $_POST['site'] );
		$email    = ! empty( $_POST['contact'] ) && isset( $_POST['email'] ) ? sanitize_email( wp_unslash( (string) $_POST['email'] ) ) : '';
		// phpcs:enable

		$plugins = self::plugins();

		if ( ! isset( $plugins[ $basename ] ) || ! array_key_exists( $reason, self::reasons() ) ) {
			wp_send_json_error( null, 400 );
		}

		$plugin  = $plugins[ $basename ];
		$payload = array(
			'plugin'  => $plugin['slug'],
			'name'    => $plugin['name'],
			'version' => $plugin['version'],
			'reason'  => $reason,
			'details' => mb_substr( $details, 0, self::MAX_DETAILS ),
		);

		if ( $site ) {
			$payload['site'] = array(
				'url'       => home_url( '/' ),
				'wordpress' => get_bloginfo( 'version' ),
				'php'       => PHP_VERSION,
				'locale'    => get_locale(),
			);
		}

		if ( $email !== '' && is_email( $email ) ) {
			$payload['email'] = $email;
		}

		/**
		 * Where deactivation feedback is sent.
		 *
		 * @param string $endpoint REST URL that accepts the JSON payload.
		 */
		$endpoint = (string) apply_filters( 'aegis_deactivation_feedback_endpoint', self::ENDPOINT );

		if ( $endpoint !== '' ) {
			wp_remote_post(
				$endpoint,
				array(
					'timeout'    => 3,
					'blocking'   => false,
					// The default user agent names the site; send it only when the person agreed to.
					'user-agent' => 'Aegis/' . \Aegis\Plugin\VERSION,
					'headers'    => array( 'Content-Type' => 'application/json' ),
					'body'       => (string) wp_json_encode( $payload ),
				)
			);
		}

		wp_send_json_success();
	}
}
