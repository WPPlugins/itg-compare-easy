<?php
/**
 * ITGCOEA_Shortcode — the [itgcoea_compare] shortcode.
 *
 * Layout: no label column. The label is rendered in every cell, but in
 * non-first columns it is visibility:hidden to keep values aligned.
 * The table width is constrained and cards use a fixed width.
 *
 * @package ITG_Compare_Easy
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

class ITGCOEA_Shortcode {

	public static function init(): void {
		add_shortcode( 'itgcoea_compare', [ __CLASS__, 'render' ] );
		add_shortcode( 'itgcoea_compare_button', [ __CLASS__, 'render_button' ] );
	}

	/**
	 * [itgcoea_compare_button] — outputs the compare button for a product.
	 * Inside the WooCommerce loop the product_id is detected automatically;
	 * it can also be passed explicitly: [itgcoea_compare_button id="123"].
	 */
	public static function render_button( $atts ): string {
		$atts = shortcode_atts( [
			'id'       => 0,
			'showtext' => '',
		], $atts, 'itgcoea_compare_button' );

		$product_id = absint( $atts['id'] );

		if ( ! $product_id ) {
			global $product;
			if ( $product instanceof \WC_Product ) {
				$product_id = $product->get_id();
			} else {
				$product_id = (int) get_the_ID();
			}
		}

		if ( ! $product_id || ! ITGCOEA_Frontend::get_public_product( $product_id ) ) {
			return '';
		}

		$show_text = null;
		if ( '' !== $atts['showtext'] ) {
			$show_text = 'yes' === strtolower( (string) $atts['showtext'] );
		}

		return ITGCOEA_Frontend::render_button( $product_id, $show_text );
	}

	public static function render( $atts ): string {
		return self::render_with_empty_message();
	}

	public static function render_with_empty_message( ?string $empty_message = null ): string {
		if ( null === $empty_message ) {
			$empty_message = __( 'The compare list is empty.', 'itg-compare-easy' );
		}
		$ids = ITGCOEA_Cookie::get_items();

		if ( empty( $ids ) ) {
			return '<p class="itgcoea-empty">'
				. esc_html( $empty_message )
				. '</p>';
		}

		$products = [];
		foreach ( $ids as $id ) {
			$p = ITGCOEA_Frontend::get_public_product( $id );
			if ( $p ) { $products[ $id ] = $p; }
		}

		if ( empty( $products ) ) {
			return '<p class="itgcoea-empty">'
				. esc_html__( 'No products found.', 'itg-compare-easy' )
				. '</p>';
		}

		$attributes  = self::collect_attributes( $products );
		$meta_fields = (array) apply_filters( 'itgcoea_meta_fields', [] );

		ob_start();
		self::render_table( $products, $attributes, $meta_fields, $empty_message );
		$html = (string) ob_get_clean();

		/**
		 * Filter the full compare table HTML.
		 *
		 * @param string       $html     Rendered table markup.
		 * @param WC_Product[] $products Products in the comparison.
		 */
		return (string) apply_filters( 'itgcoea_table_html', $html, $products );
	}

	private static function collect_attributes( array $products ): array {
		$all = [];
		foreach ( $products as $product ) {
			foreach ( $product->get_attributes() as $key => $attr ) {
				if ( isset( $all[ $key ] ) ) { continue; }

				if ( $attr instanceof \WC_Product_Attribute && $attr->is_taxonomy() ) {
					// The key may be URL-encoded — decode it.
					$decoded = urldecode( $key );
					// Look up the attribute by taxonomy name (pa_X -> X).
					$slug    = preg_replace( '/^pa_/', '', $decoded );
					$label   = '';
					foreach ( wc_get_attribute_taxonomies() as $tax ) {
						if ( $tax->attribute_name === $slug ) {
							$label = $tax->attribute_label;
							break;
						}
					}
					$all[ $key ] = $label ?: wc_attribute_label( $decoded, $product );
				} else {
					$all[ $key ] = wc_attribute_label( $key, $product );
				}
			}
		}

		/**
		 * Filter the collected attribute columns (key => label).
		 *
		 * @param array        $all      Attribute key => label map.
		 * @param WC_Product[] $products Products in the comparison.
		 */
		return (array) apply_filters( 'itgcoea_attributes', $all, $products );
	}

	private static function get_attr_value( \WC_Product $product, string $key ): string {
		$attrs     = $product->get_attributes();
		$attribute = $attrs[ $key ] ?? null;

		// Taxonomy attribute (pa_*) — read term names via get_term().
		if ( $attribute instanceof \WC_Product_Attribute && $attribute->is_taxonomy() ) {
			$term_ids = $attribute->get_options();
			if ( ! empty( $term_ids ) ) {
				$taxonomy = urldecode( $attribute->get_name() );
				$names    = [];
				foreach ( $term_ids as $tid ) {
					$term = get_term( $tid, $taxonomy );
					if ( $term && ! is_wp_error( $term ) ) {
						$names[] = $term->name;
					}
				}
				return $names ? implode( ', ', $names ) : '—';
			}
			return '—';
		}

		// Custom attribute — the value is already a string.
		$val = $product->get_attribute( urldecode( $key ) );
		if ( '' === $val && is_string( $attribute ) ) {
			$val = $attribute;
		}
		return $val !== '' ? $val : '—';
	}

	/**
	 * Render a single product card (the <th> content in the table header).
	 * Wrapped in the itgcoea_product_card_html filter so the card markup on
	 * the compare page can be customized.
	 */
	private static function render_product_card( \WC_Product $product ): string {
		$id = $product->get_id();

		/**
		 * Fires before a product card is rendered on the compare page.
		 *
		 * @param WC_Product $product Product being rendered.
		 */
		do_action( 'itgcoea_before_product_card', $product );

		ob_start(); ?>
		<div class="itgcoea-card__inner">

			<button class="itgcoea-remove-btn" data-product-id="<?php echo esc_attr( $id ); ?>"
				title="<?php esc_attr_e( 'Remove from compare', 'itg-compare-easy' ); ?>">
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
					<polyline points="3 6 5 6 17 6"/><path d="M16 6l-1 11H5L4 6"/><path d="M8 6V4h4v2"/>
				</svg>
			</button>

			<a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="itgcoea-card__img-link">
				<?php
				$thumb = get_the_post_thumbnail_url( $id, 'woocommerce_thumbnail' );
				if ( $thumb ) {
					echo '<img src="' . esc_url( $thumb ) . '" alt="' . esc_attr( $product->get_name() ) . '" class="itgcoea-card__img">';
				} else {
					echo wc_placeholder_img( 'woocommerce_thumbnail', [ 'class' => 'itgcoea-card__img' ] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				}
				?>
			</a>

			<a href="<?php echo esc_url( $product->get_permalink() ); ?>" class="itgcoea-card__name">
				<?php echo esc_html( $product->get_name() ); ?>
			</a>

			<div class="itgcoea-card__bottom">
				<div class="itgcoea-card__price">
					<?php echo $product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>

				<div class="itgcoea-card__cart">
				<?php
				echo apply_filters( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
					'woocommerce_loop_add_to_cart_link', // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Standard WooCommerce filter.
					sprintf(
						'<a href="%s" data-quantity="1" class="%s" %s>%s</a>',
						esc_url( $product->add_to_cart_url() ),
						esc_attr( implode( ' ', array_filter( [
							'button itgcoea-card__cart-btn',
							'product_type_' . $product->get_type(),
							$product->is_purchasable() && $product->is_in_stock() ? 'add_to_cart_button' : '',
							$product->supports( 'ajax_add_to_cart' ) && $product->is_purchasable() && $product->is_in_stock() ? 'ajax_add_to_cart' : '',
						] ) ) ),
						wc_implode_html_attributes( [
							'data-product_id'  => $product->get_id(),
							'data-product_sku' => $product->get_sku(),
							'aria-label'       => $product->add_to_cart_description(),
							'rel'              => 'nofollow',
						] ),
						esc_html( $product->add_to_cart_text() )
					),
					$product
				);
				?>
				</div><!-- /.itgcoea-card__cart -->
			</div><!-- /.itgcoea-card__bottom -->

		</div><!-- /.itgcoea-card__inner -->
		<?php
		$html = (string) ob_get_clean();

		/**
		 * Filter a product card's markup on the compare page.
		 *
		 * @param string     $html    Card HTML.
		 * @param WC_Product $product Product being rendered.
		 */
		$html = (string) apply_filters( 'itgcoea_product_card_html', $html, $product );

		/**
		 * Fires after a product card is rendered on the compare page.
		 *
		 * @param WC_Product $product Product being rendered.
		 */
		do_action( 'itgcoea_after_product_card', $product );

		return $html;
	}

	/**
	 * Restrict and reorder the comparison rows using the admin setting
	 * ITGCOEA_Settings 'compare_rows'. When the setting is empty every row
	 * is kept in its natural order (legacy behavior).
	 *
	 * Setting keys use ITGCOEA_Settings::ROW_STOCK ('_stock') for the
	 * availability row and 'attr_pa_...' for attribute rows, while the row
	 * definitions use 'stock' / 'attr_...'. We normalize the stock key so
	 * the two match.
	 *
	 * @param array $rows Row definitions built in render_table().
	 * @return array Filtered/reordered rows.
	 */
	private static function filter_selected_rows( array $rows ): array {
		if ( ! class_exists( 'ITGCOEA_Settings' ) ) {
			return $rows;
		}

		$selected = (array) ITGCOEA_Settings::get( 'compare_rows' );
		if ( empty( $selected ) ) {
			return $rows;
		}

		// Map each row by its normalized key so we can look it up quickly.
		$by_key = [];
		foreach ( $rows as $row ) {
			$key = ( 'stock' === ( $row['row_key'] ?? '' ) )
				? ITGCOEA_Settings::ROW_STOCK
				: (string) ( $row['row_key'] ?? '' );
			$by_key[ $key ] = $row;
		}

		// Emit rows in the order chosen in the settings, skipping any that are
		// not present for the current products.
		$out = [];
		foreach ( $selected as $key ) {
			if ( isset( $by_key[ $key ] ) ) {
				$out[] = $by_key[ $key ];
			}
		}

		// If nothing matched (e.g. selected attributes absent from these
		// products), fall back to the full set so the table is never empty.
		return $out ?: $rows;
	}

	private static function render_table( array $products, array $attributes, array $meta_fields, string $empty_message ): void {
		$prod_keys = array_keys( $products );
		$count     = count( $products );

		// Build the specification rows.
		$rows = [];

		$stock_values = [];
		foreach ( $products as $product ) {
			$stock_values[] = $product->is_in_stock()
				? __( 'In stock', 'itg-compare-easy' )
				: __( 'Out of stock', 'itg-compare-easy' );
		}
		$rows[] = [
			'label'    => __( 'Availability', 'itg-compare-easy' ),
			'row_key'  => 'stock',
			'values'   => $stock_values,
			'is_stock' => true,
		];

		foreach ( $attributes as $attr_key => $attr_label ) {
			$values = [];
			foreach ( $products as $product ) {
				$values[] = self::get_attr_value( $product, $attr_key );
			}
			$rows[] = [ 'label' => $attr_label, 'row_key' => 'attr_' . $attr_key, 'values' => $values ];
		}

		foreach ( $meta_fields as $meta_key => $meta_label ) {
			$values = [];
			foreach ( $products as $id => $product ) {
				$values[] = get_post_meta( $id, $meta_key, true ) ?: '—';
			}
			$rows[] = [ 'label' => $meta_label, 'row_key' => 'meta_' . $meta_key, 'values' => $values ];
		}

		// Restrict/reorder rows according to the "Rows in the comparison table"
		// setting. Empty selection = show everything, exactly as before.
		$rows = self::filter_selected_rows( $rows );

		/**
		 * Filter the full set of comparison rows before rendering.
		 *
		 * @param array        $rows     Row definitions.
		 * @param WC_Product[] $products Products in the comparison.
		 */
		$rows = (array) apply_filters( 'itgcoea_table_rows', $rows, $products );
		?>
		<div class="itgcoea-wrap" id="itgcoea-table-wrap" data-empty-message="<?php echo esc_attr( $empty_message ); ?>">

			<div class="itgcoea-toolbar">
				<label class="itgcoea-diff-toggle">
					<input type="checkbox" id="itgcoea-diff-chk" />
					<span class="itgcoea-diff-toggle__track">
						<span class="itgcoea-diff-toggle__thumb"></span>
					</span>
					<span class="itgcoea-diff-toggle__label"><?php esc_html_e( 'Differences only', 'itg-compare-easy' ); ?></span>
				</label>
				<button type="button" id="itgcoea-clear-btn" class="itgcoea-toolbar__clear">
					<?php esc_html_e( 'Clear compare', 'itg-compare-easy' ); ?>
				</button>
			</div>

			<div class="itgcoea-table-scroll">
			<table class="itgcoea-table" data-count="<?php echo esc_attr( $count ); ?>">
				<thead>
					<tr class="itgcoea-row--header">
						<?php foreach ( $products as $id => $product ) : ?>
						<th class="itgcoea-col-product" data-product-id="<?php echo esc_attr( $id ); ?>">
						<?php echo self::render_product_card( $product ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						</th>
						<?php endforeach; ?>
					</tr>
				</thead>

				<tbody>
				<?php foreach ( $rows as $row ) :
					$values   = $row['values'];
					$all_same = count( array_unique( $values ) ) === 1;
					$is_stock = ! empty( $row['is_stock'] );
				?>
				<tr class="itgcoea-row<?php echo $all_same ? ' itgcoea-row--same' : ''; ?>"
					data-row="<?php echo esc_attr( $row['row_key'] ); ?>">

					<?php foreach ( $prod_keys as $col_idx => $pid ) :
						$val      = $values[ $col_idx ] ?? '—';
						$is_first = ( $col_idx === 0 );
					?>
					<td class="itgcoea-cell<?php echo $is_first ? ' itgcoea-cell--first' : ''; ?>"
						data-value="<?php echo esc_attr( $val ); ?>">

						<?php /*
						 * The label is rendered in EVERY cell.
						 * In the first cell it is visible; elsewhere visibility:hidden.
						 * This keeps the block height equal in each cell and aligns
						 * the values horizontally.
						 */ ?>
						<span class="itgcoea-cell__label<?php echo $is_first ? '' : ' itgcoea-cell__label--hidden'; ?>">
							<?php echo esc_html( $row['label'] ); ?>
						</span>

						<?php if ( $is_stock ) : ?>
							<span class="itgcoea-stock itgcoea-stock--<?php echo $products[ $pid ]->is_in_stock() ? 'in' : 'out'; ?>">
								<?php echo esc_html( $val ); ?>
							</span>
						<?php else : ?>
							<span class="itgcoea-cell__value"><?php echo esc_html( $val ); ?></span>
						<?php endif; ?>

					</td>
					<?php endforeach; ?>
				</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
			</div>
		</div>
		<?php
	}
}
