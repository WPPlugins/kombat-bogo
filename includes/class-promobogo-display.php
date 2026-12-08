<?php
/**
 * Display BOGO messages in frontend
 *
 * @package PromoBOGO
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PromoBOGO_Display {

    public function __construct() {
        // Message pe pagina produs (sub butonul Add to Cart)
        add_action( 'woocommerce_single_product_summary', array( $this, 'display_product_message' ), 35 );

        // Message in cart (deasupra listei de produse)
        add_action( 'woocommerce_before_cart', array( $this, 'display_cart_message' ), 5 );

        // Message la mini-cart
        add_action( 'woocommerce_before_mini_cart', array( $this, 'display_cart_message' ), 5 );

        // Enqueue frontend CSS
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_styles' ) );
    }

    /**
     * Enqueue frontend CSS
     */
    public function enqueue_styles() {
        // Only enqueue if there are active rules
        $rules = PromoBOGO_Rules::get_active_rules();
        if ( empty( $rules ) ) {
            return;
        }

        wp_enqueue_style(
            'promobogo-frontend',
            PROMOBOGO_PLUGIN_URL . 'public/css/promobogo-frontend.css',
            array(),
            PROMOBOGO_VERSION
        );

        // Dynamic variables (color from settings). Escape late: re-validate the
        // stored value as a hex color before printing it into inline CSS, so an
        // unexpected option value can never break out of the CSS context.
        $settings = get_option( 'promobogo_settings', array() );
        $color    = isset( $settings['message_color'] ) ? (string) $settings['message_color'] : '';
        if ( ! preg_match( '/^#(?:[a-f0-9]{3}|[a-f0-9]{6})$/i', $color ) ) {
            $color = '#10b981';
        }

        $custom_css = sprintf( '.promobogo-message { --promobogo-color: %s; }', $color );
        wp_add_inline_style( 'promobogo-frontend', $custom_css );
    }

    /**
     * Message pe pagina produs
     */
    public function display_product_message() {
        global $product;

        if ( ! $product ) {
            return;
        }

        $product_id = $product->get_id();
        $active_rules = PromoBOGO_Rules::get_active_rules();

        if ( empty( $active_rules ) ) {
            return;
        }

        $rule_data = PromoBOGO_Rules::get_rule_data( $active_rules[0]->ID );
        if ( ! $rule_data ) {
            return;
        }

        // Only show if current product is in the rule (buy or get)
        if ( $rule_data['buy_product'] !== $product_id && $rule_data['get_product'] !== $product_id ) {
            return;
        }

        $settings = get_option( 'promobogo_settings', array() );
        $message_template = $settings['product_message'] ?? __( '🎁 Buy {buy_qty} and get {get_qty} FREE!', 'kombat-bogo' );

        // Replace placeholders
        $message = str_replace(
            array( '{buy_qty}', '{get_qty}' ),
            array( $rule_data['buy_qty'], $rule_data['get_qty'] ),
            $message_template
        );

        // For "different product", add gift product name
        if ( $rule_data['rule_type'] === 'different_product' ) {
            $get_product = wc_get_product( $rule_data['get_product'] );
            if ( $get_product ) {
                $message .= ' <strong>' . esc_html( $get_product->get_name() ) . '</strong>';
            }
        }

        ?>
        <div class="promobogo-message promobogo-product-message">
            <span class="promobogo-icon">🎁</span>
            <span class="promobogo-text"><?php echo wp_kses_post( $message ); ?></span>
        </div>
        <?php
    }

    /**
     * Message in cart (progress)
     */
    public function display_cart_message() {
        $progress = PromoBOGO_Cart::get_progress_status();

        if ( ! $progress ) {
            return;
        }

        $settings = get_option( 'promobogo_settings', array() );

        if ( $progress['achieved'] && $progress['remaining'] === 0 ) {
            // Gift activated
            $message = $settings['cart_message_success'] ?? __( '🎉 Congratulations! You\'ve unlocked your free gift!', 'kombat-bogo' );
            $class = 'promobogo-cart-success';
        } else {
            // Progress
            $message_template = $settings['cart_message_progress'] ?? __( '🎁 Add {remaining} more to get your free gift!', 'kombat-bogo' );
            $message = str_replace(
                array( '{remaining}', '{buy_qty}', '{get_qty}' ),
                array( $progress['remaining'], $progress['needed'], $progress['rule']['get_qty'] ),
                $message_template
            );
            $class = 'promobogo-cart-progress';
        }

        ?>
        <div class="promobogo-message promobogo-cart-message <?php echo esc_attr( $class ); ?>">
            <span class="promobogo-text"><?php echo wp_kses_post( $message ); ?></span>
        </div>
        <?php
    }
}
