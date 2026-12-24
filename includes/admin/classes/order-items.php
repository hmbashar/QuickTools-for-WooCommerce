<?php
/**
 * Order Items column for the WooCommerce orders list.
 *
 * @package QuickToolsForWooCommerce
 * @since   2.2.0
 */

namespace QTFW\Includes\Admin\Classes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Lists the products and quantities of each order on the orders list.
 */
class Order_Items {

	/**
	 * Items shown before the rest are summarised.
	 *
	 * @var int
	 */
	const VISIBLE = 3;

	/**
	 * Register hooks for legacy and HPOS order screens.
	 */
	public function __construct() {
		add_filter( 'manage_edit-shop_order_columns', array( $this, 'add_column' ) );
		add_action( 'manage_shop_order_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( $this, 'add_column' ) );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( $this, 'render_column' ), 10, 2 );
	}

	/**
	 * Add the column before Order Total.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function add_column( $columns ) {
		if ( ! current_user_can( 'edit_shop_orders' ) ) {
			return $columns;
		}

		$new_columns = array();

		foreach ( $columns as $key => $title ) {
			if ( 'order_total' === $key ) {
				$new_columns['qtfw_order_items'] = __( 'Items', 'quicktools-for-woocommerce' );
			}

			$new_columns[ $key ] = $title;
		}

		return $new_columns;
	}

	/**
	 * Output the item list.
	 *
	 * @param string        $column      Column key.
	 * @param int|\WC_Order $order_or_id Order object (HPOS) or post ID (legacy).
	 */
	public function render_column( $column, $order_or_id ) {
		if ( 'qtfw_order_items' !== $column || ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		$order = $order_or_id instanceof \WC_Order ? $order_or_id : wc_get_order( $order_or_id );
		$items = $order ? array_values( $order->get_items() ) : array();

		if ( ! $items ) {
			echo '&mdash;';
			return;
		}

		echo '<ul class="qtfw-order-items">';

		foreach ( array_slice( $items, 0, self::VISIBLE ) as $item ) {
			$product = $item instanceof \WC_Order_Item_Product ? $item->get_product() : false;
			$image   = $product ? $product->get_image( array( 28, 28 ) ) : wc_placeholder_img( array( 28, 28 ) );

			printf(
				'<li><span class="qtfw-order-items__thumb">%1$s</span><span class="qtfw-order-items__name">%2$s</span><span class="qtfw-order-items__qty">&times;%3$s</span></li>',
				wp_kses_post( $image ),
				esc_html( $item->get_name() ),
				esc_html( number_format_i18n( $item->get_quantity() ) )
			);
		}

		$more = count( $items ) - self::VISIBLE;

		if ( $more > 0 ) {
			echo '<li class="qtfw-order-items__more">' . esc_html(
				sprintf(
					/* translators: %s: number of further items */
					__( '+%s more', 'quicktools-for-woocommerce' ),
					number_format_i18n( $more )
				)
			) . '</li>';
		}

		echo '</ul>';
	}
}
