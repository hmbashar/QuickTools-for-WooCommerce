<?php
/**
 * Order Notes column for the WooCommerce orders list.
 *
 * @package QuickToolsForWooCommerce
 * @since   2.3.0
 */

namespace QTFW\Includes\Admin\Classes;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shows how many notes people wrote on each order, with the latest one on hover.
 */
class Order_Notes {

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
				$new_columns['qtfw_order_notes'] = __( 'Notes', 'quicktools-for-woocommerce' );
			}

			$new_columns[ $key ] = $title;
		}

		return $new_columns;
	}

	/**
	 * Output the note count and latest note.
	 *
	 * @param string        $column      Column key.
	 * @param int|\WC_Order $order_or_id Order object (HPOS) or post ID (legacy).
	 */
	public function render_column( $column, $order_or_id ) {
		if ( 'qtfw_order_notes' !== $column || ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}

		$order = $order_or_id instanceof \WC_Order ? $order_or_id : wc_get_order( $order_or_id );

		if ( ! $order ) {
			return;
		}

		// Newest first; automatic status notes are skipped.
		$notes = array();

		foreach ( wc_get_order_notes( array( 'order_id' => $order->get_id() ) ) as $note ) {
			if ( 'system' !== $note->added_by ) {
				$notes[] = $note->content;
			}
		}

		$from_customer = (string) $order->get_customer_note();

		if ( '' !== $from_customer ) {
			$notes[] = $from_customer;
		}

		if ( ! $notes ) {
			echo '&mdash;';
			return;
		}

		printf(
			'<span class="qtfw-note%1$s" tabindex="0"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H8l-5 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>%2$s<span class="qtfw-note__tip" role="tooltip">%3$s</span></span>',
			'' !== $from_customer ? ' qtfw-note--customer' : '',
			esc_html( number_format_i18n( count( $notes ) ) ),
			esc_html( wp_trim_words( wp_strip_all_tags( $notes[0] ), 25 ) )
		);
	}
}
