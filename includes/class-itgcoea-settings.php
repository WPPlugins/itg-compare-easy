<?php
/**
 * ITGCOEA_Settings — the plugin settings page (WooCommerce submenu).
 *
 * Options (wp_options, key 'itgcoea_settings'):
 *   max_items           int     max products to compare       default: 4
 *   button_label        string  button text                   default: 'Compare'
 *   icon_template       string  icon template (bars|scales|layers) default: 'bars'
 *   fill_icon           bool    fill the icon                 default: false
 *   enable_popup        bool    show the popup                default: true
 *   enable_badge_flash  bool    badge flash animation         default: true
 *   toast_position      string  popup position (top|bottom)   default: 'top'
 *   toast_top           int     popup offset from the edge    default: 24
 *   compare_rows        array   which rows to show in the table (row keys); empty = show all
 *
 * @package ITG_Compare_Easy
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class ITGCOEA_Settings {

	const OPTION_KEY = 'itgcoea_settings';

	const DEFAULTS = [
		'max_items'          => 4,
		'button_label'       => '',
		'icon_template'      => 'bars',
		'fill_icon'          => false,
		'enable_popup'       => true,
		'enable_badge_flash' => true,
		'toast_position'     => 'top',
		'toast_top'          => 24,
		'compare_rows'       => [],
	];

	// Special row key for the built-in "Availability" (stock) row.
	const ROW_STOCK = '_stock';

	private const TABS = [
		'settings' => 'Settings',
		'help'     => 'Help',
	];

	public static function init(): void {
		self::migrate_legacy_option();
		add_action( 'admin_menu',            [ __CLASS__, 'register_menu' ] );
		add_action( 'admin_init',            [ __CLASS__, 'register_settings' ] );
		add_action( 'admin_enqueue_scripts', [ __CLASS__, 'enqueue_admin' ] );
	}

	public static function migrate_legacy_option(): void {
		if ( false !== get_option( self::OPTION_KEY, false ) ) {
			return;
		}

		$legacy_settings = get_option( 'itg_cmp_settings', false );
		if ( is_array( $legacy_settings ) ) {
			add_option( self::OPTION_KEY, $legacy_settings );
		}
	}

	public static function register_menu(): void {
		add_submenu_page(
			'woocommerce',
			__( 'ITG Compare Easy', 'itg-compare-easy' ),
			__( 'ITG Compare',      'itg-compare-easy' ),
			'manage_options',
			'itg-compare-easy',
			[ __CLASS__, 'render_page' ]
		);
	}

	public static function register_settings(): void {
		register_setting( 'itgcoea_group', self::OPTION_KEY, [
			'sanitize_callback' => [ __CLASS__, 'sanitize' ],
			'default'           => self::DEFAULTS,
		] );

		add_settings_section( 'itgcoea_sec_settings', '', '__return_null', 'itgcoea_tab_settings' );

		add_settings_field( 'itgcoea_icon_template',
			__( 'Compare icon template', 'itg-compare-easy' ),
			[ __CLASS__, 'field_icon_template' ],
			'itgcoea_tab_settings', 'itgcoea_sec_settings'
		);
		add_settings_field( 'itgcoea_fill_icon',
			__( 'Fill the icon', 'itg-compare-easy' ),
			[ __CLASS__, 'field_fill_icon' ],
			'itgcoea_tab_settings', 'itgcoea_sec_settings'
		);
		add_settings_field( 'itgcoea_max_items',
			__( 'Max products to compare', 'itg-compare-easy' ),
			[ __CLASS__, 'field_max_items' ],
			'itgcoea_tab_settings', 'itgcoea_sec_settings'
		);
		add_settings_field( 'itgcoea_compare_rows',
			__( 'Rows in the comparison table', 'itg-compare-easy' ),
			[ __CLASS__, 'field_compare_rows' ],
			'itgcoea_tab_settings', 'itgcoea_sec_settings'
		);
		add_settings_field( 'itgcoea_button_label',
			__( 'Button text', 'itg-compare-easy' ),
			[ __CLASS__, 'field_label_text' ],
			'itgcoea_tab_settings', 'itgcoea_sec_settings'
		);
		add_settings_field( 'itgcoea_button_shortcode',
			__( 'Button shortcode', 'itg-compare-easy' ),
			[ __CLASS__, 'field_button_shortcode' ],
			'itgcoea_tab_settings', 'itgcoea_sec_settings'
		);
		add_settings_field( 'itgcoea_enable_popup',
			__( 'Show the popup', 'itg-compare-easy' ),
			[ __CLASS__, 'field_enable_popup' ],
			'itgcoea_tab_settings', 'itgcoea_sec_settings'
		);
		add_settings_field( 'itgcoea_toast_position',
			__( 'Popup position', 'itg-compare-easy' ),
			[ __CLASS__, 'field_toast_position' ],
			'itgcoea_tab_settings', 'itgcoea_sec_settings'
		);
		add_settings_field( 'itgcoea_toast_top',
			__( 'Popup offset from the edge', 'itg-compare-easy' ),
			[ __CLASS__, 'field_toast_top' ],
			'itgcoea_tab_settings', 'itgcoea_sec_settings'
		);
		add_settings_field( 'itgcoea_enable_badge_flash',
			__( 'Enable badge flash', 'itg-compare-easy' ),
			[ __CLASS__, 'field_badge_flash' ],
			'itgcoea_tab_settings', 'itgcoea_sec_settings'
		);
	}

	// ------------------------------------------------------------------ //
	//  Fields
	// ------------------------------------------------------------------ //

	public static function field_icon_template(): void {
		$current = (string) self::get( 'icon_template' );
		$options = [
			'bars'   => __( 'Bars', 'itg-compare-easy' ),
			'scales' => __( 'Scales', 'itg-compare-easy' ),
			'layers' => __( 'Layers', 'itg-compare-easy' ),
		];
		?>
		<div class="itgcoea-icon-choices">
			<?php foreach ( $options as $value => $label ) : ?>
			<label class="itgcoea-icon-choice">
				<input type="radio"
					name="<?php echo esc_attr( self::OPTION_KEY ); ?>[icon_template]"
					value="<?php echo esc_attr( $value ); ?>" <?php checked( $current, $value ); ?> />
				<span class="itgcoea-icon-choice__box">
					<span class="itgcoea-icon-choice__icon"><?php echo self::get_icon_svg( $value ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></span>
					<span class="itgcoea-icon-choice__label"><?php echo esc_html( $label ); ?></span>
				</span>
			</label>
			<?php endforeach; ?>
		</div>
		<p class="description">
			<?php esc_html_e( 'This template is used for the compare button on the product card and in the shortcode.', 'itg-compare-easy' ); ?>
		</p>
		<?php
	}

	public static function field_fill_icon(): void {
		$val = self::get( 'fill_icon' ); ?>
		<label class="itgcoea-toggle">
			<input type="checkbox"
				id="itgcoea_fill_icon"
				name="<?php echo esc_attr( self::OPTION_KEY ); ?>[fill_icon]"
				value="1" <?php checked( $val, true ); ?> />
			<span class="itgcoea-toggle__track"></span>
			<span class="itgcoea-toggle__thumb"></span>
			<span class="itgcoea-toggle__label">
				<?php esc_html_e( 'Fill the icon with color', 'itg-compare-easy' ); ?>
			</span>
		</label>
		<p class="description">
			<?php esc_html_e( 'On — the icon is filled everywhere. Off — outline.', 'itg-compare-easy' ); ?>
		</p>
		<?php
	}

	public static function field_button_shortcode(): void {
		?>
		<div class="itgcoea-shortcode-copy">
			<input type="text" readonly value="[itgcoea_compare_button]" class="regular-text code itgcoea-shortcode-input" />
			<button type="button" class="button itgcoea-copy-shortcode" data-copy="[itgcoea_compare_button]">
				<?php esc_html_e( 'Copy', 'itg-compare-easy' ); ?>
			</button>
		</div>
		<p class="description">
			<?php esc_html_e( 'Paste the shortcode into the product card template or into Elementor. Inside the WooCommerce loop the product_id is detected automatically.', 'itg-compare-easy' ); ?>
		</p>
		<p class="description">
			<strong><?php esc_html_e( 'Usage examples:', 'itg-compare-easy' ); ?></strong>
			<br />
			<code>[itgcoea_compare_button]</code>
			<?php esc_html_e( '— icon only by default', 'itg-compare-easy' ); ?>
			<br />
			<code>[itgcoea_compare_button showtext="yes"]</code>
			<?php esc_html_e( '— show text after the icon: “Compare”', 'itg-compare-easy' ); ?>
			<br />
			<code>[itgcoea_compare_button showtext="no"]</code>
			<?php esc_html_e( '— show only the icon', 'itg-compare-easy' ); ?>
		</p>
		<?php
	}

	public static function field_enable_popup(): void {
		$val = self::get( 'enable_popup' ); ?>
		<label class="itgcoea-toggle">
			<input type="checkbox"
				id="itgcoea_enable_popup"
				name="<?php echo esc_attr( self::OPTION_KEY ); ?>[enable_popup]"
				value="1" <?php checked( $val, true ); ?> />
			<span class="itgcoea-toggle__track"></span>
			<span class="itgcoea-toggle__thumb"></span>
			<span class="itgcoea-toggle__label">
				<?php esc_html_e( 'Show the popup', 'itg-compare-easy' ); ?>
			</span>
		</label>
		<p class="description">
			<?php esc_html_e( 'When off — the add/remove notification is not shown.', 'itg-compare-easy' ); ?>
		</p>
		<?php
	}

	public static function field_toast_position(): void {
		$val = self::get( 'toast_position' ); ?>
		<select id="itgcoea_toast_position"
			name="<?php echo esc_attr( self::OPTION_KEY ); ?>[toast_position]">
			<option value="top" <?php selected( $val, 'top' ); ?>><?php esc_html_e( 'Top', 'itg-compare-easy' ); ?></option>
			<option value="bottom" <?php selected( $val, 'bottom' ); ?>><?php esc_html_e( 'Bottom', 'itg-compare-easy' ); ?></option>
		</select>
		<p class="description">
			<?php esc_html_e( 'Where the popup appears from. With “Bottom” the offset is measured from the bottom screen edge.', 'itg-compare-easy' ); ?>
		</p>
		<?php
	}

	public static function field_toast_top(): void {
		$val = (int) self::get( 'toast_top' ); ?>
		<input type="number" min="0" max="2000" step="1"
			id="itgcoea_toast_top"
			name="<?php echo esc_attr( self::OPTION_KEY ); ?>[toast_top]"
			value="<?php echo esc_attr( (string) $val ); ?>"
			class="small-text" /> px
		<p class="description">
			<?php esc_html_e( 'Distance from the screen edge (top or bottom — see “Popup position”) to the popup. Default is 24.', 'itg-compare-easy' ); ?>
		</p>
		<?php
	}

	public static function field_badge_flash(): void {
		$val = self::get( 'enable_badge_flash' ); ?>
		<label class="itgcoea-toggle">
			<input type="checkbox"
				id="itgcoea_enable_badge_flash"
				name="<?php echo esc_attr( self::OPTION_KEY ); ?>[enable_badge_flash]"
				value="1" <?php checked( $val, true ); ?> />
			<span class="itgcoea-toggle__track"></span>
			<span class="itgcoea-toggle__thumb"></span>
			<span class="itgcoea-toggle__label">
				<?php esc_html_e( 'Animate the badge when the compare list has products', 'itg-compare-easy' ); ?>
			</span>
		</label>
		<p class="description">
			<?php esc_html_e( 'When off — the badge does not grow after the page loads or when the counter updates.', 'itg-compare-easy' ); ?>
		</p>
		<?php
	}

	/**
	 * Build the list of rows that can be toggled in the comparison table:
	 * the built-in "Availability" row plus every global product attribute
	 * (pa_* taxonomy). Returned as an ordered map of row_key => label.
	 *
	 * The row keys match those produced in ITGCOEA_Shortcode::render_table():
	 *   - '_stock'      for the availability row;
	 *   - 'attr_pa_...' for a global attribute row.
	 */
	public static function get_available_rows(): array {
		$rows = [ self::ROW_STOCK => __( 'Availability', 'itg-compare-easy' ) ];

		if ( function_exists( 'wc_get_attribute_taxonomies' ) ) {
			foreach ( wc_get_attribute_taxonomies() as $tax ) {
				$key   = 'attr_pa_' . $tax->attribute_name;
				$label = $tax->attribute_label ?: $tax->attribute_name;
				$rows[ $key ] = $label;
			}
		}

		/**
		 * Filter the rows offered in the "Rows in the comparison table" setting.
		 *
		 * @param array $rows Ordered map of row_key => label.
		 */
		return (array) apply_filters( 'itgcoea_available_rows', $rows );
	}

	public static function field_compare_rows(): void {
		$available = self::get_available_rows();
		$selected  = (array) self::get( 'compare_rows' );
		?>
		<div class="itgcoea-rows-picker">
			<?php foreach ( $available as $key => $label ) : ?>
			<label class="itgcoea-row-choice">
				<input type="checkbox"
					name="<?php echo esc_attr( self::OPTION_KEY ); ?>[compare_rows][]"
					value="<?php echo esc_attr( $key ); ?>"
					<?php checked( in_array( $key, $selected, true ) ); ?> />
				<span><?php echo esc_html( $label ); ?></span>
			</label>
			<?php endforeach; ?>
		</div>
		<p class="description">
			<?php esc_html_e( 'Choose which parameters and attributes appear as rows in the comparison table. If nothing is selected, every attribute is shown as before.', 'itg-compare-easy' ); ?>
		</p>
		<?php
	}

	public static function field_max_items(): void {
		$val = (int) self::get( 'max_items' ); ?>
		<input type="number" min="2" max="10" step="1"
			name="<?php echo esc_attr( self::OPTION_KEY ); ?>[max_items]"
			value="<?php echo esc_attr( $val ); ?>"
			class="small-text" />
		<p class="description">
			<?php esc_html_e( 'How many products can be added to the comparison at once (2–10).', 'itg-compare-easy' ); ?>
		</p>
		<?php
	}

	public static function field_label_text(): void {
		$saved = get_option( self::OPTION_KEY, [] );
		$val   = is_array( $saved ) && isset( $saved['button_label'] ) && is_string( $saved['button_label'] )
			? $saved['button_label'] : ''; ?>
		<div id="itgcoea_label_row">
			<input type="text"
				id="itgcoea_button_label"
				name="<?php echo esc_attr( self::OPTION_KEY ); ?>[button_label]"
				value="<?php echo esc_attr( $val ); ?>"
				placeholder="<?php esc_attr_e( 'Compare', 'itg-compare-easy' ); ?>"
				class="regular-text" />
			<p class="description">
				<?php esc_html_e( 'The text shown next to the icon on the button. Leave blank to use the translated default.', 'itg-compare-easy' ); ?>
			</p>
		</div>
		<?php
	}

	// ------------------------------------------------------------------ //
	//  Sanitization
	// ------------------------------------------------------------------ //

	public static function sanitize( $raw ): array {
		if ( ! is_array( $raw ) ) {
			add_settings_error( self::OPTION_KEY, 'invalid_settings', esc_html__( 'Invalid settings.', 'itg-compare-easy' ) );
			return (array) get_option( self::OPTION_KEY, self::DEFAULTS );
		}
		$clean = self::DEFAULTS;
		$max   = isset( $raw['max_items'] ) && is_scalar( $raw['max_items'] ) ? (int) $raw['max_items'] : 4;
		$clean['max_items'] = max( 2, min( 10, $max ) );
		if ( isset( $raw['button_label'] ) && is_string( $raw['button_label'] ) ) {
			$t = sanitize_text_field( $raw['button_label'] );
			$clean['button_label'] = $t;
		}
		if ( isset( $raw['icon_template'] ) && is_string( $raw['icon_template'] ) ) {
			$icon = sanitize_key( $raw['icon_template'] );
			$clean['icon_template'] = in_array( $icon, [ 'bars', 'scales', 'layers' ], true )
				? $icon : self::DEFAULTS['icon_template'];
		}
		$clean['fill_icon']          = ! empty( $raw['fill_icon'] );
		$clean['enable_popup']       = ! empty( $raw['enable_popup'] );
		$clean['enable_badge_flash'] = ! empty( $raw['enable_badge_flash'] );
		$pos = ( $raw['toast_position'] ?? 'top' ) === 'bottom' ? 'bottom' : 'top';
		$clean['toast_position']     = $pos;
		$toast_top = isset( $raw['toast_top'] ) && is_scalar( $raw['toast_top'] ) ? (int) $raw['toast_top'] : 24;
		$clean['toast_top']          = max( 0, min( 2000, $toast_top ) );

		// Comparison-table rows: keep only keys that actually exist in the
		// available-rows list, preserving that list's order. Empty = show all.
		$submitted = isset( $raw['compare_rows'] ) ? (array) $raw['compare_rows'] : [];
		$submitted = array_map( 'sanitize_text_field', array_filter( $submitted, 'is_string' ) );
		$rows      = [];
		foreach ( array_keys( self::get_available_rows() ) as $key ) {
			if ( in_array( $key, $submitted, true ) ) {
				$rows[] = $key;
			}
		}
		$clean['compare_rows'] = $rows;

		/**
		 * Filter the sanitized settings before they are stored.
		 *
		 * @param array $clean Sanitized settings.
		 * @param array $raw   Raw submitted values.
		 */
		return (array) apply_filters( 'itgcoea_sanitize_settings', $clean, (array) $raw );
	}

	// ------------------------------------------------------------------ //
	//  Page render
	// ------------------------------------------------------------------ //

	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) { return; }
		$active = isset( $_GET['tab'] ) && is_string( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'settings'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! array_key_exists( $active, self::TABS ) ) { $active = 'settings'; }
		// Read-only flag appended by the Settings API redirect; not form processing, so no nonce applies.
		if ( isset( $_GET['settings-updated'] ) && ! get_settings_errors( self::OPTION_KEY ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			add_settings_error( self::OPTION_KEY, 'saved',
				esc_html__( 'Settings saved.', 'itg-compare-easy' ), 'updated' );
		}
		?>
		<div class="wrap itgcoea-wrap">
			<div class="itgcoea-header">
				<div class="itgcoea-header__left">
					<span class="itgcoea-header__icon" aria-hidden="true">
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="#1a73e8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
							<line x1="20" y1="21" x2="20" y2="10"/><line x1="12" y1="21" x2="12" y2="3"/><line x1="4" y1="21" x2="4" y2="14"/>
						</svg>
					</span>
					<div>
						<h1 class="itgcoea-header__title"><?php esc_html_e( 'ITG Compare Easy', 'itg-compare-easy' ); ?></h1>
						<span class="itgcoea-header__sub"><?php esc_html_e( 'WooCommerce · Elementor · Compare', 'itg-compare-easy' ); ?></span>
					</div>
				</div>
				<div class="itgcoea-header__right">
					<a href="https://it-gradient.ru" target="_blank" rel="noopener" class="itgcoea-brand-logo" title="IT-Gradient">
						<img src="<?php echo esc_url( ITGCOEA_URL . 'assets/images/itg-logo.png' ); ?>" alt="IT-Gradient" width="24" height="24" />
						<span class="itgcoea-brand-logo__text">IT-Gradient</span>
					</a>
					<span class="itgcoea-badge">v<?php echo esc_html( ITGCOEA_VERSION ); ?></span>
				</div>
			</div>

			<?php settings_errors( self::OPTION_KEY ); ?>

			<nav class="itgcoea-nav">
				<?php foreach ( self::TABS as $slug => $label ) :
					$url = admin_url( 'admin.php?page=itg-compare-easy&tab=' . $slug );
					$cls = $active === $slug ? ' itgcoea-nav__item--active' : ''; ?>
					<a href="<?php echo esc_url( $url ); ?>" class="itgcoea-nav__item<?php echo esc_attr( $cls ); ?>">
						<?php if ( $slug === 'settings' ) : ?>
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
							<rect x="2" y="3" width="16" height="11" rx="2"/><path d="M7 18h6M10 14v4"/>
						</svg>
						<?php elseif ( $slug === 'help' ) : ?>
						<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" width="15" height="15" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
							<circle cx="10" cy="10" r="8"/><path d="M7.6 7.5a2.4 2.4 0 0 1 4.7.6c0 1.6-2.3 2-2.3 2.4"/><circle cx="10" cy="14.5" r=".8" fill="currentColor" stroke="none"/>
						</svg>
						<?php endif; ?>
						<?php echo esc_html( 'help' === $slug ? __( 'Help', 'itg-compare-easy' ) : __( 'Settings', 'itg-compare-easy' ) ); ?>
					</a>
				<?php endforeach; ?>
			</nav>

			<div class="itgcoea-body">
				<?php if ( $active === 'help' ) : ?>
					<?php self::render_tab_help(); ?>
				<?php else : ?>
				<form method="post" action="options.php">
					<?php
					settings_fields( 'itgcoea_group' );
					do_settings_sections( 'itgcoea_tab_settings' );
					submit_button( __( 'Save settings', 'itg-compare-easy' ) );
					?>
				</form>
				<?php endif; ?>
			</div>
		</div>
		<?php
	}

	// ------------------------------------------------------------------ //
	//  Help tab
	// ------------------------------------------------------------------ //

	private static function render_tab_help(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- reading admin sub-tab param, no state change.
		$sub = isset( $_GET['help_tab'] ) && is_string( $_GET['help_tab'] ) ? sanitize_key( wp_unslash( $_GET['help_tab'] ) ) : 'basic';
		if ( ! in_array( $sub, [ 'basic', 'developers' ], true ) ) { $sub = 'basic'; }
		echo '<div class="itgcoea-help-tabs">';
		foreach ( [ 'basic' => __( 'Overview', 'itg-compare-easy' ), 'developers' => __( 'For Developers', 'itg-compare-easy' ) ] as $slug => $label ) {
			$url = admin_url( 'admin.php?page=itg-compare-easy&tab=help&help_tab=' . $slug );
			$cls = $sub === $slug ? ' itgcoea-help-tab--active' : '';
			echo '<a href="' . esc_url( $url ) . '" class="itgcoea-help-tab' . esc_attr( $cls ) . '">' . esc_html( $label ) . '</a>';
		}
		echo '</div><div class="itgcoea-help-body">';
		if ( $sub === 'developers' ) {
			self::render_help_developers();
		} else {
			self::render_help_basic();
		}
		echo '</div>';
	}

	private static function render_help_basic(): void {
		?>
		<div class="itgcoea-help">

		<div class="itgcoea-help-banner">
			<div class="itgcoea-help-banner__text">
				<h2><?php esc_html_e( 'ITG Compare Easy', 'itg-compare-easy' ); ?></h2>
				<p><?php esc_html_e( 'A lightweight product comparison for WooCommerce. It renders a “Compare” button via the [itgcoea_compare_button] shortcode or an Elementor widget, stores selected products in a browser cookie, updates the header counter over AJAX (no page reload), and shows a side-by-side comparison table built from WooCommerce attributes and custom fields.', 'itg-compare-easy' ); ?></p>
				<a href="https://it-gradient.ru/itg-compare-easy" target="_blank" rel="noopener" class="itgcoea-help-link-btn">
					<?php esc_html_e( 'Official plugin page →', 'itg-compare-easy' ); ?>
				</a>
			</div>
			<div class="itgcoea-help-banner__img">
				<svg viewBox="0 0 120 100" xmlns="http://www.w3.org/2000/svg" width="120" height="100">
					<rect x="2" y="2" width="116" height="96" rx="8" fill="#eef5ff" stroke="#1a73e8" stroke-width="1.5"/>
					<rect x="12" y="14" width="46" height="72" rx="5" fill="#dbe9ff"/>
					<rect x="62" y="14" width="46" height="72" rx="5" fill="#dbe9ff"/>
					<line x1="22" y1="70" x2="22" y2="40" stroke="#1a73e8" stroke-width="3" stroke-linecap="round"/>
					<line x1="35" y1="70" x2="35" y2="28" stroke="#1a73e8" stroke-width="3" stroke-linecap="round"/>
					<line x1="48" y1="70" x2="48" y2="50" stroke="#1a73e8" stroke-width="3" stroke-linecap="round"/>
					<line x1="72" y1="70" x2="72" y2="34" stroke="#93b8f0" stroke-width="3" stroke-linecap="round"/>
					<line x1="85" y1="70" x2="85" y2="48" stroke="#93b8f0" stroke-width="3" stroke-linecap="round"/>
					<line x1="98" y1="70" x2="98" y2="30" stroke="#93b8f0" stroke-width="3" stroke-linecap="round"/>
				</svg>
			</div>
		</div>

		<div class="itgcoea-help-section">
			<h3><?php esc_html_e( 'License', 'itg-compare-easy' ); ?></h3>
			<p>
				<span class="itgcoea-help-badge itgcoea-help-badge--green">GNU GPL v3</span>
				<?php esc_html_e( 'This plugin is released under the GNU General Public License version 3 or later.', 'itg-compare-easy' ); ?>
				<a href="https://www.gnu.org/licenses/gpl-3.0.html" target="_blank" rel="noopener">https://www.gnu.org/licenses/gpl-3.0.html</a>
			</p>
		</div>

		<div class="itgcoea-help-section">
			<h3><?php esc_html_e( 'How it works', 'itg-compare-easy' ); ?></h3>
			<div class="itgcoea-help-steps">
				<div class="itgcoea-help-step">
					<div class="itgcoea-help-step__num">1</div>
					<div><strong><?php esc_html_e( 'Configure the button', 'itg-compare-easy' ); ?></strong><br><?php esc_html_e( 'On the Settings tab pick the icon template (bars, scales, layers), decide whether it is filled or outlined, and set the button label.', 'itg-compare-easy' ); ?></div>
				</div>
				<div class="itgcoea-help-step">
					<div class="itgcoea-help-step__num">2</div>
					<div><strong><?php esc_html_e( 'Place the button', 'itg-compare-easy' ); ?></strong><br><?php esc_html_e( 'Add the [itgcoea_compare_button] shortcode to the product card template, or drop the ITG Compare Button Elementor widget into the loop.', 'itg-compare-easy' ); ?></div>
				</div>
				<div class="itgcoea-help-step">
					<div class="itgcoea-help-step__num">3</div>
					<div><strong><?php esc_html_e( 'Add the comparison table', 'itg-compare-easy' ); ?></strong><br><?php esc_html_e( 'Place the [itgcoea_compare] shortcode (or the ITG Compare Table Elementor widget) on a page — it renders a side-by-side table of the saved products.', 'itg-compare-easy' ); ?></div>
				</div>
				<div class="itgcoea-help-step">
					<div class="itgcoea-help-step__num">4</div>
					<div><strong><?php esc_html_e( 'Done!', 'itg-compare-easy' ); ?></strong><br><?php esc_html_e( 'Clicking the button adds or removes the product instantly over AJAX, shows a popup notification and updates the header counter — no page reload.', 'itg-compare-easy' ); ?></div>
				</div>
			</div>
		</div>

		<div class="itgcoea-help-section">
			<h3><?php esc_html_e( 'Settings tab reference', 'itg-compare-easy' ); ?></h3>
			<table class="itgcoea-help-table">
				<thead><tr><th><?php esc_html_e( 'Setting', 'itg-compare-easy' ); ?></th><th><?php esc_html_e( 'Description', 'itg-compare-easy' ); ?></th></tr></thead>
				<tbody>
				<tr><td><strong><?php esc_html_e( 'Compare icon template', 'itg-compare-easy' ); ?></strong></td><td><?php esc_html_e( 'Icon shape used everywhere (button, header, product cards): Bars, Scales, or Layers.', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><strong><?php esc_html_e( 'Fill the icon', 'itg-compare-easy' ); ?></strong></td><td><?php esc_html_e( 'On — the icon is solid-filled everywhere. Off — the icon is outlined.', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><strong><?php esc_html_e( 'Show popup window', 'itg-compare-easy' ); ?></strong></td><td><?php esc_html_e( 'When off, the popup notification on add/remove is not shown.', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><strong><?php esc_html_e( 'Popup position', 'itg-compare-easy' ); ?></strong></td><td><?php esc_html_e( 'Which screen edge the popup is anchored to — Top or Bottom.', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><strong><?php esc_html_e( 'Popup offset (px)', 'itg-compare-easy' ); ?></strong></td><td><?php esc_html_e( 'Distance from the chosen screen edge to the popup. Default is 24.', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><strong><?php esc_html_e( 'Enable badge flash', 'itg-compare-easy' ); ?></strong></td><td><?php esc_html_e( 'Animates the header count badge when there are items in the compare list. Turn off for a static badge.', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><strong><?php esc_html_e( 'Max products', 'itg-compare-easy' ); ?></strong></td><td><?php esc_html_e( 'The maximum number of products that can be added to the compare list at once.', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><strong><?php esc_html_e( 'Rows in the comparison table', 'itg-compare-easy' ); ?></strong></td><td><?php esc_html_e( 'Pick which parameters and attributes are shown as rows in the comparison table, and in what order. Leave everything unchecked to show all attributes as before.', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><strong><?php esc_html_e( 'Button text', 'itg-compare-easy' ); ?></strong></td><td><?php esc_html_e( 'The label shown next to the icon on the button (for example “Compare”).', 'itg-compare-easy' ); ?></td></tr>
				</tbody>
			</table>
		</div>

		<div class="itgcoea-help-section itgcoea-help-section--case">
			<div class="itgcoea-help-case__badge"><?php esc_html_e( 'Use case', 'itg-compare-easy' ); ?></div>
			<h3><?php esc_html_e( 'How to add the compare button and a comparison page', 'itg-compare-easy' ); ?></h3>
			<p class="itgcoea-help-case__intro"><?php esc_html_e( 'The compare button lets visitors collect products in a browser cookie and view them side by side later. Nothing is printed until you place the button yourself — the plugin never injects it automatically.', 'itg-compare-easy' ); ?></p>

			<ol class="itgcoea-help-case-steps">
				<li>
					<div class="itgcoea-help-case-step__head">
						<span class="itgcoea-help-case-step__icon">&#9881;</span>
						<strong><?php esc_html_e( 'Configure the button on the Settings tab', 'itg-compare-easy' ); ?></strong>
					</div>
					<p><?php esc_html_e( 'Go to WooCommerce → ITG Compare → Settings. Choose the icon template, filled or outlined style, and the button label.', 'itg-compare-easy' ); ?></p>
				</li>
				<li>
					<div class="itgcoea-help-case-step__head">
						<span class="itgcoea-help-case-step__icon">&#9776;</span>
						<strong><?php esc_html_e( 'Insert the shortcode into the product card', 'itg-compare-easy' ); ?></strong>
					</div>
					<p><?php esc_html_e( 'Add [itgcoea_compare_button] to your product card template or an Elementor Loop item. Inside the WooCommerce loop the product_id is detected automatically.', 'itg-compare-easy' ); ?></p>
					<div class="itgcoea-help-case-note">
						<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2"><circle cx="10" cy="10" r="8"/><line x1="10" y1="9" x2="10" y2="14"/><circle cx="10" cy="6.5" r=".8" fill="currentColor" stroke="none"/></svg>
						<?php esc_html_e( 'Outside a product loop, pass the id explicitly: [itgcoea_compare_button id="123"].', 'itg-compare-easy' ); ?>
					</div>
				</li>
				<li>
					<div class="itgcoea-help-case-step__head">
						<span class="itgcoea-help-case-step__icon">&#128202;</span>
						<strong><?php esc_html_e( 'Create the comparison page', 'itg-compare-easy' ); ?></strong>
					</div>
					<p><?php esc_html_e( 'Add the [itgcoea_compare] shortcode (or the ITG Compare Table Elementor widget) to a page. Point a header icon or menu item to that page so visitors can open the full comparison table.', 'itg-compare-easy' ); ?></p>
				</li>
				<li>
					<div class="itgcoea-help-case-step__head">
						<span class="itgcoea-help-case-step__icon">&#128270;</span>
						<strong><?php esc_html_e( 'Test on the frontend', 'itg-compare-easy' ); ?></strong>
					</div>
					<p><?php esc_html_e( 'Open a product, click the button — the popup appears and the header counter increases. Open the comparison page to see the products side by side. Removing an item there updates the table without a reload.', 'itg-compare-easy' ); ?></p>
				</li>
			</ol>

			<div class="itgcoea-help-case-result">
				<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 20 20" fill="none" stroke="#1a8a1a" stroke-width="2"><polyline points="4 10 8 14 16 6"/></svg>
				<span><?php esc_html_e( 'Result: visitors collect products into a cookie-based compare list, see a live header counter, and open a dedicated side-by-side comparison table — all without registering an account or reloading the page.', 'itg-compare-easy' ); ?></span>
			</div>
		</div>

		<div class="itgcoea-help-section itgcoea-help-section--card">
			<h3><?php esc_html_e( 'Icon templates', 'itg-compare-easy' ); ?></h3>
			<div class="itgcoea-help-icons">
				<div class="itgcoea-help-icon">
					<?php echo self::get_icon_svg_outline( 'bars' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Bars', 'itg-compare-easy' ); ?></span>
				</div>
				<div class="itgcoea-help-icon">
					<?php echo self::get_icon_svg_outline( 'scales' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Scales', 'itg-compare-easy' ); ?></span>
				</div>
				<div class="itgcoea-help-icon">
					<?php echo self::get_icon_svg_outline( 'layers' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<span><?php esc_html_e( 'Layers', 'itg-compare-easy' ); ?></span>
				</div>
			</div>
		</div>

		</div>
		<?php
	}

	private static function render_help_developers(): void {
		?>
		<div class="itgcoea-help">

		<div class="itgcoea-help-section">
			<h3><?php esc_html_e( 'PHP hooks', 'itg-compare-easy' ); ?></h3>
			<table class="itgcoea-help-hook-table">
				<thead><tr><th><?php esc_html_e( 'Hook', 'itg-compare-easy' ); ?></th><th><?php esc_html_e( 'Arguments', 'itg-compare-easy' ); ?></th><th><?php esc_html_e( 'Description', 'itg-compare-easy' ); ?></th></tr></thead>
				<tbody>
				<tr><td><code>itgcoea_loaded</code></td><td><code>(action)</code></td><td><?php esc_html_e( 'Fires after all plugin classes are loaded and initialized. Use it to hook your own add-on code.', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><code>itgcoea_button_icon</code></td><td><code>(string $svg, string $template, bool $filled)</code></td><td><?php esc_html_e( 'Override the icon markup used on every compare button. Return your own SVG string.', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><code>itgcoea_button_html</code></td><td><code>(string $html, int $pid, bool $in_list)</code></td><td><?php esc_html_e( 'Filter the full rendered compare button markup for a product.', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><code>itgcoea_product_card_html</code></td><td><code>(string $html, WC_Product $product)</code></td><td><?php esc_html_e( 'Customize a single product card on the comparison page. Paired with before/after action hooks.', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><code>itgcoea_table_rows</code></td><td><code>(array $rows, WC_Product[] $products)</code></td><td><?php esc_html_e( 'Modify the attribute rows rendered in the comparison table.', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><code>itgcoea_toast_style</code></td><td><code>(array $vars)</code></td><td><?php esc_html_e( 'CSS custom properties for the popup look — background, color, radius, shadow, accent. Applied inline on page load.', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><code>itgcoea_localize_data</code></td><td><code>(array $data)</code></td><td><?php esc_html_e( 'Modify the itgcoeaData JavaScript object passed to the frontend (ajaxurl, nonce, i18n strings, flags).', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><code>itgcoea_cookie_days</code></td><td><code>(int $days)</code></td><td><?php esc_html_e( 'Change how many days the compare cookie is kept. Default is 1.', 'itg-compare-easy' ); ?></td></tr>
				<tr><td><code>itgcoea_enqueue_assets</code></td><td><code>(bool $enqueue)</code></td><td><?php esc_html_e( 'Assets load by default on pages containing the comparison page, shortcode, or Elementor widget. Return true to enable them for a template not detected automatically, or false to skip them.', 'itg-compare-easy' ); ?></td></tr>
				</tbody>
			</table>
			<pre class="itgcoea-help-code">// <?php esc_html_e( 'Example: use a custom compare icon everywhere', 'itg-compare-easy' ); ?>

add_filter( 'itgcoea_button_icon', function( $svg, $template, $filled ) {
    return '&lt;svg viewBox="0 0 24 24"&gt;...&lt;/svg&gt;';
}, 10, 3 );</pre>
		</div>

		<div class="itgcoea-help-section">
			<h3><?php esc_html_e( 'All hooks at a glance', 'itg-compare-easy' ); ?></h3>
			<table class="itgcoea-help-hook-table">
				<thead><tr><th><?php esc_html_e( 'Hook', 'itg-compare-easy' ); ?></th><th><?php esc_html_e( 'Type', 'itg-compare-easy' ); ?></th><th><?php esc_html_e( 'Source', 'itg-compare-easy' ); ?></th></tr></thead>
				<tbody>
				<?php
				$all_hooks = [
					[ 'itgcoea_loaded',            'action',   'itg-compare-easy.php' ],
					[ 'itgcoea_button_icon',       'filter',   'ITGCOEA_Settings'     ],
					[ 'itgcoea_button_html',       'filter',   'ITGCOEA_Frontend'     ],
					[ 'itgcoea_localize_data',     'filter',   'ITGCOEA_Frontend'     ],
					[ 'itgcoea_toast_style',       'filter',   'ITGCOEA_Frontend'     ],
					[ 'itgcoea_product_card_html', 'filter',   'ITGCOEA_Shortcode'    ],
					[ 'itgcoea_table_rows',        'filter',   'ITGCOEA_Shortcode'    ],
					[ 'itgcoea_available_rows',    'filter',   'ITGCOEA_Settings'     ],
					[ 'itgcoea_cookie_days',       'filter',   'ITGCOEA_Cookie'       ],
					[ 'itgcoea_enqueue_assets',    'filter',   'ITGCOEA_Frontend'     ],
				];
				foreach ( $all_hooks as $h ) {
					echo '<tr><td><code>' . esc_html( $h[0] ) . '</code></td><td>' . esc_html( $h[1] ) . '</td><td><code>' . esc_html( $h[2] ) . '</code></td></tr>';
				}
				?>
				</tbody>
			</table>
		</div>

		</div>
		<?php
	}

	// ------------------------------------------------------------------ //
	//  Enqueue admin
	// ------------------------------------------------------------------ //

	public static function enqueue_admin( string $hook ): void {
		if ( 'woocommerce_page_itg-compare-easy' !== $hook ) { return; }
		wp_add_inline_style( 'common', self::admin_css() );
		wp_add_inline_script( 'jquery-core', self::admin_js() );
	}

	private static function admin_css(): string {
		return '
		.itgcoea-wrap { max-width:820px; }
		.itgcoea-header {
			display:flex; align-items:center; justify-content:space-between;
			background:#fff; border:1px solid #e0e0e0; border-radius:8px;
			padding:20px 24px; margin:16px 0 0; gap:16px;
		}
		.itgcoea-header__left { display:flex; align-items:center; gap:14px; }
		.itgcoea-header__title { font-size:1.3rem; font-weight:700; margin:0 0 2px; padding:0; color:#1d2327; line-height:1.2; }
		.itgcoea-header__sub { font-size:.8rem; color:#999; letter-spacing:.02em; }
		.itgcoea-header__right { display:flex; align-items:center; gap:12px; flex-shrink:0; }
		.itgcoea-badge { background:#1a73e8; color:#fff; font-size:.72rem; font-weight:700; padding:3px 10px; border-radius:20px; letter-spacing:.03em; white-space:nowrap; }
		.itgcoea-nav { display:flex; gap:2px; margin:16px 0 0; border-bottom:2px solid #e0e0e0; }
		.itgcoea-nav__item { display:inline-flex; align-items:center; gap:6px; padding:9px 18px 10px; font-size:.875rem; font-weight:500; color:#646970; text-decoration:none; border-radius:6px 6px 0 0; border:2px solid transparent; border-bottom:none; margin-bottom:-2px; transition:color .15s, background .15s; }
		.itgcoea-nav__item:hover { color:#1a73e8; background:#f0f6ff; }
		.itgcoea-nav__item--active { color:#1a73e8; background:#fff; border-color:#e0e0e0; border-bottom-color:#fff; }
		.itgcoea-body { background:#fff; border:1px solid #e0e0e0; border-top:none; border-radius:0 0 8px 8px; padding:28px 32px 20px; }
		.itgcoea-body .form-table th { width:230px; font-weight:600; color:#1d2327; padding-top:18px; }
		.itgcoea-body .form-table td { padding-top:14px; }
		.itgcoea-toggle { display:inline-flex; align-items:center; cursor:pointer; position:relative; user-select:none; }
		.itgcoea-toggle input[type="checkbox"] { position:absolute; opacity:0; width:0; height:0; }
		.itgcoea-toggle__track { position:relative; display:inline-block; width:46px; height:26px; background:#ccc; border-radius:13px; flex-shrink:0; transition:background .2s; }
		.itgcoea-toggle__thumb { position:absolute; top:4px; left:4px; width:18px; height:18px; background:#fff; border-radius:50%; box-shadow:0 1px 4px rgba(0,0,0,.25); transition:transform .2s; pointer-events:none; }
		.itgcoea-toggle input:checked ~ .itgcoea-toggle__track { background:#1a73e8; }
		.itgcoea-toggle input:checked ~ .itgcoea-toggle__thumb { transform:translateX(20px); }
		.itgcoea-toggle__label { margin-left:12px; font-weight:500; color:#1d2327; }
		.itgcoea-body .submit { padding:16px 0 4px; }
		.itgcoea-body .button-primary { background:#1a73e8; border-color:#1558b0; }
		.itgcoea-body .button-primary:hover { background:#1558b0; border-color:#0f3f80; }
		.itgcoea-brand-logo { display:inline-flex; align-items:center; gap:8px; text-decoration:none; opacity:.85; transition:opacity .15s; }
		.itgcoea-brand-logo:hover { opacity:1; }
		.itgcoea-brand-logo img { width:24px; height:24px; display:block; flex-shrink:0; }
		.itgcoea-brand-logo__text { font-size:1.05rem; font-weight:700; color:#1a73e8; line-height:1; white-space:nowrap; }
		.itgcoea-icon-choices { display:flex; gap:12px; flex-wrap:wrap; }
		.itgcoea-icon-choice { cursor:pointer; }
		.itgcoea-icon-choice input { position:absolute; opacity:0; width:0; height:0; }
		.itgcoea-icon-choice__box { display:flex; flex-direction:column; align-items:center; gap:6px; width:88px; padding:14px 8px; border:2px solid #e0e0e0; border-radius:8px; transition:border-color .15s, background .15s; }
		.itgcoea-icon-choice:hover .itgcoea-icon-choice__box { border-color:#1a73e8; background:#f0f6ff; }
		.itgcoea-icon-choice input:checked ~ .itgcoea-icon-choice__box { border-color:#1a73e8; background:#f0f6ff; box-shadow:0 0 0 1px #1a73e8 inset; }
		.itgcoea-icon-choice__icon svg { width:30px; height:30px; color:#1a73e8; display:block; }
		.itgcoea-icon-choice__label { font-size:.8rem; font-weight:600; color:#1d2327; }
		.itgcoea-shortcode-copy { display:flex; gap:8px; align-items:center; }
		.itgcoea-shortcode-copy input { flex:0 1 260px; }
		.itgcoea-rows-picker { display:grid; grid-template-columns:repeat(auto-fill,minmax(230px,1fr)); gap:8px 18px; max-width:640px; margin:2px 0 4px; }
		.itgcoea-row-choice { display:flex; align-items:center; gap:8px; padding:6px 10px; border:1px solid #e0e0e0; border-radius:6px; cursor:pointer; transition:border-color .15s, background .15s; font-size:.86rem; color:#1d2327; }
		.itgcoea-row-choice:hover { border-color:#1a73e8; background:#f0f6ff; }
		.itgcoea-row-choice input { margin:0; flex-shrink:0; }
		.itgcoea-row-choice input:checked ~ span { font-weight:600; }

		/* --- Help: sub-tabs --- */
		.itgcoea-help-tabs { display:flex; gap:6px; margin:0 0 22px; flex-wrap:wrap; }
		.itgcoea-help-tab { display:inline-block; padding:6px 16px; font-size:.83rem; font-weight:600; color:#646970; text-decoration:none; border:1.5px solid #e0e0e0; border-radius:20px; transition:all .15s; }
		.itgcoea-help-tab:hover { color:#1a73e8; border-color:#a9c8f5; background:#f0f6ff; }
		.itgcoea-help-tab--active { color:#fff; background:#1a73e8; border-color:#1a73e8; }
		.itgcoea-help-tab--active:hover { color:#fff; background:#1558b0; border-color:#1558b0; }

		/* --- Help: shared blocks --- */
		.itgcoea-help { max-width:760px; }
		.itgcoea-help-banner { display:flex; align-items:center; gap:28px; background:linear-gradient(135deg,#eef5ff 0%,#f5f9ff 100%); border:1px solid #c4dcfb; border-radius:10px; padding:24px 28px; margin-bottom:28px; }
		.itgcoea-help-banner__text { flex:1; }
		.itgcoea-help-banner__text h2 { margin:0 0 8px; font-size:1.25rem; color:#1a73e8; }
		.itgcoea-help-banner__text p { margin:0 0 14px; color:#444; line-height:1.6; }
		.itgcoea-help-banner__img { flex-shrink:0; }
		.itgcoea-help-link-btn { display:inline-block; background:#1a73e8; color:#fff; font-size:.82rem; font-weight:600; padding:7px 16px; border-radius:6px; text-decoration:none; transition:background .15s; }
		.itgcoea-help-link-btn:hover { background:#1558b0; color:#fff; }
		.itgcoea-help-section { margin-bottom:32px; }
		.itgcoea-help-section h3 { font-size:1rem; font-weight:700; margin:0 0 10px; padding-bottom:6px; border-bottom:2px solid #e5eefb; color:#1d2327; }
		.itgcoea-help-section--card { background:#f7faff; border:1px solid #d5e4fb; border-radius:8px; padding:20px 22px; }
		.itgcoea-help-badge { display:inline-block; font-size:.75rem; font-weight:700; padding:3px 12px; border-radius:20px; white-space:nowrap; margin-right:6px; vertical-align:middle; }
		.itgcoea-help-badge--green { background:#2e7d32; color:#fff; }
		.itgcoea-help-steps { display:flex; flex-direction:column; gap:10px; }
		.itgcoea-help-step { display:flex; align-items:flex-start; gap:12px; background:#fff; border:1px solid #dde8f7; border-radius:8px; padding:12px 16px; }
		.itgcoea-help-step__num { width:28px; height:28px; border-radius:50%; background:#1a73e8; color:#fff; font-weight:700; font-size:.85rem; display:flex; align-items:center; justify-content:center; flex-shrink:0; margin-top:1px; }
		.itgcoea-help-table { width:100%; border-collapse:collapse; font-size:13px; }
		.itgcoea-help-table th { background:#f6f7f7; color:#1d2327; font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:.04em; padding:9px 12px; border-bottom:2px solid #e0e0e0; text-align:left; }
		.itgcoea-help-table td { padding:8px 12px; border-bottom:1px solid #f0f0f0; vertical-align:top; }
		.itgcoea-help-table tr:last-child td { border-bottom:none; }
		.itgcoea-help-table td:first-child { white-space:nowrap; width:210px; }
		.itgcoea-help-hook-table { width:100%; border-collapse:collapse; font-size:13px; margin-bottom:12px; }
		.itgcoea-help-hook-table th { background:#1d2327; color:#fff; font-weight:600; font-size:11px; text-transform:uppercase; letter-spacing:.04em; padding:8px 12px; border-bottom:2px solid #333; text-align:left; }
		.itgcoea-help-hook-table td { padding:8px 12px; border-bottom:1px solid #f0f0f0; vertical-align:top; }
		.itgcoea-help-hook-table tr:last-child td { border-bottom:none; }
		.itgcoea-help-hook-table td:first-child { white-space:nowrap; }
		.itgcoea-help-hook-table code { background:#e5eefb; color:#1558b0; border-radius:3px; padding:1px 5px; font-size:12px; }
		.itgcoea-help-code { background:#1e1e2e; color:#cdd6f4; font-size:12.5px; line-height:1.6; border-radius:7px; padding:14px 18px; overflow-x:auto; white-space:pre; font-family:Consolas,\'Fira Code\',monospace; margin:12px 0 0; }
		.itgcoea-help-icons { display:flex; gap:16px; flex-wrap:wrap; }
		.itgcoea-help-icon { display:flex; flex-direction:column; align-items:center; gap:6px; background:#fff; border:1px solid #dde8f7; border-radius:8px; padding:14px 22px; min-width:96px; }
		.itgcoea-help-icon svg { width:30px; height:30px; color:#1a73e8; stroke:#1a73e8; display:block; }
		.itgcoea-help-icon span { font-size:12px; font-weight:600; color:#555; }

		/* --- Help: use-case block --- */
		.itgcoea-help-section--case { background:#f8fff8; border:2px solid #c3e6c3; border-radius:10px; padding:22px 26px; position:relative; }
		.itgcoea-help-case__badge { display:inline-block; background:#1a8a1a; color:#fff; font-size:10px; font-weight:700; text-transform:uppercase; letter-spacing:.06em; border-radius:4px; padding:2px 8px; margin-bottom:10px; }
		.itgcoea-help-case__intro { color:#444; line-height:1.65; margin:0 0 20px; }
		.itgcoea-help-case-steps { counter-reset:itg-case-step; margin:0; padding:0; list-style:none; display:flex; flex-direction:column; }
		.itgcoea-help-case-steps>li { display:flex; flex-direction:column; gap:4px; padding:14px 0 14px 36px; border-bottom:1px solid #e0ece0; position:relative; }
		.itgcoea-help-case-steps>li:last-child { border-bottom:none; }
		.itgcoea-help-case-steps>li::before { content:counter(itg-case-step); counter-increment:itg-case-step; position:absolute; left:0; top:16px; width:24px; height:24px; background:#1a73e8; color:#fff; font-size:11px; font-weight:700; border-radius:50%; display:flex; align-items:center; justify-content:center; }
		.itgcoea-help-case-step__head { display:flex; align-items:center; gap:7px; margin-bottom:3px; }
		.itgcoea-help-case-step__head strong { font-size:13.5px; color:#1d2327; }
		.itgcoea-help-case-step__icon { font-size:13px; color:#1a73e8; line-height:1; }
		.itgcoea-help-case-steps>li>p { margin:0 0 6px; color:#555; font-size:13px; line-height:1.6; }
		.itgcoea-help-case-note { display:flex; align-items:flex-start; gap:7px; background:#e5eefb; border-left:3px solid #1a73e8; border-radius:0 5px 5px 0; padding:8px 12px; font-size:12px; color:#1558b0; line-height:1.55; margin-top:8px; }
		.itgcoea-help-case-note svg { flex-shrink:0; margin-top:1px; stroke:#1558b0; }
		.itgcoea-help-case-result { display:flex; align-items:flex-start; gap:10px; background:#e8f8e8; border:1px solid #b8ddb8; border-radius:7px; padding:12px 16px; margin-top:20px; font-size:13px; color:#1a5c1a; line-height:1.6; }
		.itgcoea-help-case-result svg { flex-shrink:0; margin-top:1px; }
		';
	}

	private static function admin_js(): string {
		return '
		document.addEventListener("DOMContentLoaded", function () {
			// Copy shortcode to clipboard.
			document.querySelectorAll(".itgcoea-copy-shortcode").forEach(function (btn) {
				btn.addEventListener("click", function () {
					var code = btn.getAttribute("data-copy");
					var done = function () {
						var orig = btn.textContent;
						btn.textContent = "✓";
						setTimeout(function () { btn.textContent = orig; }, 1200);
					};
					if (navigator.clipboard && navigator.clipboard.writeText) {
						navigator.clipboard.writeText(code).then(done, done);
					} else {
						var inp = btn.parentNode.querySelector("input");
						if (inp) { inp.select(); try { document.execCommand("copy"); } catch (e) {} done(); }
					}
				});
			});
			// Select the shortcode text on focus for easy manual copy.
			document.querySelectorAll(".itgcoea-shortcode-input").forEach(function (inp) {
				inp.addEventListener("focus", function () { inp.select(); });
			});
		});
		';
	}

	// ------------------------------------------------------------------ //
	//  Icon templates
	// ------------------------------------------------------------------ //

	/**
	 * Auto-select the icon variant based on the "Fill the icon" setting.
	 * Enabled → filled, disabled → outline.
	 *
	 * The final SVG is passed through the `itgcoea_button_icon` filter so a
	 * theme or another plugin can override the icon markup on the plugin's
	 * buttons. The filter receives the SVG string, the icon template slug
	 * and whether the filled variant is active.
	 */
	public static function get_icon_svg_auto( string $template = 'bars' ): string {
		$filled = (bool) self::get( 'fill_icon' );
		$svg    = $filled
			? self::get_icon_svg( $template )
			: self::get_icon_svg_outline( $template );

		/**
		 * Filter the icon markup rendered on the compare buttons.
		 *
		 * @param string $svg      The SVG markup for the icon.
		 * @param string $template The active icon template slug (bars|scales|layers).
		 * @param bool   $filled   Whether the filled variant is active.
		 */
		return (string) apply_filters( 'itgcoea_button_icon', $svg, $template, $filled );
	}

	/**
	 * Outline version — stroke, no fill. Color inherited via currentColor.
	 */
	public static function get_icon_svg_outline( string $template = 'bars' ): string {
		$attrs = 'xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" '
			. 'stroke="currentColor" stroke-width="2.4" stroke-linecap="round" '
			. 'stroke-linejoin="round" aria-hidden="true"';

		switch ( $template ) {
			case 'scales':
				return '<svg ' . $attrs . '><circle cx="12" cy="3.2" r="1.4"/><path d="M12 4.6V19.5M7.5 19.5h9M4 7.5h16"/><path d="M4 7.5V10M20 7.5V10"/><path d="M1 10a3 3 0 0 0 6 0M17 10a3 3 0 0 0 6 0"/></svg>';
			case 'layers':
				return '<svg ' . $attrs . '><path d="M12 3l8 4-8 4-8-4 8-4zM4 12l8 4 8-4M4 17l8 4 8-4"/></svg>';
			case 'bars':
			default:
				return '<svg ' . $attrs . '><line x1="20" y1="21" x2="20" y2="10"/><line x1="12" y1="21" x2="12" y2="3"/><line x1="4" y1="21" x2="4" y2="14"/></svg>';
		}
	}

	/**
	 * Filled version — solid shapes, no stroke. Color inherited via currentColor.
	 */
	public static function get_icon_svg( string $template = 'bars' ): string {
		$attrs = 'xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"';

		switch ( $template ) {
			case 'scales':
				return '<svg ' . $attrs . ' fill-rule="evenodd" clip-rule="evenodd"><path d="M12 1.6a1.9 1.9 0 0 0-.95 3.54L4.6 6.76a.85.85 0 0 0 .12 1.68l.16-.02 6.27-1.6V18H7a.85.85 0 0 0 0 1.7h10a.85.85 0 0 0 0-1.7h-4V6.82l6.27 1.6.16.02a.85.85 0 0 0 .12-1.68l-6.45-1.62A1.9 1.9 0 0 0 12 1.6Zm0 1.5a.4.4 0 1 1 0 .8.4.4 0 0 1 0-.8Z"/><path d="M4.5 6.6 8.2 14.5H.8L4.5 6.6Zm0 3.55L2.65 13h3.7L4.5 10.15ZM4.5 16.4a3.65 3.65 0 0 0 3.6-3.05H.9a3.65 3.65 0 0 0 3.6 3.05ZM19.5 6.6l3.7 7.9h-7.4l3.7-7.9Zm0 3.55L17.65 13h3.7L19.5 10.15Zm0 6.25a3.65 3.65 0 0 0 3.6-3.05h-7.2a3.65 3.65 0 0 0 3.6 3.05Z"/></svg>';
			case 'layers':
				return '<svg ' . $attrs . '><path d="M12 2l9 4.5-9 4.5-9-4.5L12 2z"/><path d="M3 11.5l9 4.5 9-4.5-1.8-.9L12 14.1 4.8 10.6 3 11.5z"/><path d="M3 16l9 4.5L21 16l-1.8-.9L12 18.6 4.8 15.1 3 16z"/></svg>';
			case 'bars':
			default:
				return '<svg ' . $attrs . '><rect x="2" y="13" width="5" height="8" rx="1"/><rect x="9.5" y="3" width="5" height="18" rx="1"/><rect x="17" y="9" width="5" height="12" rx="1"/></svg>';
		}
	}

	// ------------------------------------------------------------------ //
	//  Getter
	// ------------------------------------------------------------------ //

	public static function get( string $key, $default = null ) {
		static $cache = null;
		if ( null === $cache ) {
			$saved = get_option( self::OPTION_KEY, [] );
			$cache = array_merge( self::DEFAULTS, (array) $saved );
		}
		$value = array_key_exists( $key, $cache ) ? $cache[ $key ] : ( $default ?? ( self::DEFAULTS[ $key ] ?? null ) );
		return 'button_label' === $key && '' === $value ? __( 'Compare', 'itg-compare-easy' ) : $value;
	}
}
