<?php
/**
 * Admin Last Sold column for the products list table.
 *
 * @package QuickToolsForWooCommerce
 * @since   2.1.0
 */

namespace QTFW\Includes\Admin\Classes;

use Automattic\WooCommerce\Utilities\OrderUtil;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows when each product was last part of a paid order.
 */
class Last_Sold {

	/**
	 * Request-level map of product ID => GMT date of the latest paid order.
	 *
	 * @var array<int, string>|null
	 */
	private $dates = null;

	/**
	 * Register product list table hooks.
	 */
	public function __construct() {
		add_filter( 'manage_edit-product_columns', array( $this, 'add_column' ) );
		add_action( 'manage_product_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
	}

	/**
	 * Insert the column after the product name.
	 *
	 * @param array $columns Existing columns.
	 * @return array
	 */
	public function add_column( $columns ) {
		if ( ! current_user_can( 'edit_products' ) ) {
			return $columns;
		}

		$new_columns = array();

		foreach ( $columns as $key => $column ) {
			$new_columns[ $key ] = $column;

			if ( 'name' === $key ) {
				$new_columns['qtfw_last_sold'] = __( 'Last Sold', 'quicktools-for-woocommerce' );
			}
		}

		return $new_columns;
	}

	/**
	 * Output how long ago the product last sold.
	 *
	 * @param string $column  Column key.
	 * @param int    $post_id Product ID.
	 */
	public function render_column( $column, $post_id ) {
		if ( 'qtfw_last_sold' !== $column || ! current_user_can( 'edit_products' ) ) {
			return;
		}

		if ( null === $this->dates ) {
			global $wp_query;

			$ids         = wp_list_pluck( (array) $wp_query->posts, 'ID' );
			$this->dates = $this->query_dates( $ids ? $ids : array( $post_id ) );
		}

		if ( empty( $this->dates[ $post_id ] ) ) {
			$this->print_pill( 'never', __( 'Never', 'quicktools-for-woocommerce' ), __( 'No paid order yet', 'quicktools-for-woocommerce' ) );
			return;
		}

		$time = strtotime( $this->dates[ $post_id ] . ' UTC' );
		$age  = time() - $time;

		if ( $age <= WEEK_IN_SECONDS ) {
			$tier = 'fresh';
		} elseif ( $age <= MONTH_IN_SECONDS ) {
			$tier = 'recent';
		} else {
			$tier = 'stale';
		}

		$this->print_pill(
			$tier,
			sprintf(
				/* translators: %s: human readable time difference */
				__( '%s ago', 'quicktools-for-woocommerce' ),
				human_time_diff( $time, time() )
			),
			wp_date( get_option( 'date_format' ), $time )
		);
	}

	/**
	 * Print the pill.
	 *
	 * @param string $tier    Age tier: fresh|recent|stale|never.
	 * @param string $text    Visible text.
	 * @param string $tooltip Tooltip text.
	 */
	private function print_pill( $tier, $text, $tooltip ) {
		printf(
			'<span class="qtfw-pill qtfw-pill--%1$s" title="%2$s"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>%3$s</span>',
			esc_attr( $tier ),
			esc_attr( $tooltip ),
			esc_html( $text )
		);
	}

	/**
	 * Latest paid order date for each product, for HPOS or post-based orders.
	 *
	 * @param int[] $ids Product IDs.
	 * @return array<int, string>
	 */
	private function query_dates( $ids ) {
		global $wpdb;

		$ids      = array_map( 'absint', $ids );
		$statuses = array_map(
			static function ( $status ) {
				return 'wc-' . $status;
			},
			wc_get_is_paid_statuses()
		);

		$id_marks     = implode( ',', array_fill( 0, count( $ids ), '%d' ) );
		$status_marks = implode( ',', array_fill( 0, count( $statuses ), '%s' ) );

		if ( class_exists( OrderUtil::class ) && OrderUtil::custom_orders_table_usage_is_enabled() ) {
			$from   = "{$wpdb->prefix}wc_orders o";
			$key    = 'o.id';
			$date   = 'o.date_created_gmt';
			$status = 'o.status';
			$type   = 'o.type';
		} else {
			$from   = "{$wpdb->posts} o";
			$key    = 'o.ID';
			$date   = 'o.post_date_gmt';
			$status = 'o.post_status';
			$type   = 'o.post_type';
		}

		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders, WordPress.DB.DirectDatabaseQuery -- identifiers are fixed strings above; values are prepared.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT CAST( m.meta_value AS UNSIGNED ) AS product_id, MAX( {$date} ) AS last_sold
				FROM {$from}
				INNER JOIN {$wpdb->prefix}woocommerce_order_items i ON i.order_id = {$key} AND i.order_item_type = 'line_item'
				INNER JOIN {$wpdb->prefix}woocommerce_order_itemmeta m ON m.order_item_id = i.order_item_id AND m.meta_key = '_product_id'
				WHERE {$type} = 'shop_order' AND {$status} IN ( {$status_marks} ) AND m.meta_value IN ( {$id_marks} )
				GROUP BY m.meta_value",
				array_merge( $statuses, $ids )
			)
		);
		// phpcs:enable

		return wp_list_pluck( (array) $rows, 'last_sold', 'product_id' );
	}
}
