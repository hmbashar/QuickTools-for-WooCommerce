<?php
/**
 * Store Snapshot screen under the WooCommerce menu.
 *
 * @package QuickToolsForWooCommerce
 * @since   2.0.0
 */

namespace QTFW\Includes\Admin\Classes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows today's sales, low-stock products and top sellers.
 */
class Store_Snapshot {

	/**
	 * Transient holding the snapshot data.
	 *
	 * @var string
	 */
	const TRANSIENT = 'qtfw_store_snapshot';

	/**
	 * Cache lifetime in seconds.
	 *
	 * @var int
	 */
	const CACHE_TTL = 600;

	/**
	 * Products listed per section.
	 *
	 * @var int
	 */
	const LIST_SIZE = 5;

	/**
	 * Maximum orders summed for today's figures.
	 *
	 * @var int
	 */
	const ORDER_LIMIT = 1000;

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_page' ), 60 );
		add_action( 'woocommerce_order_status_changed', array( __CLASS__, 'flush_cache' ) );
		add_action( 'woocommerce_product_set_stock', array( __CLASS__, 'flush_cache' ) );
		add_action( 'woocommerce_variation_set_stock', array( __CLASS__, 'flush_cache' ) );
	}

	/**
	 * Clear the cached snapshot.
	 */
	public static function flush_cache() {
		delete_transient( self::TRANSIENT );
	}

	/**
	 * Add the screen under the WooCommerce menu.
	 */
	public function register_page() {
		add_submenu_page(
			'woocommerce',
			__( 'Store Snapshot', 'quicktools-for-woocommerce' ),
			__( 'Store Snapshot', 'quicktools-for-woocommerce' ),
			'view_woocommerce_reports',
			'qtfw-snapshot',
			array( $this, 'render' )
		);
	}

	/**
	 * Output the screen.
	 */
	public function render() {
		if ( ! current_user_can( 'view_woocommerce_reports' ) ) {
			return;
		}

		$data = $this->get_data();

		echo '<div class="wrap qtfw-snapshot">';
		echo '<h1>' . esc_html__( 'Store Snapshot', 'quicktools-for-woocommerce' ) . '</h1>';
		echo '<div class="qtfw-snapshot__stats">';
		printf(
			'<div class="qtfw-snapshot__stat"><strong>%1$s</strong><span>%2$s</span></div>',
			esc_html( number_format_i18n( $data['orders'] ) ),
			esc_html__( 'Paid orders today', 'quicktools-for-woocommerce' )
		);
		printf(
			'<div class="qtfw-snapshot__stat"><strong>%1$s</strong><span>%2$s</span></div>',
			wp_kses_post( wc_price( $data['revenue'] ) ),
			esc_html__( 'Sales today', 'quicktools-for-woocommerce' )
		);
		echo '</div>';

		$this->render_list(
			__( 'Low stock', 'quicktools-for-woocommerce' ),
			$data['low_stock'],
			/* translators: %s: units left */
			__( '%s left', 'quicktools-for-woocommerce' ),
			__( 'Nothing is running low.', 'quicktools-for-woocommerce' )
		);
		$this->render_list(
			__( 'Top sellers', 'quicktools-for-woocommerce' ),
			$data['top_sellers'],
			/* translators: %s: units sold */
			__( '%s sold', 'quicktools-for-woocommerce' ),
			__( 'No sales yet.', 'quicktools-for-woocommerce' )
		);
		echo '</div>';
	}

	/**
	 * Output one product list.
	 *
	 * @param string          $title  Section title.
	 * @param array<int, int> $items  Product ID => quantity.
	 * @param string          $format Quantity label format.
	 * @param string          $none   Empty-state text.
	 */
	private function render_list( $title, $items, $format, $none ) {
		echo '<h2>' . esc_html( $title ) . '</h2>';

		if ( empty( $items ) ) {
			echo '<p>' . esc_html( $none ) . '</p>';
			return;
		}

		echo '<ul>';

		foreach ( $items as $product_id => $quantity ) {
			$product = wc_get_product( $product_id );

			if ( ! $product instanceof \WC_Product ) {
				continue;
			}

			$edit_id = $product->get_parent_id() ? $product->get_parent_id() : $product->get_id();

			printf(
				'<li><a href="%1$s">%2$s</a><span>%3$s</span></li>',
				esc_url( (string) get_edit_post_link( $edit_id ) ),
				esc_html( $product->get_name() ),
				esc_html( sprintf( $format, number_format_i18n( $quantity ) ) )
			);
		}

		echo '</ul>';
	}

	/**
	 * Get the cached snapshot, building it when needed.
	 *
	 * @return array{orders: int, revenue: float, low_stock: array<int, int>, top_sellers: array<int, int>}
	 */
	private function get_data() {
		$today  = current_datetime()->format( 'Y-m-d' );
		$cached = get_transient( self::TRANSIENT );

		if ( is_array( $cached ) && isset( $cached['date'] ) && $cached['date'] === $today ) {
			return $cached;
		}

		$orders = wc_get_orders(
			array(
				'type'         => 'shop_order',
				'status'       => wc_get_is_paid_statuses(),
				'date_created' => '>=' . current_datetime()->setTime( 0, 0 )->getTimestamp(),
				'limit'        => self::ORDER_LIMIT,
			)
		);

		$revenue = 0.0;

		foreach ( $orders as $order ) {
			$revenue += (float) $order->get_total() - (float) $order->get_total_refunded();
		}

		$data = array(
			'date'        => $today,
			'orders'      => count( $orders ),
			'revenue'     => $revenue,
			'low_stock'   => $this->query_low_stock(),
			'top_sellers' => $this->query_top_sellers(),
		);

		set_transient( self::TRANSIENT, $data, self::CACHE_TTL );

		return $data;
	}

	/**
	 * Published products at or below their low-stock threshold.
	 *
	 * @return array<int, int> Product ID => stock quantity.
	 */
	private function query_low_stock() {
		global $wpdb;

		$default = (int) get_option( 'woocommerce_notify_low_stock_amount', 2 );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- result is cached in a transient.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID, l.stock_quantity
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->prefix}wc_product_meta_lookup l ON l.product_id = p.ID
				LEFT JOIN {$wpdb->postmeta} m ON m.post_id = p.ID AND m.meta_key = '_low_stock_amount'
				WHERE p.post_type IN ( 'product', 'product_variation' )
					AND p.post_status = 'publish'
					AND l.stock_quantity IS NOT NULL
					AND l.stock_quantity <= CAST( COALESCE( NULLIF( m.meta_value, '' ), %d ) AS SIGNED )
				ORDER BY l.stock_quantity ASC
				LIMIT %d",
				$default,
				self::LIST_SIZE
			)
		);

		return array_map( 'intval', wp_list_pluck( (array) $rows, 'stock_quantity', 'ID' ) );
	}

	/**
	 * Published products with the most lifetime sales.
	 *
	 * @return array<int, int> Product ID => units sold.
	 */
	private function query_top_sellers() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- result is cached in a transient.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT p.ID, l.total_sales
				FROM {$wpdb->posts} p
				INNER JOIN {$wpdb->prefix}wc_product_meta_lookup l ON l.product_id = p.ID
				WHERE p.post_type = 'product'
					AND p.post_status = 'publish'
					AND l.total_sales > 0
				ORDER BY l.total_sales DESC
				LIMIT %d",
				self::LIST_SIZE
			)
		);

		return array_map( 'intval', wp_list_pluck( (array) $rows, 'total_sales', 'ID' ) );
	}
}
