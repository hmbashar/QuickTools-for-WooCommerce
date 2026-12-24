<?php
/**
 * Stock and sales CSV export.
 *
 * @package QuickToolsForWooCommerce
 * @since   2.4.0
 */

namespace QTFW\Includes\Admin\Classes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Downloads every product with its stock and units sold as a CSV file.
 */
class Csv_Export {

	/**
	 * admin-post action and nonce name.
	 *
	 * @var string
	 */
	const ACTION = 'qtfw_export_csv';

	/**
	 * Products loaded per batch.
	 *
	 * @var int
	 */
	const BATCH = 200;

	/**
	 * Register hooks.
	 */
	public function __construct() {
		add_action( 'manage_posts_extra_tablenav', array( $this, 'render_button' ) );
		add_action( 'admin_post_' . self::ACTION, array( $this, 'download' ) );
	}

	/**
	 * Print the export button above the products list.
	 *
	 * @param string $which top|bottom.
	 */
	public function render_button( $which ) {
		$screen = get_current_screen();

		if ( 'top' !== $which || ! $screen || 'edit-product' !== $screen->id || ! $this->can_export() ) {
			return;
		}

		printf(
			'<div class="alignleft actions"><a class="qtfw-export" href="%1$s"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3v12m0 0-5-5m5 5 5-5M4 21h16"/></svg>%2$s</a></div>',
			esc_url( wp_nonce_url( admin_url( 'admin-post.php?action=' . self::ACTION ), self::ACTION ) ),
			esc_html__( 'Export stock & sales', 'quicktools-for-woocommerce' )
		);
	}

	/**
	 * Stream the CSV file.
	 */
	public function download() {
		check_admin_referer( self::ACTION );

		if ( ! $this->can_export() ) {
			wp_die( esc_html__( 'You are not allowed to export this data.', 'quicktools-for-woocommerce' ), '', array( 'response' => 403 ) );
		}

		nocache_headers();
		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename="stock-sales-' . wp_date( 'Y-m-d' ) . '.csv"' );

		$out = fopen( 'php://output', 'w' ); // phpcs:ignore WordPress.WP.AlternativeFunctions -- streaming a download.
		$this->write( $out );
		fclose( $out ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		exit;
	}

	/**
	 * Write the header and one row per product and variation.
	 *
	 * @param resource $out Open stream.
	 */
	public function write( $out ) {
		fputcsv( $out, array( 'ID', 'SKU', 'Name', 'Stock quantity', 'Stock status', 'Units sold' ), ',', '"', '\\' );

		$page = 1;

		do {
			$products = wc_get_products(
				array(
					'type'    => array_merge( array_keys( wc_get_product_types() ), array( 'variation' ) ),
					'status'  => 'publish',
					'limit'   => self::BATCH,
					'page'    => $page++,
					'orderby' => 'ID',
					'order'   => 'ASC',
				)
			);

			foreach ( $products as $product ) {
				fputcsv(
					$out,
					array(
						$product->get_id(),
						$this->safe_cell( $product->get_sku() ),
						$this->safe_cell( $product->get_name() ),
						$product->managing_stock() ? $product->get_stock_quantity() : '',
						$product->get_stock_status(),
						(int) $product->get_total_sales(),
					),
					',',
					'"',
					'\\'
				);
			}
		} while ( count( $products ) === self::BATCH );
	}

	/**
	 * Stop spreadsheet apps from running text as a formula.
	 *
	 * @param string $value Cell text.
	 * @return string
	 */
	private function safe_cell( $value ) {
		$value = (string) $value;

		return preg_match( '/^[=+\-@\t\r]/', $value ) ? "'" . $value : $value;
	}

	/**
	 * Whether the current user may export.
	 *
	 * @return bool
	 */
	private function can_export() {
		return current_user_can( 'edit_products' ) && current_user_can( 'view_woocommerce_reports' );
	}
}
