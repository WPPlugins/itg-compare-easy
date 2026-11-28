<?php
/**
 * Elementor Widget: ITG Compare Table
 * Comparison table widget — renders the [itgcoea_compare] shortcode.
 *
 * @package ITG_Compare_Easy
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

use Elementor\Widget_Base;
use Elementor\Controls_Manager;

class ITGCOEA_Table_Widget extends Widget_Base {

	public function get_name(): string      { return 'itgcoea_compare_table'; }
	public function get_title(): string     { return __( 'ITG Compare Table', 'itg-compare-easy' ); }
	public function get_icon(): string      { return 'eicon-table'; }
	public function get_categories(): array { return [ 'general' ]; }
	public function get_keywords(): array   { return [ 'compare', 'woocommerce', 'table', 'itg' ]; }

	protected function register_controls(): void {
		$this->start_controls_section( 'section_content', [
			'label' => __( 'Settings', 'itg-compare-easy' ),
			'tab'   => Controls_Manager::TAB_CONTENT,
		] );

		$this->add_control( 'empty_message', [
			'label'       => __( 'Empty list message', 'itg-compare-easy' ),
			'type'        => Controls_Manager::TEXT,
			'default'     => __( 'The compare list is empty.', 'itg-compare-easy' ),
		] );

		$this->end_controls_section();
	}

	protected function render(): void {
		// Placeholder inside the editor.
		if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
			echo '<div style="padding:32px;text-align:center;background:#f0f6ff;border:2px dashed #1a73e8;border-radius:8px;color:#1a73e8;">'
				. '<span style="font-size:2rem;">⇌</span><br>'
				. esc_html__( 'ITG Compare Table — product comparison table', 'itg-compare-easy' )
				. '</div>';
			return;
		}

		$settings = $this->get_settings_for_display();
		$message  = isset( $settings['empty_message'] ) && is_string( $settings['empty_message'] )
			? $settings['empty_message'] : null;
		echo ITGCOEA_Shortcode::render_with_empty_message( $message ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
