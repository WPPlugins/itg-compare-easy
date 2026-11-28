<?php
/**
 * ITGCOEA_Frontend — asset enqueue and button injection into WooCommerce cards.
 *
 * The compare button is intentionally NOT auto-injected anywhere: place it
 * yourself with the [itgcoea_compare_button] shortcode wherever you need it.
 *
 * @package ITG_Compare_Easy
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class ITGCOEA_Frontend {

	public static function get_limit_message( int $max ): string {
		/* translators: %d is the maximum number of products allowed in the comparison. */
		$format = _n(
			'You can compare up to %d product',
			'You can compare up to %d products',
			$max,
			'itg-compare-easy'
		);

		if ( ! is_string( $format ) || '' === $format ) {
			if ( 1 === $max ) {
				/* translators: %d is the maximum number of products allowed in the comparison. */
				$format = __( 'You can compare up to %d product', 'itg-compare-easy' );
			} else {
				/* translators: %d is the maximum number of products allowed in the comparison. */
				$format = __( 'You can compare up to %d products', 'itg-compare-easy' );
			}
		}

		if ( ! is_string( $format ) || '' === $format ) {
			$format = 1 === $max
				? 'You can compare up to %d product'
				: 'You can compare up to %d products';
		}

		return sprintf( $format, $max );
	}

	public static function get_public_product( int $id ): ?\WC_Product {
		$product = wc_get_product( $id );
		if ( ! $product || 'publish' !== $product->get_status() || post_password_required( $id ) ) {
			return null;
		}

		$parent_id = $product->get_parent_id();
		if ( $parent_id && ( 'publish' !== get_post_status( $parent_id ) || post_password_required( $parent_id ) ) ) {
			return null;
		}

		return $product;
	}

	public static function init(): void {
		// body_class: add WooCommerce classes on the compare page.
		add_filter( 'body_class', static function ( $classes ) {
			$page_id = ITGCOEA_Page_Setup::get_page_id();
			if ( $page_id && is_page( $page_id ) ) {
				$classes[] = 'woocommerce';
				$classes[] = 'woocommerce-page';
			}
			return $classes;
		} );

		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue' ] );

		// On the compare page, prune the cookie of missing products so the
		// header counter matches the real number of items in the list.
		add_action( 'template_redirect', [ __CLASS__, 'sync_cookie_on_compare_page' ] );
	}

	/**
	 * On the compare page: drop cookie entries for products that no longer
	 * exist so the header counter matches the real number of items.
	 */
	public static function sync_cookie_on_compare_page(): void {
		$page_id = ITGCOEA_Page_Setup::get_page_id();
		if ( ! $page_id || ! is_page( $page_id ) ) {
			return;
		}

		$ids = ITGCOEA_Cookie::get_items();
		if ( empty( $ids ) ) {
			return;
		}

		$valid = [];
		foreach ( $ids as $id ) {
			$product = self::get_public_product( $id );
			if ( $product ) {
				$valid[] = $id;
			}
		}

		// Rewrite the cookie only when invalid entries were found.
		if ( count( $valid ) !== count( $ids ) ) {
			ITGCOEA_Cookie::overwrite( $valid );
		}
	}

	public static function enqueue(): void {
		$assets_needed = self::current_page_needs_assets();

		/**
		 * Filter whether to enqueue the frontend assets on the current request.
		 * Defaults to pages containing a plugin shortcode/widget or the compare page.
		 *
		 * @param bool $enqueue Whether to load the compare CSS/JS.
		 */
		if ( ! apply_filters( 'itgcoea_enqueue_assets', $assets_needed ) ) {
			return;
		}

		wp_enqueue_style(
			'itgcoea-style',
			ITGCOEA_URL . 'assets/css/itg-cmp.css',
			[],
			ITGCOEA_VERSION
		);
		wp_enqueue_script(
			'itgcoea-script',
			ITGCOEA_URL . 'assets/js/itg-cmp.js',
			[ 'jquery' ],
			ITGCOEA_VERSION,
			true
		);

		$max = (int) ITGCOEA_Settings::get( 'max_items', 4 );

		/**
		 * Filter the data localized to the frontend script (itgcoeaData).
		 *
		 * @param array $data Localized data.
		 */
		$data = (array) apply_filters( 'itgcoea_localize_data', [
			'ajaxurl'       => admin_url( 'admin-ajax.php' ),
			'nonce'         => wp_create_nonce( 'itgcoea_nonce' ),
			'cookie'        => ITGCOEA_COOKIE,
			'cookieDays'    => (int) apply_filters( 'itgcoea_cookie_days', ITGCOEA_Cookie::DEFAULT_TTL_DAYS ),
			'maxItems'      => $max,
			'comparePageId' => ITGCOEA_Page_Setup::get_page_id(),
			'compareUrl'    => ITGCOEA_Page_Setup::get_page_url(),
			'legacyCookie'  => ITGCOEA_LEGACY_COOKIE,
			'enablePopup'   => (bool) ITGCOEA_Settings::get( 'enable_popup' ),
			'badgeFlash'    => (bool) ITGCOEA_Settings::get( 'enable_badge_flash' ),
			'toastPosition' => ITGCOEA_Settings::get( 'toast_position', 'top' ) === 'bottom' ? 'bottom' : 'top',
			'toastTop'      => (int) ITGCOEA_Settings::get( 'toast_top', 24 ),
			/**
			 * Filter the popup (toast) appearance as a map of CSS custom
			 * properties applied inline to the toast element, e.g.
			 * [ '--itgcoea-toast-bg' => '#111', '--itgcoea-toast-color' => '#fff' ].
			 *
			 * @param array $vars CSS custom property => value map.
			 */
			'toastVars'     => (array) apply_filters( 'itgcoea_toast_style', [] ),
			'i18n'          => [
				'add'       => __( 'Compare', 'itg-compare-easy' ),
				'added'     => __( 'In compare', 'itg-compare-easy' ),
				'removed'   => __( 'Removed from compare', 'itg-compare-easy' ),
				'error'     => __( 'Something went wrong. Please try again.', 'itg-compare-easy' ),
				/* translators: %d — max items */
				'limit'     => self::get_limit_message( $max ),
				'emptyList' => __( 'The compare list is empty.', 'itg-compare-easy' ),
			],
		] );

		wp_localize_script( 'itgcoea-script', 'itgcoeaData', $data );
	}

	private static function current_page_needs_assets(): bool {
		$compare_page_id = ITGCOEA_Page_Setup::get_page_id();
		if ( $compare_page_id && is_page( $compare_page_id ) ) {
			return true;
		}

		if ( is_product() || is_shop() || is_product_taxonomy() ) {
			return true;
		}

		if ( self::active_elementor_template_needs_assets() ) {
			return true;
		}

		if ( ! is_singular() ) {
			return false;
		}

		$post = get_post();
		if ( ! $post instanceof \WP_Post ) {
			return false;
		}

		if (
			has_shortcode( $post->post_content, 'itgcoea_compare' )
			|| has_shortcode( $post->post_content, 'itgcoea_compare_button' )
		) {
			return true;
		}

		$elementor_data = get_post_meta( $post->ID, '_elementor_data', true );
		return is_string( $elementor_data )
			&& (
				false !== strpos( $elementor_data, 'itgcoea_compare_button' )
				|| false !== strpos( $elementor_data, 'itgcoea_compare_table' )
			);
	}

	private static function active_elementor_template_needs_assets(): bool {
		if ( ! class_exists( '\ElementorPro\Plugin' ) ) {
			return false;
		}

		$elementor = \ElementorPro\Plugin::instance();
		if ( ! isset( $elementor->modules_manager ) || ! method_exists( $elementor->modules_manager, 'get_modules' ) ) {
			return false;
		}

		$theme_builder = $elementor->modules_manager->get_modules( 'theme-builder' );
		if ( ! is_object( $theme_builder ) || ! method_exists( $theme_builder, 'get_conditions_manager' ) ) {
			return false;
		}

		$conditions_manager = $theme_builder->get_conditions_manager();
		if ( ! is_object( $conditions_manager ) || ! method_exists( $conditions_manager, 'get_location_templates' ) ) {
			return false;
		}

		foreach ( [ 'header', 'footer' ] as $location ) {
			$templates = $conditions_manager->get_location_templates( $location );
			if ( ! is_array( $templates ) ) {
				continue;
			}

			foreach ( array_keys( $templates ) as $template_id ) {
				$data = get_post_meta( absint( $template_id ), '_elementor_data', true );
				if (
					is_string( $data )
					&& (
						false !== strpos( $data, 'itgcoea_compare' )
						|| false !== strpos( $data, 'itgcoea_compare_button' )
					)
				) {
					return true;
				}
			}
		}

		return false;
	}

	public static function render_button( int $product_id, ?bool $show_text = null ): string {
		$in_list = ITGCOEA_Cookie::has( $product_id );
		if ( null === $show_text ) {
			$show_text = false;
		}
		$label   = ITGCOEA_Settings::get( 'button_label' );
		$tooltip = $in_list
			? __( 'In compare', 'itg-compare-easy' )
			: __( 'Compare', 'itg-compare-easy' );

		$active_class = $in_list ? ' itgcoea-btn--active' : '';
		$fill_class   = ITGCOEA_Settings::get( 'fill_icon' ) ? ' itgcoea-btn--filled' : '';

		ob_start(); ?>
		<button
			class="itgcoea-btn<?php echo esc_attr( $active_class . $fill_class ); ?>"
			data-product-id="<?php echo esc_attr( $product_id ); ?>"
			aria-label="<?php echo esc_attr( $tooltip ); ?>"
			title="<?php echo esc_attr( $tooltip ); ?>">
			<?php
			// The icon and its style (filled / outline) come from the plugin settings.
			echo ITGCOEA_Settings::get_icon_svg_auto( (string) ITGCOEA_Settings::get( 'icon_template' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			?>
			<?php if ( $show_text && $label ) : ?>
				<span class="itgcoea-btn__label"><?php echo esc_html( $label ); ?></span>
			<?php endif; ?>
		</button>
		<?php
		$html = (string) ob_get_clean();

		/**
		 * Filter the rendered compare button markup.
		 *
		 * @param string $html       Button HTML.
		 * @param int    $product_id Product ID.
		 * @param bool   $in_list    Whether the product is in the compare list.
		 */
		return (string) apply_filters( 'itgcoea_button_html', $html, $product_id, $in_list );
	}
}
