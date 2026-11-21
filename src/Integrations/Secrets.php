<?php
/**
 * Secret field masking, merge-on-save, and optional encryption helpers.
 *
 * @package Aegis\Plugin\Integrations
 * @since   1.0.0
 */

declare( strict_types=1 );

namespace Aegis\Plugin\Integrations;

use function base64_decode;
use function base64_encode;
use function hash;
use function is_string;
use function openssl_decrypt;
use function openssl_encrypt;
use function str_repeat;
use function strlen;
use function substr;
use function wp_salt;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Utilities for handling sensitive integration settings.
 */
final class Secrets {

	public const MASK_CHAR = '•';

	/**
	 * Mask a secret value for admin display. Always the same length, so the length of the secret is not revealed.
	 *
	 * @param string $value   Raw secret value.
	 * @param int    $visible Unused; kept for signature compatibility (always fully masked).
	 */
	public static function mask( string $value, int $visible = 0 ): string {
		unset( $visible );

		if ( $value === '' ) {
			return '';
		}

		return str_repeat( self::MASK_CHAR, 12 );
	}

	/**
	 * Determine whether a value is a masked placeholder.
	 *
	 * @param string $value Candidate value.
	 */
	public static function is_masked( string $value ): bool {
		if ( $value === '' ) {
			return false;
		}

		// Partial masks (e.g. ••••abcd) are placeholders from the admin UI.
		return str_contains( $value, self::MASK_CHAR );
	}

	/**
	 * Merge incoming settings with existing secrets, preserving stored values when masked or empty.
	 *
	 * @param array<string, mixed> $existing    Stored settings.
	 * @param array<string, mixed> $incoming    Submitted settings.
	 * @param array<int, string>   $secret_keys Keys that should be preserved when masked.
	 * @return array<string, mixed>
	 */
	public static function merge_on_save( array $existing, array $incoming, array $secret_keys ): array {
		$merged = $incoming;

		foreach ( $secret_keys as $key ) {
			if ( ! is_string( $key ) || ! array_key_exists( $key, $incoming ) ) {
				continue;
			}

			$incoming_value = is_string( $incoming[ $key ] ) ? $incoming[ $key ] : (string) $incoming[ $key ];

			if (
				$incoming_value === ''
				|| self::is_masked( $incoming_value )
				|| ( isset( $existing[ $key ] ) && is_string( $existing[ $key ] ) && $incoming_value === self::mask( $existing[ $key ] ) )
			) {
				if ( isset( $existing[ $key ] ) ) {
					$merged[ $key ] = $existing[ $key ];
				}
			}
		}

		return $merged;
	}

	/**
	 * Prefix of a stored, encrypted value.
	 */
	public const ENCRYPTED_PREFIX = 'aegis-enc:v1:';

	/**
	 * Whether a stored value is encrypted by encrypt().
	 *
	 * @param string $value Stored value.
	 */
	public static function is_encrypted( string $value ): bool {
		return str_starts_with( $value, self::ENCRYPTED_PREFIX );
	}

	/**
	 * Encrypt a secret for storage in the database.
	 *
	 * Uses libsodium's authenticated secretbox (XSalsa20-Poly1305) with a fresh random nonce
	 * for every value, and a key derived from the site's authentication salt. A copy of the
	 * database without wp-config.php cannot be read, and tampering is detected.
	 *
	 * @param string $value Plaintext value.
	 */
	public static function encrypt( string $value ): string {
		if ( '' === $value || self::is_encrypted( $value ) ) {
			return $value;
		}

		if ( ! function_exists( 'sodium_crypto_secretbox' ) ) {
			return $value;
		}

		try {
			$nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			$cipher = sodium_crypto_secretbox( $value, $nonce, self::key() );
		} catch ( \Throwable $e ) {
			unset( $e );

			return $value;
		}

		return self::ENCRYPTED_PREFIX . base64_encode( $nonce . $cipher );
	}

