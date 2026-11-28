<?php
/**
 * ITGCOEA_Cookie — CRUD for the compare-list cookie.
 *
 * Cookie: itgcoea_items = JSON [ product_id, product_id, ... ]
 * TTL: 1 day (configurable via itgcoea_cookie_days).
 *
 * @package ITG_Compare_Easy
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class ITGCOEA_Cookie {

	const DEFAULT_TTL_DAYS = 1;

	public static function init(): void {
		// No boot action — the cookie is read on every request.
	}

	/** Get the array of product IDs from the cookie. */
	public static function get_items(): array {
		$cookie_name = isset( $_COOKIE[ ITGCOEA_COOKIE ] )
			? ITGCOEA_COOKIE
			: ITGCOEA_LEGACY_COOKIE;
		if ( ! isset( $_COOKIE[ $cookie_name ] ) || ! is_string( $_COOKIE[ $cookie_name ] ) ) {
			/** Filter the resolved compare items (empty state). */
			return (array) apply_filters( 'itgcoea_items', [] );
		}
		$raw = sanitize_text_field( wp_unslash( $_COOKIE[ $cookie_name ] ) );
		$arr = json_decode( $raw );
		if ( ! is_array( $arr ) ) {
			return (array) apply_filters( 'itgcoea_items', [] );
		}
		$items = [];
		foreach ( $arr as $id ) {
			if ( ! is_int( $id ) && ( ! is_string( $id ) || 1 !== preg_match( '/^[0-9]+$/D', $id ) ) ) {
				continue;
			}
			$id = filter_var( $id, FILTER_VALIDATE_INT, [ 'options' => [ 'min_range' => 1 ] ] );
			if ( false !== $id ) {
				$items[] = $id;
			}
		}
		$items = array_values( array_unique( $items ) );

		/**
		 * Filter the resolved compare items read from the cookie.
		 *
		 * @param int[] $items Sanitised product IDs.
		 */
		return (array) apply_filters( 'itgcoea_items', $items );
	}

	/** Number of products in the compare list. */
	public static function count(): int {
		return count( self::get_items() );
	}

	/** Whether a product is in the compare list. */
	public static function has( int $product_id ): bool {
		return in_array( $product_id, self::get_items(), true );
	}

	/** Add a product. Returns false when the limit is reached. */
	public static function add( int $product_id ): bool {
		$items = self::get_items();
		$max   = (int) ITGCOEA_Settings::get( 'max_items', 4 );

		if ( in_array( $product_id, $items, true ) ) {
			return true; // Already present.
		}
		if ( $max > 0 && count( $items ) >= $max ) {
			return false; // Limit reached.
		}
		$items[] = $product_id;
		self::save( $items );
		return true;
	}

	/** Remove a product. */
	public static function remove( int $product_id ): void {
		$items = array_values( array_filter(
			self::get_items(),
			static fn( $id ) => $id !== $product_id
		) );
		self::save( $items );
	}

	/** Clear the list. */
	public static function clear(): void {
		self::save( [] );
	}

	/**
	 * Replace the whole list with the given IDs (public access to private save).
	 * Used to sync the cookie on the compare page.
	 *
	 * @param int[] $items Product IDs.
	 */
	public static function overwrite( array $items ): void {
		self::save( $items );
	}

	/** Write the array to the cookie. */
	public static function save( array $items ): void {
		// Normalise before persisting so filters and storage stay consistent.
		$items = array_values( array_unique( array_filter(
			array_map( 'absint', $items ),
			static fn( $id ) => $id > 0
		) ) );

		/**
		 * Filter the items about to be written to the compare cookie.
		 *
		 * @param int[] $items Sanitised product IDs.
		 */
		$items = (array) apply_filters( 'itgcoea_pre_save_items', $items );

		/**
		 * Fires before the compare cookie is written.
		 *
		 * @param int[] $items Product IDs being saved.
		 */
		do_action( 'itgcoea_before_save', $items );

		$days    = (int) apply_filters( 'itgcoea_cookie_days', self::DEFAULT_TTL_DAYS );
		$expires = time() + $days * DAY_IN_SECONDS;
		$value   = wp_json_encode( array_values( $items ) );

		/**
		 * Filter the cookie options passed to setcookie().
		 *
		 * @param array $options setcookie() options array.
		 * @param int[] $items   Product IDs being saved.
		 */
		$options = (array) apply_filters( 'itgcoea_cookie_options', [
			'expires'  => $expires,
			'path'     => COOKIEPATH ?: '/',
			'domain'   => COOKIE_DOMAIN ?: '',
			'secure'   => is_ssl(),
			'httponly' => false,
			'samesite' => 'Lax',
		], $items );

		setcookie( ITGCOEA_COOKIE, $value, $options );
		if ( isset( $_COOKIE[ ITGCOEA_LEGACY_COOKIE ] ) ) {
			setcookie( ITGCOEA_LEGACY_COOKIE, '', array_merge( $options, [ 'expires' => time() - HOUR_IN_SECONDS ] ) );
			unset( $_COOKIE[ ITGCOEA_LEGACY_COOKIE ] );
		}

		// Update $_COOKIE for the current request.
		$_COOKIE[ ITGCOEA_COOKIE ] = $value;

		/**
		 * Fires after the compare cookie has been written.
		 *
		 * @param int[] $items Product IDs that were saved.
		 */
		do_action( 'itgcoea_after_save', $items );
	}
}
