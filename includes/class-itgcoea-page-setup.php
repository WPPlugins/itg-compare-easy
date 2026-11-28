<?php
/**
 * ITGCOEA_Page_Setup — helper class for resolving the compare page URL.
 * Auto-creation of the page is disabled — the user creates the page manually,
 * then supplies its ID via the itgcoea_compare_page_id filter or the
 * itgcoea_page_id option.
 *
 * @package ITG_Compare_Easy
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class ITGCOEA_Page_Setup {

	const OPTION = 'itgcoea_page_id';

	public static function migrate_legacy_option(): void {
		if ( false !== get_option( self::OPTION, false ) ) {
			return;
		}

		$legacy_page_id = absint( get_option( 'itg_cmp_page_id', 0 ) );
		if ( $legacy_page_id ) {
			add_option( self::OPTION, $legacy_page_id );
		}
	}

	public static function get_page_id(): int {
		return (int) get_option( self::OPTION, 0 );
	}

	/**
	 * URL of the compare page.
	 * Read from the itgcoea_page_id option or the itgcoea_compare_page_id filter.
	 */
	public static function get_page_url(): string {
		$id  = (int) apply_filters( 'itgcoea_compare_page_id', self::get_page_id() );
		$url = $id ? (string) get_permalink( $id ) : home_url( '/compare/' );

		/**
		 * Filter the resolved compare page URL.
		 *
		 * @param string $url Compare page URL.
		 * @param int    $id  Configured page ID (0 when unset).
		 */
		return (string) apply_filters( 'itgcoea_compare_page_url', $url, $id );
	}
}