	/**
	 * Decrypt a value from encrypt(). A value that was never encrypted is returned as it is.
	 *
	 * An encrypted value that cannot be opened (for example after the site's salts changed)
	 * comes back empty, so the secret reads as "not set" and can be entered again.
	 *
	 * @param string $value Stored value.
	 */
	public static function decrypt( string $value ): string {
		if ( ! self::is_encrypted( $value ) ) {
			// Values saved by Aegis 1.0 were encrypted with AES-256-CBC and have no prefix.
			$legacy = self::decrypt_legacy( $value );

			return null !== $legacy ? $legacy : $value;
		}

		$decoded = base64_decode( substr( $value, strlen( self::ENCRYPTED_PREFIX ) ), true );

		if ( false === $decoded || strlen( $decoded ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES || ! function_exists( 'sodium_crypto_secretbox_open' ) ) {
			return '';
		}

		$nonce  = substr( $decoded, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$cipher = substr( $decoded, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
		$plain  = sodium_crypto_secretbox_open( $cipher, $nonce, self::key() );

		return is_string( $plain ) ? $plain : '';
	}

	/**
	 * Open a value from the first version of encrypt() (AES-256-CBC, no prefix).
	 *
	 * Returns null when the value is not one of those, so plain-text values pass through.
	 *
	 * @param string $value Stored value.
	 */
	private static function decrypt_legacy( string $value ): ?string {
		if ( '' === $value || strlen( $value ) < 24 || ! preg_match( '/^[A-Za-z0-9+\/]+={0,2}$/', $value ) || ! function_exists( 'openssl_decrypt' ) ) {
			return null;
		}

		$decoded = base64_decode( $value, true );

		if ( false === $decoded || 0 !== strlen( $decoded ) % 16 ) {
			return null;
		}

		$key   = hash( 'sha256', wp_salt( 'auth' ), true );
		$iv    = substr( hash( 'sha256', wp_salt( 'secure_auth' ), true ), 0, 16 );
		$plain = openssl_decrypt( $decoded, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv );

		// Real keys are printable text; random bytes that happen to unpad are not.
		return ( is_string( $plain ) && '' !== $plain && 1 === preg_match( '/^[\x20-\x7E]+$/', $plain ) ) ? $plain : null;
	}

	/**
	 * Re-encrypt a stored value in the current format. Plain-text and first-version values are
	 * upgraded; current values are returned as they are.
	 *
	 * @param string $stored Stored value.
	 */
	public static function upgrade( string $stored ): string {
		if ( '' === $stored || self::is_encrypted( $stored ) ) {
			return $stored;
		}

		return self::encrypt( self::decrypt( $stored ) );
	}

	/**
	 * Encrypt the listed keys of a settings array.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<int, string>   $keys     Secret keys.
	 * @return array<string, mixed>
	 */
	public static function encrypt_keys( array $settings, array $keys ): array {
		foreach ( $keys as $key ) {
			if ( isset( $settings[ $key ] ) && is_string( $settings[ $key ] ) ) {
				$settings[ $key ] = self::encrypt( $settings[ $key ] );
			}
		}

		return $settings;
	}

	/**
	 * Decrypt the listed keys of a settings array.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<int, string>   $keys     Secret keys.
	 * @return array<string, mixed>
	 */
	public static function decrypt_keys( array $settings, array $keys ): array {
		foreach ( $keys as $key ) {
			if ( isset( $settings[ $key ] ) && is_string( $settings[ $key ] ) ) {
				$settings[ $key ] = self::decrypt( $settings[ $key ] );
			}
		}

		return $settings;
	}

	/**
	 * Encryption key derived from the site's authentication salt.
	 */
	private static function key(): string {
		return hash_hkdf( 'sha256', wp_salt( 'auth' ), SODIUM_CRYPTO_SECRETBOX_KEYBYTES, 'aegis-secrets-v1' );
	}
}
