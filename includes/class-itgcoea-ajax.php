<?php
/**
 * ITGCOEA_Ajax — AJAX endpoints for the compare plugin.
 *
 * Actions:
 *   itgcoea_toggle  — add/remove a product
 *   itgcoea_remove  — remove a specific product
 *   itgcoea_clear   — clear the list
 *   itgcoea_count   — get the count
 *
 * @package ITG_Compare_Easy
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class ITGCOEA_Ajax {

	public static function init(): void {
		$actions = [ 'toggle', 'remove', 'clear', 'count' ];
		foreach ( $actions as $action ) {
			add_action( 'wp_ajax_itgcoea_' . $action,        [ __CLASS__, 'handle_' . $action ] );
			add_action( 'wp_ajax_nopriv_itgcoea_' . $action, [ __CLASS__, 'handle_' . $action ] );
		}
	}

	// ------------------------------------------------------------------ //

	private static function verify(): void {
		if ( ! check_ajax_referer( 'itgcoea_nonce', 'nonce', false ) ) {
			wp_send_json_error( [ 'message' => __( 'Invalid nonce', 'itg-compare-easy' ) ], 403 );
		}
	}

	/**
	 * Read and validate the posted product ID.
	 * Returns 0 when the ID is missing or does not map to a real product.
	 */
	private static function product_id(): int {
		// Nonce is verified in self::verify(), which every handler calls before reaching this method.
		$raw = isset( $_POST['product_id'] ) && is_string( $_POST['product_id'] ) ? wp_unslash( $_POST['product_id'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- The nonce is checked above and digits are validated below.
		if ( '' === $raw || 1 !== preg_match( '/^[0-9]+$/D', $raw ) ) {
			return 0;
		}
		$id = (int) $raw;
		if ( $id <= 0 || ! ITGCOEA_Frontend::get_public_product( $id ) ) {
			return 0;
		}
		return $id;
	}

	private static function fail_invalid_product(): void {
		wp_send_json_error( [ 'message' => __( 'Invalid product.', 'itg-compare-easy' ) ], 400 );
	}

	// ------------------------------------------------------------------ //

	public static function handle_toggle(): void {
		self::verify();
		$id = self::product_id();
		if ( ! $id ) {
			self::fail_invalid_product();
		}
		$max = (int) ITGCOEA_Settings::get( 'max_items', 4 );

		if ( ITGCOEA_Cookie::has( $id ) ) {
			ITGCOEA_Cookie::remove( $id );
			$in_list = false;
			$message = __( 'Removed from compare', 'itg-compare-easy' );
		} else {
			$added   = ITGCOEA_Cookie::add( $id );
			$in_list = $added;
			$message = $added
				? __( 'Added to compare', 'itg-compare-easy' )
				: ITGCOEA_Frontend::get_limit_message( $max );
		}

		$product  = wc_get_product( $id );
		$response = [
			'in_list' => $in_list,
			'count'   => ITGCOEA_Cookie::count(),
			'message' => $message,
			'name'    => $product ? $product->get_name() : '',
			'thumb'   => $product ? (string) get_the_post_thumbnail_url( $id, 'thumbnail' ) : '',
		];

		/**
		 * Filter the toggle AJAX response payload.
		 *
		 * @param array $response Response data.
		 * @param int   $id       Product ID.
		 * @param bool  $in_list  Whether the product is now in the list.
		 */
		$response = (array) apply_filters( 'itgcoea_toggle_response', $response, $id, $in_list );

		/**
		 * Fires after a compare toggle has been processed.
		 *
		 * @param int  $id      Product ID.
		 * @param bool $in_list Whether the product is now in the list.
		 */
		do_action( 'itgcoea_toggled', $id, $in_list );

		wp_send_json_success( $response );
	}

	public static function handle_remove(): void {
		self::verify();
		$id = self::product_id();
		if ( ! $id ) {
			self::fail_invalid_product();
		}
		ITGCOEA_Cookie::remove( $id );

		/** Fires after a product is removed via AJAX. */
		do_action( 'itgcoea_removed', $id );

		wp_send_json_success( (array) apply_filters(
			'itgcoea_remove_response',
			[ 'count' => ITGCOEA_Cookie::count() ],
			$id
		) );
	}

	public static function handle_clear(): void {
		self::verify();
		ITGCOEA_Cookie::clear();

		/** Fires after the compare list is cleared via AJAX. */
		do_action( 'itgcoea_cleared' );

		wp_send_json_success( (array) apply_filters(
			'itgcoea_clear_response',
			[ 'count' => 0 ]
		) );
	}

	public static function handle_count(): void {
		self::verify();
		wp_send_json_success( (array) apply_filters(
			'itgcoea_count_response',
			[ 'count' => ITGCOEA_Cookie::count() ]
		) );
	}
}
