<?php
/**
 * Front-end (WooCommerce): order buttons and the order / cart popup.
 *
 * @package Cartok
 */

defined( 'ABSPATH' ) || exit;

class Cartok_Frontend {

	/** @var Cartok_Frontend|null */
	private static $instance = null;

	/** @var bool Print the popup in the footer. */
	private $needs_modal = false;

	/**
	 * @return Cartok_Frontend
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_enqueue_scripts', array( $this, 'assets' ) );
		add_action( 'wp_footer', array( $this, 'modal' ), 20 );
		add_filter( 'post_class', array( $this, 'post_class' ), 20, 3 );

		add_action( 'woocommerce_after_shop_loop_item', array( $this, 'loop_button' ), 15 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'single_button' ), 35 );
		add_action( 'woocommerce_proceed_to_checkout', array( $this, 'cart_button' ), 25 );
		add_action( 'woocommerce_after_checkout_form', array( $this, 'checkout_button' ), 20 );

		add_filter( 'render_block_woocommerce/product-button', array( $this, 'block_product_button' ), 10, 3 );
		add_filter( 'render_block_woocommerce/cart', array( $this, 'block_cart' ), 10, 1 );
		add_filter( 'render_block_woocommerce/checkout', array( $this, 'block_checkout' ), 10, 1 );
		add_shortcode( 'cartok_button', array( $this, 'shortcode' ) );

		add_filter( 'woocommerce_product_single_add_to_cart_text', array( $this, 'atc_single' ), 20, 2 );
		add_filter( 'woocommerce_product_add_to_cart_text', array( $this, 'atc_loop' ), 20, 2 );

	}

	/* ---------------------------------------------------------------- Add to cart text */

	public function atc_single( $text, $product ) {
		$custom = (string) Cartok_Settings::get( 'atc_text' );
		return ( '' !== $custom && $product instanceof WC_Product && $product->is_type( array( 'simple', 'variable' ) ) ) ? $custom : $text;
	}

	public function atc_loop( $text, $product ) {
		$custom = (string) Cartok_Settings::get( 'atc_text' );
		return ( '' !== $custom && $product instanceof WC_Product && $product->is_type( 'simple' ) && $product->is_purchasable() && $product->is_in_stock() ) ? $custom : $text;
	}

	/* ---------------------------------------------------------------- assets */

	public function assets() {
		if ( ! Cartok_Settings::is( 'enabled' ) ) {
			return;
		}
		wp_enqueue_style( 'cartok-frontend', CARTOK_URL . 'assets/css/frontend.css', array(), CARTOK_VERSION );

		$radius = array( 'square' => '0', 'rounded' => '8px', 'pill' => '999px' );
		$hex    = static function ( $key, $fallback ) {
			$c = sanitize_hex_color( Cartok_Settings::get( $key ) );
			return $c ? $c : $fallback;
		};
		$bshape = Cartok_Settings::get( 'btn_shape' );
		$sshape = Cartok_Settings::get( 'share_shape' );
		$css    = sprintf(
			':root{--cartok-bg:%1$s;--cartok-color:%2$s;--cartok-radius:%3$s;--cartok-sbg:%4$s;--cartok-scolor:%5$s;--cartok-sradius:%6$s}',
			$hex( 'btn_bg', '#25D366' ),
			$hex( 'btn_color', '#ffffff' ),
			isset( $radius[ $bshape ] ) ? $radius[ $bshape ] : '8px',
			$hex( 'share_bg', '#128C7E' ),
			$hex( 'share_color', '#ffffff' ),
			isset( $radius[ $sshape ] ) ? $radius[ $sshape ] : '8px'
		);
		wp_add_inline_style( 'cartok-frontend', $css );

		wp_enqueue_script( 'cartok-frontend', CARTOK_URL . 'assets/js/frontend.js', wp_script_is( 'cartok-widget', 'registered' ) ? array( 'cartok-widget' ) : array(), CARTOK_VERSION, true );
		wp_localize_script(
			'cartok-frontend',
			'cartokData',
			array(
				'ajax'    => admin_url( 'admin-ajax.php' ),
				'useForm' => Cartok_Settings::get( 'use_form' ),
				'i18n'    => array(
					'chooseOptions' => __( 'Please choose the product options first.', 'cartok' ),
					'sending'       => __( 'Please wait…', 'cartok' ),
					'error'         => __( 'Something went wrong. Please try again.', 'cartok' ),
					'empty'         => __( 'Your cart is empty.', 'cartok' ),
					'remove'        => __( 'Remove', 'cartok' ),
					'more'          => __( 'Increase quantity', 'cartok' ),
					'less'          => __( 'Decrease quantity', 'cartok' ),
					'total'         => __( 'Total', 'cartok' ),
					'items'         => __( 'items', 'cartok' ),
				),
			)
		);
	}

	/* ---------------------------------------------------------------- classes */

