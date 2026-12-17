<?php
/**
 * Admin: per-product override and order "Message on WhatsApp" box.
 *
 * @package Cartok
 */

defined( 'ABSPATH' ) || exit;

class Cartok_Admin {

	/** @var Cartok_Admin|null */
	private static $instance = null;

	/**
	 * @return Cartok_Admin
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'woocommerce_product_options_general_product_data', array( $this, 'product_field' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_product' ) );
		add_action( 'add_meta_boxes', array( $this, 'order_box' ) );
	}

	/**
	 * "WhatsApp button" select on the product General tab.
	 */
	public function product_field() {
		wp_nonce_field( 'cartok_product', 'cartok_product_nonce' );
		woocommerce_wp_select(
			array(
				'id'          => '_cartok_override',
				'label'       => __( 'WhatsApp order button', 'cartok' ),
				'description' => __( 'Override the global rules for this product.', 'cartok' ),
				'desc_tip'    => true,
				'options'     => array(
					''        => __( 'Use global settings', 'cartok' ),
					'enable'  => __( 'Always show', 'cartok' ),
					'disable' => __( 'Never show', 'cartok' ),
				),
			)
		);
	}

	/**
	 * Save the product override.
	 *
	 * @param int $post_id Product ID.
	 */
	public function save_product( $post_id ) {
		if ( ! isset( $_POST['cartok_product_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['cartok_product_nonce'] ) ), 'cartok_product' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$val = isset( $_POST['_cartok_override'] ) ? sanitize_key( wp_unslash( $_POST['_cartok_override'] ) ) : '';
		if ( ! in_array( $val, array( '', 'enable', 'disable' ), true ) ) {
			$val = '';
		}
		$product = wc_get_product( $post_id );
		if ( $product ) {
			$product->update_meta_data( '_cartok_override', $val );
			$product->save_meta_data();
		}
	}

	/**
	 * Register the order meta box (HPOS and legacy screens).
	 */
	public function order_box() {
		$screen = function_exists( 'wc_get_page_screen_id' ) ? wc_get_page_screen_id( 'shop-order' ) : 'shop_order';
		add_meta_box( 'cartok-order-box', __( 'WhatsApp', 'cartok' ), array( $this, 'render_order_box' ), $screen, 'side', 'default' );
	}

	/**
	 * @param WP_Post|WC_Order $post_or_order Post or order object.
	 */
	public function render_order_box( $post_or_order ) {
		$order = ( $post_or_order instanceof WP_Post ) ? wc_get_order( $post_or_order->ID ) : $post_or_order;
		if ( ! $order instanceof WC_Order || ! current_user_can( 'edit_shop_orders' ) ) {
			return;
		}
		$phone = Cartok_Helpers::normalize_phone( $order->get_billing_phone() );
		if ( strlen( $phone ) < 8 ) {
			echo '<p>' . esc_html__( 'This order has no usable phone number.', 'cartok' ) . '</p>';
			return;
		}
		$text = Cartok_Order::status_message( $order );
		$url  = Cartok_Helpers::wa_url( $phone, $text );

		echo '<p>' . esc_html__( 'Send the customer an update on WhatsApp using your “Order status message” template:', 'cartok' ) . '</p>';
		echo '<p><a class="button button-primary" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Message customer on WhatsApp', 'cartok' ) . '</a></p>';
		echo '<p><a class="button" href="' . esc_url( Cartok_Helpers::wa_url( $phone, '' ) ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Open blank chat', 'cartok' ) . '</a></p>';
		echo '<p class="description">' . esc_html__( 'Opens WhatsApp with the message ready. You press Send.', 'cartok' ) . '</p>';
	}
}
