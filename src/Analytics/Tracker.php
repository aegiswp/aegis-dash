<?php
/**
 * Analytics Tracker
 *
 * Outputs analytics tracking scripts on the frontend. All configuration
 * is rendered as inline <script> tags — zero enqueued JS files from the
 * theme. External libraries load with async/defer attributes.
 *
 * Providers: GA4, GTM, Clarity, Plausible, Fathom, Matomo, with basic GDPR options.
 * Add-ons extend it through the aegis_analytics_* hooks.
 *
 * @package Aegis\Plugin\Analytics
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Analytics;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use function add_action;
use function apply_filters;
use function do_action;
use function current_user_can;
use function defined;
use function esc_attr;
use function esc_url;
use function is_admin;
use function is_string;
use function rawurlencode;
use function sanitize_text_field;
use function wp_json_encode;
use function wp_parse_url;
use function wp_unslash;


/**
 * Prints analytics provider snippets, consent defaults, and the data layer.
 */
class Tracker {

	/**
	 * Cached settings.
	 *
	 * @var array|null
	 */
	private ?array $settings = null;

	/**
	 * Whether the GTM noscript iframe was printed on wp_body_open.
	 *
	 * @var bool
	 */
	private bool $gtm_noscript_printed = false;

	/**
	 * Initialize hooks.
	 *
	 * @return void
	 */
	public function init(): void {
		if ( is_admin() ) {
			return;
		}

		add_action( 'wp_head', array( $this, 'render_dns_prefetch' ), 0 );
		add_action( 'wp_head', array( $this, 'render_head_early' ), 1 );
		add_action( 'wp_head', array( $this, 'render_head_scripts' ), 5 );
		add_action( 'wp_body_open', array( $this, 'render_body_open' ) );
		add_action( 'wp_footer', array( $this, 'render_footer_scripts' ), 20 );
	}

	/**
	 * Get settings (cached).
	 *
	 * @return array
	 */
	public function get_settings(): array {
		if ( $this->settings === null ) {
			$this->settings = Settings::get_settings();
		}

		return $this->settings;
	}

	/**
	 * Check if any analytics are enabled.
	 *
	 * @return bool
	 */
	private function has_any_enabled(): bool {
		$s = $this->get_settings();

		$has = ! empty( $s['ga4_enabled'] )
			|| ! empty( $s['gtm_enabled'] )
			|| ! empty( $s['clarity_enabled'] )
			|| ! empty( $s['plausible_enabled'] )
			|| ! empty( $s['fathom_enabled'] )
			|| ! empty( $s['matomo_enabled'] );

		/**
		 * Filters whether any analytics provider is enabled.
		 *
		 * Add-ons return true when one of their own providers is on.
		 *
		 * @since 1.2.0
		 *
		 * @param bool                 $has Whether a built-in provider is enabled.
		 * @param array<string, mixed> $s   Analytics settings.
		 */
		return (bool) apply_filters( 'aegis_analytics_has_provider', $has, $s );
	}