	public function post_class( $classes, $class, $post_id ) {
		if ( ! Cartok_Settings::is( 'enabled' ) || 'product' !== get_post_type( $post_id ) ) {
			return $classes;
		}
		$product = wc_get_product( $post_id );
		if ( ! Cartok_Helpers::product_allowed( $product ) ) {
			return $classes;
		}
		$single = function_exists( 'is_product' ) && is_product() && (int) get_queried_object_id() === (int) $post_id;

		if ( $single && Cartok_Settings::is( 'show_product' ) && 'whatsapp' === Cartok_Settings::get( 'atc_product' ) ) {
			$classes[] = 'cartok-hide-atc';
		} elseif ( ! $single && Cartok_Settings::is( 'show_shop' ) && 'whatsapp' === Cartok_Settings::get( 'atc_shop' ) ) {
			$classes[] = 'cartok-hide-atc';
		}
		return $classes;
	}

	/* ---------------------------------------------------------------- buttons */

	public function loop_button() {
		if ( Cartok_Settings::is( 'show_shop' ) ) {
			global $product;
			echo $this->button_html( $product, 'shop' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped inside.
		}
	}

	public function single_button() {
		if ( Cartok_Settings::is( 'show_product' ) ) {
			global $product;
			echo $this->button_html( $product, 'product' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	/**
	 * The cart always gets the WhatsApp button when checkout is disabled.
	 */
	private function show_on_cart() {
		return Cartok_Settings::is( 'show_cart' );
	}

	public function cart_button() {
		if ( $this->show_on_cart() ) {
			echo $this->cart_html( 'cart' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	public function checkout_button() {
		if ( Cartok_Settings::is( 'show_checkout' ) ) {
			echo $this->cart_html( 'checkout' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		}
	}

	public function block_product_button( $content, $block = array(), $instance = null ) {
		if ( ! Cartok_Settings::is( 'show_shop' ) || ! $instance instanceof WP_Block ) {
			return $content;
		}
		$pid     = isset( $instance->context['postId'] ) ? absint( $instance->context['postId'] ) : 0;
		$product = $pid ? wc_get_product( $pid ) : false;
		if ( ! Cartok_Helpers::product_allowed( $product ) ) {
			return $content;
		}
		if ( 'whatsapp' === Cartok_Settings::get( 'atc_shop' ) ) {
			$content = '';
		}
		return $content . $this->button_html( $product, 'shop' );
	}

	public function block_cart( $content ) {
		return $this->show_on_cart() ? $content . $this->cart_html( 'cart' ) : $content;
	}

	public function block_checkout( $content ) {
		return Cartok_Settings::is( 'show_checkout' ) ? $content . $this->cart_html( 'checkout' ) : $content;
	}

	public function shortcode( $atts ) {
		$atts    = shortcode_atts( array( 'id' => 0 ), $atts, 'cartok_button' );
		$id      = absint( $atts['id'] ) ? absint( $atts['id'] ) : get_the_ID();
		$product = $id ? wc_get_product( $id ) : false;
		return $this->button_html( $product, 'product' );
	}

	private function wrap_classes( $context ) {
		$c = 'cartok-wrap cartok-ctx-' . sanitize_html_class( $context );
		if ( Cartok_Settings::is( 'hide_desktop' ) ) {
			$c .= ' cartok-hide-desktop';
		}
		return $c;
	}

	private function label() {
		$icon = Cartok_Settings::is( 'btn_icon' ) ? Cartok_Helpers::icon() : '';
		return $icon . '<span>' . esc_html( Cartok_Settings::get( 'btn_text' ) ) . '</span>';
	}

	/**
	 * Product button (order + share).
	 *
	 * @param WC_Product|false|null $product Product.
	 * @param string                $context shop|product.
	 * @return string
	 */
	public function button_html( $product, $context ) {
		if ( ! Cartok_Helpers::product_allowed( $product ) ) {
			return '';
		}
		$this->needs_modal = true;

		$redirect = ( 'shop' === $context && $product->is_type( 'variable' ) ) ? get_permalink( $product->get_id() ) : '';

		$html  = '<div class="' . esc_attr( $this->wrap_classes( $context ) ) . '">';
		$html .= '<button type="button" class="cartok-btn cartok-order-btn" data-cartok-open="product"'
			. ' data-product-id="' . esc_attr( $product->get_id() ) . '"'
			. ' data-product-type="' . esc_attr( $product->get_type() ) . '"'
			. ' data-product-name="' . esc_attr( $product->get_name() ) . '"'
			. ( $redirect ? ' data-redirect="' . esc_url( $redirect ) . '"' : '' )
			. '>' . $this->label() . '</button>';

		if ( Cartok_Settings::is( 'share_on' ) ) {
			$share = Cartok_Helpers::render(
				Cartok_Settings::get( 'msg_share' ),
				array(
					'site_name'     => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
					'product_name'  => $product->get_name(),
					'product_url'   => get_permalink( $product->get_id() ),
					'product_price' => Cartok_Helpers::price( wc_get_price_to_display( $product ) ),
				)
			);
			$html .= '<a class="cartok-btn cartok-share-btn" href="' . esc_url( Cartok_Helpers::wa_url( '', $share ) ) . '" target="_blank" rel="noopener noreferrer">'
				. ( Cartok_Settings::is( 'btn_icon' ) ? Cartok_Helpers::icon() : '' )
				. '<span>' . esc_html( Cartok_Settings::get( 'share_text' ) ) . '</span></a>';
		}

		return $html . '<span class="cartok-notice" role="alert" aria-live="polite"></span></div>';
	}

	private function cart_html( $context ) {
		if ( ! Cartok_Settings::is( 'enabled' ) || ( Cartok_Settings::is( 'logged_in_only' ) && ! is_user_logged_in() ) ) {
			return '';
		}
		if ( ! function_exists( 'WC' ) || ! WC()->cart || WC()->cart->is_empty() ) {
			return '';
		}
		$this->needs_modal = true;
		return '<div class="' . esc_attr( $this->wrap_classes( $context ) ) . '"><button type="button" class="cartok-btn cartok-order-btn" data-cartok-open="cart">' . $this->label() . '</button><span class="cartok-notice" role="alert" aria-live="polite"></span></div>';
	}

	/* ---------------------------------------------------------------- popup */

	/**
	 * HTML pieces of the popup, keyed by token.
	 *
	 * @return array
	 */
	private function modal_parts() {
		$email   = Cartok_Settings::get( 'field_email' );
		$address = Cartok_Settings::get( 'field_address' );
		$note    = Cartok_Settings::get( 'field_note' );

		$form  = '<form class="cartok-form" novalidate>';
		$form .= '<label for="cartok-name">' . esc_html__( 'Your name', 'cartok' ) . ' *</label><input type="text" id="cartok-name" name="name" maxlength="100" autocomplete="name" required>';
		$form .= '<label for="cartok-phone">' . esc_html__( 'Phone / WhatsApp number', 'cartok' ) . ' *</label><input type="tel" id="cartok-phone" name="phone" maxlength="20" autocomplete="tel" required>';
		if ( 'hidden' !== $email ) {
			$form .= '<label for="cartok-email">' . esc_html__( 'Email', 'cartok' ) . ( 'required' === $email ? ' *' : '' ) . '</label><input type="email" id="cartok-email" name="email" maxlength="100" autocomplete="email"' . ( 'required' === $email ? ' required' : '' ) . '>';
		}
		if ( 'hidden' !== $address ) {
			$form .= '<label for="cartok-address">' . esc_html__( 'City / delivery address', 'cartok' ) . ( 'required' === $address ? ' *' : '' ) . '</label><input type="text" id="cartok-address" name="address" maxlength="250" autocomplete="street-address"' . ( 'required' === $address ? ' required' : '' ) . '>';
		}
		if ( 'hidden' !== $note ) {
			$form .= '<label for="cartok-note">' . esc_html__( 'Note (optional)', 'cartok' ) . '</label><textarea id="cartok-note" name="note" rows="2" maxlength="500"></textarea>';
		}
		$form .= '<div class="cartok-hp" aria-hidden="true"><label for="cartok-website">Website</label><input type="text" id="cartok-website" name="cartok_website" tabindex="-1" autocomplete="off"></div>';
		$form .= '<div class="cartok-error" role="alert"></div>';
		$form .= '<button type="submit" class="cartok-btn cartok-submit">' . esc_html( Cartok_Settings::get( 'btn_text' ) ) . '</button></form>';

		return array(
			'{cartok_close}'   => '<button type="button" class="cartok-x" data-cartok-close aria-label="' . esc_attr__( 'Close', 'cartok' ) . '">&times;</button>',
			'{cartok_title}'   => '<h3 id="cartok-title">' . esc_html( Cartok_Settings::get( 'btn_text' ) ) . '</h3>',
			'{cartok_summary}' => '<p class="cartok-summary"></p>',
			'{cartok_cart}'    => '<div class="cartok-cart" hidden><ul class="cartok-cart-list"></ul><div class="cartok-cart-total"></div></div>',
			'{cartok_form}'    => $form,
			'{cartok_done}'    => '<div class="cartok-done" hidden><p class="cartok-done-msg"></p><a class="cartok-btn cartok-open-wa" href="#" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Continue to WhatsApp', 'cartok' ) . '</a></div>',
		);
	}

	public function modal() {
		if ( ! $this->needs_modal || ! Cartok_Settings::is( 'enabled' ) ) {
			return;
		}
		$parts    = $this->modal_parts();
		$template = (string) Cartok_Settings::get( 'popup_template' );
		if ( ! isset( Cartok_Settings::templates()[ $template ] ) ) {
			$template = 'classic';
		}
		$inner = $parts['{cartok_close}'] . $parts['{cartok_title}'] . $parts['{cartok_summary}'] . $parts['{cartok_cart}'] . $parts['{cartok_form}'] . $parts['{cartok_done}'];

		echo '<div id="cartok-modal" class="cartok-modal cartok-tpl-' . esc_attr( $template ) . '" data-template="' . esc_attr( $template ) . '" hidden><div class="cartok-overlay" data-cartok-close></div><div class="cartok-dialog" role="dialog" aria-modal="true" aria-labelledby="cartok-title" tabindex="-1">' . $inner . '</div></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- every part is escaped when it is built.
	}
}
