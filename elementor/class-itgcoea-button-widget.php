<?php
/**
 * Elementor Widget: ITG Compare Button
 *
 * Link button to the compare page with a product counter.
 * Matches the ITG WishList Button in its set of controls.
 *
 * Controls:
 *  — Content : page URL, text, icon, counter
 *  — Style   : typography, color/background (normal + hover), padding,
 *              border radius, shadow, icon size
 *  — Counter : badge background, digit color, badge size
 *
 * @package ITG_Compare_Easy
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Box_Shadow;

class ITGCOEA_Button_Widget extends Widget_Base {

	public function get_name(): string      { return 'itgcoea_compare_button'; }
	public function get_title(): string     { return __( 'ITG Compare Button', 'itg-compare-easy' ); }
	public function get_icon(): string      { return 'eicon-bar-chart'; }
	public function get_categories(): array { return [ 'general' ]; }
	public function get_keywords(): array   { return [ 'compare', 'woocommerce', 'chart', 'counter', 'itg' ]; }

	/* ================================================================
	 * Controls
	 * ============================================================== */

	protected function register_controls(): void {

		/* ---- Content ---- */
		$this->start_controls_section( 'sec_content', [
			'label' => __( 'Button', 'itg-compare-easy' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		] );

		$this->add_control( 'button_url', [
			'label'         => __( 'Compare page link', 'itg-compare-easy' ),
			'type'          => Controls_Manager::URL,
			'placeholder'   => ITGCOEA_Page_Setup::get_page_url(),
			'default'       => [ 'url' => ITGCOEA_Page_Setup::get_page_url() ],
			'show_external' => false,
		] );

		$this->add_control( 'button_text', [
			'label'   => __( 'Button text', 'itg-compare-easy' ),
			'type'    => Controls_Manager::TEXT,
			'default' => __( 'Compare', 'itg-compare-easy' ),
		] );

		$this->add_control( 'show_icon', [
			'label'        => __( 'Show icon', 'itg-compare-easy' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->add_control( 'show_text', [
			'label'        => __( 'Show text', 'itg-compare-easy' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
			'condition'    => [ 'button_text!' => '' ],
		] );

		$this->add_control( 'show_badge', [
			'label'        => __( 'Show counter', 'itg-compare-easy' ),
			'type'         => Controls_Manager::SWITCHER,
			'return_value' => 'yes',
			'default'      => 'yes',
		] );

		$this->end_controls_section();

		/* ---- Style: button ---- */
		$this->start_controls_section( 'sec_style_btn', [
			'label' => __( 'Button style', 'itg-compare-easy' ),
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'     => 'btn_typography',
			'selector' => '{{WRAPPER}} .itgcoea-el-btn',
		] );

		$this->start_controls_tabs( 'btn_tabs' );

		$this->start_controls_tab( 'btn_tab_normal', [ 'label' => __( 'Normal', 'itg-compare-easy' ) ] );

		$this->add_control( 'btn_text_color', [
			'label'     => __( 'Text / icon color', 'itg-compare-easy' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#111111',
			'selectors' => [ '{{WRAPPER}} .itgcoea-el-btn' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'btn_bg_color', [
			'label'     => __( 'Background', 'itg-compare-easy' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .itgcoea-el-btn' => 'background-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();

		$this->start_controls_tab( 'btn_tab_hover', [ 'label' => __( 'Hover', 'itg-compare-easy' ) ] );

		$this->add_control( 'btn_text_color_hover', [
			'label'     => __( 'Text / icon color', 'itg-compare-easy' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#e2401c',
			'selectors' => [ '{{WRAPPER}} .itgcoea-el-btn:hover' => 'color: {{VALUE}};' ],
		] );

		$this->add_control( 'btn_bg_color_hover', [
			'label'     => __( 'Background', 'itg-compare-easy' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .itgcoea-el-btn:hover' => 'background-color: {{VALUE}};' ],
		] );

		$this->end_controls_tab();
		$this->end_controls_tabs();

		$this->add_responsive_control( 'btn_padding', [
			'label'      => __( 'Padding', 'itg-compare-easy' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', '%' ],
			'default'    => [
				'top' => '6', 'right' => '10',
				'bottom' => '6', 'left' => '10',
				'unit' => 'px', 'isLinked' => false,
			],
			'selectors'  => [
				'{{WRAPPER}} .itgcoea-el-btn' =>
					'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );

		$this->add_control( 'btn_border_radius', [
			'label'      => __( 'Border radius', 'itg-compare-easy' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'default'    => [
				'top' => '6', 'right' => '6',
				'bottom' => '6', 'left' => '6',
				'unit' => 'px', 'isLinked' => true,
			],
			'selectors'  => [
				'{{WRAPPER}} .itgcoea-el-btn' =>
					'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
			],
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'btn_shadow',
			'selector' => '{{WRAPPER}} .itgcoea-el-btn',
		] );

		$this->add_control( 'icon_size', [
			'label'     => __( 'Icon size (px)', 'itg-compare-easy' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 12, 'max' => 60 ] ],
			'default'   => [ 'size' => 36, 'unit' => 'px' ],
			'selectors' => [
				'{{WRAPPER}} .itgcoea-el-btn__icon svg' => 'width: {{SIZE}}px; height: {{SIZE}}px;',
			],
			'condition' => [ 'show_icon' => 'yes' ],
		] );

		$this->end_controls_section();

		/* ---- Style: counter badge ---- */
		$this->start_controls_section( 'sec_style_badge', [
			'label'     => __( 'Counter', 'itg-compare-easy' ),
			'tab'       => Controls_Manager::TAB_STYLE,
			'condition' => [ 'show_badge' => 'yes' ],
		] );

		$this->add_control( 'badge_bg', [
			'label'     => __( 'Badge background', 'itg-compare-easy' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ff0000',
			'selectors' => [ '{{WRAPPER}} .itgcoea-el-btn__badge' => 'background-color: {{VALUE}} !important;' ],
		] );

		$this->add_control( 'badge_color', [
			'label'     => __( 'Digit color', 'itg-compare-easy' ),
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => [ '{{WRAPPER}} .itgcoea-el-btn__badge' => 'color: {{VALUE}} !important;' ],
		] );

		$this->add_control( 'badge_size', [
			'label'     => __( 'Badge size (px)', 'itg-compare-easy' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => 8, 'max' => 40 ] ],
			'default'   => [ 'size' => 16, 'unit' => 'px' ],
			'selectors' => [
				'{{WRAPPER}} .itgcoea-el-btn__badge' => 'width: {{SIZE}}px !important; height: {{SIZE}}px !important; min-width: {{SIZE}}px !important;',
			],
		] );

		$this->add_responsive_control( 'badge_position_top', [
			'label'     => __( 'Offset top (px)', 'itg-compare-easy' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => -30, 'max' => 30 ] ],
			'default'   => [ 'size' => 0, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .itgcoea-el-btn__badge' => 'top: {{SIZE}}px !important;' ],
		] );

		$this->add_responsive_control( 'badge_position_right', [
			'label'     => __( 'Offset right (px)', 'itg-compare-easy' ),
			'type'      => Controls_Manager::SLIDER,
			'range'     => [ 'px' => [ 'min' => -30, 'max' => 30 ] ],
			'default'   => [ 'size' => 3, 'unit' => 'px' ],
			'selectors' => [ '{{WRAPPER}} .itgcoea-el-btn__badge' => 'right: {{SIZE}}px !important;' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'badge_typography',
			'selector'       => '{{WRAPPER}} .itgcoea-el-btn__badge',
			'fields_options' => [
				'font_family' => [ 'default' => 'Montserrat' ],
				'font_size'   => [ 'default' => [ 'size' => 10, 'unit' => 'px' ] ],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'size' => 15, 'unit' => 'px' ] ],
			],
		] );

		$this->add_responsive_control( 'badge_padding', [
			'label'      => __( 'Padding', 'itg-compare-easy' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em' ],
			'default'    => [ 'top' => '0', 'right' => '0', 'bottom' => '0', 'left' => '0', 'unit' => 'px', 'isLinked' => true ],
			'selectors'  => [ '{{WRAPPER}} .itgcoea-el-btn__badge' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;' ],
		] );

		$this->add_responsive_control( 'badge_border_radius', [
			'label'      => __( 'Corner radius', 'itg-compare-easy' ),
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%' ],
			'default'    => [ 'top' => '100', 'right' => '100', 'bottom' => '100', 'left' => '100', 'unit' => '%', 'isLinked' => true ],
			'selectors'  => [ '{{WRAPPER}} .itgcoea-el-btn__badge' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;' ],
		] );

		$this->add_control( 'badge_shadow_note', [
			'type'            => Controls_Manager::RAW_HTML,
			'raw'             => __( 'The shadow is off by default, like the cart counter. Enable it below if needed.', 'itg-compare-easy' ),
			'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
		] );

		$this->add_group_control( Group_Control_Box_Shadow::get_type(), [
			'name'     => 'badge_shadow',
			'selector' => '{{WRAPPER}} .itgcoea-el-btn__badge',
		] );

		$this->end_controls_section();
	}

	/* ================================================================
	 * Render
	 * ============================================================== */

	protected function render(): void {
		$s     = $this->get_settings_for_display();
		$count = ITGCOEA_Cookie::count();

		$url = ! empty( $s['button_url']['url'] )
			? $s['button_url']['url']
			: ITGCOEA_Page_Setup::get_page_url();

		$text       = $s['button_text'] ?: __( 'Compare', 'itg-compare-easy' );
		$show_icon  = 'yes' === $s['show_icon'];
		$show_text  = 'yes' === ( $s['show_text'] ?? 'yes' );
		$show_badge = 'yes' === $s['show_badge'];
		$fill_icon  = (bool) ITGCOEA_Settings::get( 'fill_icon' );
		?>
		<div class="itgcoea-el-btn-wrap">
			<a href="<?php echo esc_url( $url ); ?>"
				class="itgcoea-el-btn<?php echo $fill_icon ? ' itgcoea-el-btn--filled' : ''; ?>"
				aria-label="<?php echo esc_attr( $text ); ?>">

				<?php if ( $show_icon ) : ?>
				<span class="itgcoea-el-btn__icon" aria-hidden="true">
					<?php
					// The icon and its style (filled / outline) come from the plugin settings.
					echo ITGCOEA_Settings::get_icon_svg_auto( (string) ITGCOEA_Settings::get( 'icon_template' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					?>
				</span>
				<?php endif; ?>

				<?php if ( $show_text ) : ?>
				<span class="itgcoea-el-btn__text"><?php echo esc_html( $text ); ?></span>
				<?php endif; ?>

				<?php if ( $show_badge ) : ?>
				<span class="itgcoea-el-btn__badge itgcoea-count-badge"
					<?php echo $count === 0 ? 'style="display:none"' : ''; ?>><span class="itgcoea-el-btn__badge__num"><?php echo esc_html( $count ); ?></span></span>
				<?php endif; ?>

			</a>
		</div>
		<?php
	}

	protected function content_template(): void {}
}