	/**
	 * Check if scripts should load on this request.
	 *
	 * @return bool
	 */
	private function should_load(): bool {
		if ( ! $this->has_any_enabled() ) {
			return false;
		}

		$s = $this->get_settings();

		/**
		 * Filters whether administrators load analytics scripts, for example in a debug mode.
		 *
		 * @since 1.2.0
		 *
		 * @param bool                 $load Whether administrators load the scripts. Default false.
		 * @param array<string, mixed> $s    Analytics settings.
		 */
		$debug_admin = (bool) apply_filters( 'aegis_analytics_load_for_admins', false, $s ) && current_user_can( 'manage_options' );

		if ( current_user_can( 'manage_options' ) && ! $debug_admin ) {
			return false;
		}

		// Respect Do Not Track and Global Privacy Control (administrators allowed by the filter above still load).
		if ( ! empty( $s['gdpr_respect_dnt'] ) && ! $debug_admin ) {
			$dnt = sanitize_text_field( wp_unslash( $_SERVER['HTTP_DNT'] ?? '' ) );
			$gpc = sanitize_text_field( wp_unslash( $_SERVER['HTTP_SEC_GPC'] ?? '' ) );
			if ( $dnt === '1' || $gpc === '1' ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Check if Complianz integration is active.
	 *
	 * @return bool
	 */
	private function is_complianz_active(): bool {
		$s = $this->get_settings();

		return ! empty( $s['gdpr_complianz'] ) && defined( 'CMPLZ_VERSION' );
	}

	/**
	 * Get the script type attribute for Complianz integration.
	 *
	 * @return string 'text/javascript' or 'text/plain' when Complianz manages consent.
	 */
	public function get_script_type(): string {
		if ( $this->is_complianz_active() && ! empty( $this->get_settings()['gdpr_consent_required'] ) ) {
			return 'text/plain';
		}

		return 'text/javascript';
	}

	/**
	 * Get Complianz data attributes for a script tag.
	 *
	 * @param string $service  Complianz service name (e.g., 'google-analytics').
	 * @param string $category Complianz category (default: 'statistics').
	 *
	 * @return string HTML attributes string.
	 */
	public function get_complianz_attrs( string $service, string $category = 'statistics' ): string {
		if ( ! $this->is_complianz_active() || empty( $this->get_settings()['gdpr_consent_required'] ) ) {
			return '';
		}

		return ' data-service="' . esc_attr( $service ) . '" data-category="' . esc_attr( $category ) . '"';
	}

	// -------------------------------------------------------------------------
	// DNS Prefetch (wp_head priority 0)
	// -------------------------------------------------------------------------

	/**
	 * Output DNS prefetch hints for enabled external domains.
	 *
	 * @return void
	 */
	public function render_dns_prefetch(): void {
		if ( ! $this->should_load() ) {
			return;
		}

		$s       = $this->get_settings();
		$domains = array();

		if ( ( ! empty( $s['ga4_enabled'] ) && ! empty( $s['ga4_measurement_id'] ) )
			|| ( ! empty( $s['gtm_enabled'] ) && ! empty( $s['gtm_container_id'] ) )
		) {
			$domains[] = '//www.googletagmanager.com';
		}

		// Clarity.
		if ( ! empty( $s['clarity_enabled'] ) ) {
			$clarity_id = Settings::normalize_clarity_project_id( (string) ( $s['clarity_project_id'] ?? '' ) );
			if ( $clarity_id !== '' ) {
				$domains[] = '//www.clarity.ms';
			}
		}

		// Plausible — prefetch cloud or custom script host.
		if ( ! empty( $s['plausible_enabled'] ) ) {
			$plausible_domain = Settings::normalize_plausible_domain( (string) ( $s['plausible_domain'] ?? '' ) );
			if ( $plausible_domain !== '' ) {
				$script_url = Settings::normalize_plausible_script_url( (string) ( $s['plausible_script_url'] ?? '' ) );
				if ( $script_url !== '' ) {
					$host = wp_parse_url( $script_url, PHP_URL_HOST );
					if ( is_string( $host ) && $host !== '' ) {
						$domains[] = '//' . $host;
					}
				} else {
					$domains[] = '//plausible.io';
				}
			}
		}

		// Fathom — prefetch cloud or custom script host.
		if ( ! empty( $s['fathom_enabled'] ) ) {
			$fathom_id = Settings::normalize_fathom_site_id( (string) ( $s['fathom_site_id'] ?? '' ) );
			if ( $fathom_id !== '' ) {
				$script_url = Settings::normalize_fathom_script_url( (string) ( $s['fathom_script_url'] ?? '' ) );
				if ( $script_url !== '' ) {
					$host = wp_parse_url( $script_url, PHP_URL_HOST );
					if ( is_string( $host ) && $host !== '' ) {
						$domains[] = '//' . $host;
					}
				} else {
					$domains[] = '//cdn.usefathom.com';
				}
			}
		}

		// Matomo (self-hosted — prefetch the configured host).
		if ( ! empty( $s['matomo_enabled'] ) ) {
			$matomo_url = Settings::normalize_matomo_url( (string) ( $s['matomo_url'] ?? '' ) );
			$matomo_id  = Settings::normalize_matomo_site_id( (string) ( $s['matomo_site_id'] ?? '' ) );
			if ( $matomo_url !== '' && $matomo_id !== '' ) {
				$host = wp_parse_url( $matomo_url, PHP_URL_HOST );
				if ( is_string( $host ) && $host !== '' ) {
					$domains[] = '//' . $host;
				}
			}
		}

		/**
		 * Filters the domains printed as DNS prefetch hints.
		 *
		 * @since 1.2.0
		 *
		 * @param array<int, string>   $domains Protocol-relative domains such as '//example.com'.
		 * @param array<string, mixed> $s       Analytics settings.
		 */
		$domains = (array) apply_filters( 'aegis_analytics_prefetch_domains', $domains, $s );

		$domains = array_unique( $domains );

		foreach ( $domains as $domain ) {
			echo '<link rel="dns-prefetch" href="' . esc_attr( $domain ) . '">' . "\n";
		}
	}

	// -------------------------------------------------------------------------
	// Head Early (wp_head priority 1)
	// -------------------------------------------------------------------------

	/**
	 * Output early head scripts through the aegis_analytics_head_early action.
	 *
	 * @return void
	 */
	public function render_head_early(): void {
		if ( ! $this->should_load() ) {
			return;
		}

		$s = $this->get_settings();

		/**
		 * Fires early in wp_head (priority 1), before any provider script, once analytics may load.
		 *
		 * Add-ons print consent defaults or a data layer here.
		 *
		 * @since 1.2.0
		 *
		 * @param array<string, mixed> $s       Analytics settings.
		 * @param Tracker              $tracker This tracker.
		 */
		do_action( 'aegis_analytics_head_early', $s, $this );
	}

	// -------------------------------------------------------------------------
	// Head Scripts (wp_head priority 5)
	// -------------------------------------------------------------------------

	/**
	 * Output head scripts: GA4, GTM, Clarity, Plausible, Fathom, Matomo.
	 *
	 * @return void
	 */
	public function render_head_scripts(): void {
		if ( ! $this->should_load() ) {
			return;
		}

		$s = $this->get_settings();

		// GA4.
		if ( ! empty( $s['ga4_enabled'] ) && ! empty( $s['ga4_measurement_id'] ) ) {
			$this->render_ga4();
		}

		// GTM head snippet.
		if ( ! empty( $s['gtm_enabled'] ) && ! empty( $s['gtm_container_id'] ) ) {
			$this->render_gtm_head();
		}

		// Clarity (Microsoft recommends <head>; script is async).
		if ( ! empty( $s['clarity_enabled'] ) ) {
			$clarity_id = Settings::normalize_clarity_project_id( (string) ( $s['clarity_project_id'] ?? '' ) );
			if ( $clarity_id !== '' ) {
				$this->render_clarity( $clarity_id );
			}
		}

		// Plausible (official snippet goes in <head> with defer).
		if ( ! empty( $s['plausible_enabled'] ) ) {
			$plausible_domain = Settings::normalize_plausible_domain( (string) ( $s['plausible_domain'] ?? '' ) );
			if ( $plausible_domain !== '' ) {
				$this->render_plausible( $plausible_domain );
			}
		}

		// Fathom (official snippet goes in <head> with defer).
		if ( ! empty( $s['fathom_enabled'] ) ) {
			$fathom_id = Settings::normalize_fathom_site_id( (string) ( $s['fathom_site_id'] ?? '' ) );
			if ( $fathom_id !== '' ) {
				$this->render_fathom( $fathom_id );
			}
		}

		// Matomo (tracking bootstrap in <head>).
		if ( ! empty( $s['matomo_enabled'] ) ) {
			$matomo_url = Settings::normalize_matomo_url( (string) ( $s['matomo_url'] ?? '' ) );
			$matomo_id  = Settings::normalize_matomo_site_id( (string) ( $s['matomo_site_id'] ?? '' ) );
			if ( $matomo_url !== '' && $matomo_id !== '' ) {
				$this->render_matomo( $matomo_url, $matomo_id );
			}
		}

		/**
		 * Fires after the built-in providers print in wp_head (priority 5).
		 *
		 * @since 1.2.0
		 *
		 * @param array<string, mixed> $s       Analytics settings.
		 * @param Tracker              $tracker This tracker.
		 */
		do_action( 'aegis_analytics_head_scripts', $s, $this );
	}

	// -------------------------------------------------------------------------
	// Body Open (wp_body_open)
	// -------------------------------------------------------------------------

	/**
	 * Output body open scripts: GTM noscript iframe.
	 *
	 * @return void
	 */
	public function render_body_open(): void {
		if ( ! $this->should_load() ) {
			return;
		}

		$s = $this->get_settings();

		if ( ! empty( $s['gtm_enabled'] ) && ! empty( $s['gtm_container_id'] ) ) {
			// Noscript fallback cannot participate in Complianz script blocking.
			if ( ! ( $this->is_complianz_active() && ! empty( $s['gdpr_consent_required'] ) ) ) {
				$this->render_gtm_body();
			}
		}
	}

	// -------------------------------------------------------------------------
	// Footer Scripts (wp_footer priority 20)
	// -------------------------------------------------------------------------

	/**
	 * Output footer scripts: GTM noscript fallback, Debug.
	 *
	 * @return void
	 */
	public function render_footer_scripts(): void {
		if ( ! $this->should_load() ) {
			return;
		}

		$s = $this->get_settings();

		// GTM noscript fallback when the theme skipped wp_body_open.
		if ( ! empty( $s['gtm_enabled'] ) && ! empty( $s['gtm_container_id'] ) && ! $this->gtm_noscript_printed ) {
			if ( ! ( $this->is_complianz_active() && ! empty( $s['gdpr_consent_required'] ) ) ) {
				$this->render_gtm_body();
			}
		}

		/**
		 * Fires in wp_footer (priority 20), after the GTM noscript fallback.
		 *
		 * @since 1.2.0
		 *
		 * @param array<string, mixed> $s       Analytics settings.
		 * @param Tracker              $tracker This tracker.
		 */
		do_action( 'aegis_analytics_footer_scripts', $s, $this );
	}

	// =========================================================================
	// Provider Renderers
	// =========================================================================

	/**
	 * Render GA4 tracking code.
	 *
	 * @return void
	 */
	private function render_ga4(): void {
		$s   = $this->get_settings();
		$url = $this->get_ga4_script_url();

		$type  = $this->get_script_type();
		$cmplz = $this->get_complianz_attrs( 'google-analytics' );

		// External library — async.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $cmplz comes from get_complianz_attrs(), which escapes each attribute.
		echo '<script type="' . esc_attr( $type ) . '" async src="' . esc_url( $url ) . '"' . $cmplz . '></script>' . "\n";

		// Inline config. GA4 anonymizes IPs by default; this flag keeps the legacy gtag option for older setups.
		$anon   = ! empty( $s['ga4_anonymize_ip'] ) ? "'anonymize_ip':true" : '';
		$config = $anon ? ',{' . $anon . '}' : '';

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $cmplz comes from get_complianz_attrs(), which escapes each attribute.
		echo '<script type="' . esc_attr( $type ) . '"' . $cmplz . '>' . "\n";
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- the ID is JSON-encoded for JavaScript; $config is a fixed string.
		echo "window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config'," . wp_json_encode( (string) $s['ga4_measurement_id'] ) . $config . ");\n";
		echo '</script>' . "\n";
	}

	/**
	 * Get the GA4 script URL.
	 *
	 * @return string
	 */
	private function get_ga4_script_url(): string {
		$s = $this->get_settings();

		return 'https://www.googletagmanager.com/gtag/js?id=' . rawurlencode( (string) $s['ga4_measurement_id'] );
	}

	/**
	 * Render GTM head snippet.
	 *
	 * Uses the official loader pattern so the container ID is always appended.
	 *
	 * @return void
	 */
	private function render_gtm_head(): void {
		$s   = $this->get_settings();
		$id  = (string) $s['gtm_container_id'];
		$src = $this->get_gtm_js_base_url();

		if ( $id === '' || $src === '' ) {
			return;
		}

		$type  = $this->get_script_type();
		$cmplz = $this->get_complianz_attrs( 'google-tag-manager' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $cmplz comes from get_complianz_attrs(), which escapes each attribute; script bodies use fixed strings and wp_json_encode().
		echo '<script type="' . esc_attr( $type ) . '"' . $cmplz . '>' . "\n";
		echo '(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({\'gtm.start\':new Date().getTime(),event:\'gtm.js\'});';
		echo 'var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!=\'dataLayer\'?\'&l=\'+l:\'\',u=' . wp_json_encode( $src ) . ';';
		echo 'j.async=true;j.src=u+(u.indexOf(\'?\')>=0?\'&\':\'?\')+\'id=\'+i+dl;';
		echo 'f.parentNode.insertBefore(j,f);})(window,document,\'script\',\'dataLayer\',' . wp_json_encode( $id ) . ');' . "\n";
		echo '</script>' . "\n";
	}

	/**
	 * Base URL for gtm.js, without the container id query arg.
	 */
	private function get_gtm_js_base_url(): string {
		return 'https://www.googletagmanager.com/gtm.js';
	}

	/**
	 * Render GTM noscript iframe (body open / footer fallback).
	 *
	 * @return void
	 */
	private function render_gtm_body(): void {
		$s  = $this->get_settings();
		$id = (string) $s['gtm_container_id'];

		if ( $id === '' ) {
			return;
		}

		$this->gtm_noscript_printed = true;

		echo '<noscript><iframe src="' . esc_url( 'https://www.googletagmanager.com/ns.html?id=' . rawurlencode( $id ) ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n";
	}

	/**
	 * Render Microsoft Clarity snippet (official async head loader).
	 *
	 * @param string $project_id Normalized Clarity Project ID.
	 * @return void
	 */
	private function render_clarity( string $project_id ): void {
		if ( $project_id === '' ) {
			return;
		}

		$type  = $this->get_script_type();
		$cmplz = $this->get_complianz_attrs( 'clarity' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $cmplz comes from get_complianz_attrs(), which escapes each attribute; script bodies use fixed strings and wp_json_encode().
		echo '<script type="' . esc_attr( $type ) . '"' . $cmplz . '>' . "\n";
		echo '(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};';
		echo "t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;";
		echo 'y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);';
		echo "})(window,document,'clarity','script'," . wp_json_encode( $project_id ) . ");\n";
		echo '</script>' . "\n";
	}

	/**
	 * Render Plausible Analytics script tag (official defer head snippet).
	 *
	 * @param string $domain Normalized data-domain value.
	 * @return void
	 */
	private function render_plausible( string $domain ): void {
		if ( $domain === '' ) {
			return;
		}

		$s = $this->get_settings();

		$script_url = Settings::normalize_plausible_script_url( (string) ( $s['plausible_script_url'] ?? '' ) );
		if ( $script_url === '' ) {
			$script_url = 'https://plausible.io/js/script.js';
		}

		$type  = $this->get_script_type();
		$cmplz = $this->get_complianz_attrs( 'plausible' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $cmplz comes from get_complianz_attrs(), which escapes each attribute; script bodies use fixed strings and wp_json_encode().
		echo '<script type="' . esc_attr( $type ) . '" defer data-domain="' . esc_attr( $domain ) . '" src="' . esc_url( $script_url ) . '"' . $cmplz . '></script>' . "\n";
	}

	/**
	 * Render Fathom Analytics script tag (official defer head snippet).
	 *
	 * @param string $site_id Normalized Fathom Site ID.
	 * @return void
	 */
	private function render_fathom( string $site_id ): void {
		if ( $site_id === '' ) {
			return;
		}

		$s = $this->get_settings();

		$script_url = Settings::normalize_fathom_script_url( (string) ( $s['fathom_script_url'] ?? '' ) );
		if ( $script_url === '' ) {
			$script_url = 'https://cdn.usefathom.com/script.js';
		}

		$type  = $this->get_script_type();
		$cmplz = $this->get_complianz_attrs( 'fathom' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $cmplz comes from get_complianz_attrs(), which escapes each attribute; script bodies use fixed strings and wp_json_encode().
		echo '<script type="' . esc_attr( $type ) . '" src="' . esc_url( $script_url ) . '" data-site="' . esc_attr( $site_id ) . '" defer' . $cmplz . '></script>' . "\n";
	}

	/**
	 * Render Matomo tracking code (head bootstrap).
	 *
	 * @param string $url     Normalized Matomo instance URL (no trailing slash).
	 * @param string $site_id Normalized numeric site ID.
	 * @return void
	 */
	private function render_matomo( string $url, string $site_id ): void {
		if ( $url === '' || $site_id === '' ) {
			return;
		}

		$s    = $this->get_settings();
		$anon = ! empty( $s['matomo_privacy_mode'] );

		$type  = $this->get_script_type();
		$cmplz = $this->get_complianz_attrs( 'matomo' );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $cmplz comes from get_complianz_attrs(), which escapes each attribute; script bodies use fixed strings and wp_json_encode().
		echo '<script type="' . esc_attr( $type ) . '"' . $cmplz . '>' . "\n";
		echo "var _paq=window._paq=window._paq||[];\n";
		if ( $anon ) {
			echo "_paq.push(['setDoNotTrack',true]);\n";
			echo "_paq.push(['disableCookies']);\n";
		}
		echo "_paq.push(['trackPageView']);\n";
		echo "_paq.push(['enableLinkTracking']);\n";
		echo '(function(){var u=' . wp_json_encode( $url . '/' ) . ";\n";
		echo "_paq.push(['setTrackerUrl',u+'matomo.php']);\n";
		echo '_paq.push([\'setSiteId\',' . wp_json_encode( (int) $site_id ) . "]);\n";
		echo "var d=document,g=d.createElement('script'),s=d.getElementsByTagName('script')[0];\n";
		echo "g.type='text/javascript';g.async=true;g.src=u+'matomo.js';s.parentNode.insertBefore(g,s);})();\n";
		echo '</script>' . "\n";
	}
}
