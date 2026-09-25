<?php
/**
 * BOGO application logic in cart
 *
 * @package PromoBOGO
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PromoBOGO_Cart {

    public function __construct() {
        // Add free product to cart when conditions are met
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_bogo' ), 99 );

        // Set price to 0 for gift products
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'set_gift_price' ), 100 );

        // Mark gift product in cart
        add_filter( 'woocommerce_get_item_data', array( $this, 'display_gift_label' ), 10, 2 );

        // Gift product name - add FREE badge
        add_filter( 'woocommerce_cart_item_name', array( $this, 'add_gift_badge_to_name' ), 10, 3 );

        // Gift product price - show strikethrough + FREE
        add_filter( 'woocommerce_cart_item_price', array( $this, 'display_gift_price' ), 10, 3 );
        add_filter( 'woocommerce_cart_item_subtotal', array( $this, 'display_gift_subtotal' ), 10, 3 );

        // Prevent quantity change on gift product
        add_filter( 'woocommerce_cart_item_quantity', array( $this, 'lock_gift_quantity' ), 10, 3 );

        // Prevent manual gift removal
        add_filter( 'woocommerce_cart_item_remove_link', array( $this, 'gift_remove_link' ), 10, 2 );

        // Clean up gifts when cart is emptied
        add_action( 'woocommerce_cart_emptied', array( $this, 'clear_gifts' ) );

        // Display total savings on checkout (under Total)
        add_action( 'woocommerce_review_order_after_order_total', array( $this, 'show_savings_on_checkout' ) );
        add_action( 'woocommerce_cart_totals_after_order_total', array( $this, 'show_savings_on_cart' ) );

        // Save BOGO info to final order (line item meta)
        add_action( 'woocommerce_checkout_create_order_line_item', array( $this, 'save_gift_meta_to_order' ), 10, 4 );

        // Display "🎁 GIFT" in order details (admin + email)
        add_filter( 'woocommerce_order_item_get_formatted_meta_data', array( $this, 'format_order_item_meta' ), 10, 2 );
    }

    /**
     * Apply BOGO logic in cart
     *
     * @param WC_Cart $cart
     */
    public function apply_bogo( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
            return;
        }

        if ( did_action( 'woocommerce_before_calculate_totals' ) >= 2 ) {
            return;
        }

        // Check if plugin is active
        $settings = get_option( 'promobogo_settings', array() );
        if ( ( $settings['enable_plugin'] ?? 'yes' ) !== 'yes' ) {
            return;
        }

        // Get active rules
        $active_rules = PromoBOGO_Rules::get_active_rules();
        if ( empty( $active_rules ) ) {
            // Clean up any remaining gifts
            $this->remove_all_gifts( $cart );
            return;
        }

        // FREE: only apply the first active rule
        $rule = $active_rules[0];
        $rule_data = PromoBOGO_Rules::get_rule_data( $rule->ID );

        if ( ! $rule_data ) {
            return;
        }

        // Apply the rule
        $this->apply_rule( $cart, $rule_data );
    }

    /**
     * Apply a specific rule
     *
     * @param WC_Cart $cart
     * @param array $rule_data
     */
    protected function apply_rule( $cart, $rule_data ) {
        $buy_product_id = $rule_data['buy_product'];
        $buy_qty_needed = $rule_data['buy_qty'];
        $get_product_id = $rule_data['get_product'];
        $get_qty        = $rule_data['get_qty'];

        // Count "buy" products in cart (excluding gifts)
        $buy_count_in_cart = 0;
        foreach ( $cart->get_cart() as $cart_item ) {
            if ( ! empty( $cart_item['promobogo_gift'] ) ) {
                continue; // Ignore gifts
            }
            if ( (int) $cart_item['product_id'] === $buy_product_id ) {
                $buy_count_in_cart += $cart_item['quantity'];
            }
        }

        // Calculate how many gifts should be granted
        $eligible_gifts = 0;
        if ( $buy_count_in_cart >= $buy_qty_needed ) {
            $eligible_gifts = floor( $buy_count_in_cart / $buy_qty_needed ) * $get_qty;
        }

        // Count gifts already in cart for this product
        $current_gifts = 0;
        $gift_cart_key = null;
        foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
            if ( ! empty( $cart_item['promobogo_gift'] ) && (int) $cart_item['product_id'] === $get_product_id ) {
                $current_gifts += $cart_item['quantity'];
                $gift_cart_key = $cart_item_key;
            }
        }

        // If no gifts should be given, remove existing
        if ( $eligible_gifts <= 0 ) {
            $this->remove_all_gifts( $cart );
            return;
        }

        // If gift count needs adjustment
        if ( $current_gifts !== $eligible_gifts ) {
            // Remove existing gifts
            $this->remove_all_gifts( $cart );

            // Add new gifts
            $product = wc_get_product( $get_product_id );
            if ( $product && $product->is_in_stock() ) {
                $cart->add_to_cart(
                    $get_product_id,
                    $eligible_gifts,
                    0, // variation_id
                    array(), // variation
                    array( 'promobogo_gift' => true, 'promobogo_rule_id' => $rule_data['id'] )
                );
            }
        }
    }

    /**
     * Set price to 0 for gift products
     *
     * @param WC_Cart $cart
     */
    public function set_gift_price( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) {
            return;
        }

        foreach ( $cart->get_cart() as $cart_item ) {
            if ( ! empty( $cart_item['promobogo_gift'] ) ) {
                $cart_item['data']->set_price( 0 );
            }
        }
    }

    /**
     * Display "GIFT" label for BOGO products
     *
     * @param array $item_data
     * @param array $cart_item
     * @return array
     */
    public function display_gift_label( $item_data, $cart_item ) {
        if ( empty( $cart_item['promobogo_gift'] ) ) {
            return $item_data;
        }

        $settings = get_option( 'promobogo_settings', array() );
        $gift_label = promobogo_get_text( 'gift_label' );

        $item_data[] = array(
            'key'     => promobogo_get_text( 'status_label' ),
            'value'   => esc_html( $gift_label ),
            'display' => '<strong style="color: ' . esc_attr( $settings['message_color'] ?? '#10b981' ) . ';">' . esc_html( $gift_label ) . '</strong>',
        );

        return $item_data;
    }

    /**
     * Block quantity changes for gift products
     *
     * @param string $product_quantity
     * @param string $cart_item_key
     * @param array $cart_item
     * @return string
     */
    public function lock_gift_quantity( $product_quantity, $cart_item_key, $cart_item ) {
        if ( empty( $cart_item['promobogo_gift'] ) ) {
            return $product_quantity;
        }

        return '<span class="promobogo-locked-qty">' . esc_html( $cart_item['quantity'] ) . '</span>';
    }

    /**
     * Customize remove link for gifts
     *
     * @param string $link
     * @param string $cart_item_key
     * @return string
     */
    public function gift_remove_link( $link, $cart_item_key ) {
        $cart = WC()->cart;
        if ( ! $cart ) {
            return $link;
        }

        $cart_items = $cart->get_cart();
        if ( ! isset( $cart_items[ $cart_item_key ] ) ) {
            return $link;
        }

        if ( ! empty( $cart_items[ $cart_item_key ]['promobogo_gift'] ) ) {
            return ''; // Manual removal not allowed
        }

        return $link;
    }

    /**
     * Add "🎁 FREE" badge to product name in cart
     *
     * @param string $product_name
     * @param array $cart_item
     * @param string $cart_item_key
     * @return string
     */
    public function add_gift_badge_to_name( $product_name, $cart_item, $cart_item_key ) {
        if ( empty( $cart_item['promobogo_gift'] ) ) {
            return $product_name;
        }

        $settings = get_option( 'promobogo_settings', array() );
        $color = $settings['message_color'] ?? '#10b981';

        $badge = '<span class="promobogo-gift-badge" style="display:inline-block;margin-left:8px;padding:3px 10px;background:' . esc_attr( $color ) . ';color:white;border-radius:12px;font-size:11px;font-weight:700;letter-spacing:0.5px;vertical-align:middle;">' . esc_html( promobogo_get_text( 'gift_label' ) ) . '</span>';

        return $product_name . $badge;
    }

    /**
     * Display gift product price - strikethrough + FREE
     *
     * @param string $price_html
     * @param array $cart_item
     * @param string $cart_item_key
     * @return string
     */
    public function display_gift_price( $price_html, $cart_item, $cart_item_key ) {
        if ( empty( $cart_item['promobogo_gift'] ) ) {
            return $price_html;
        }

        // Get original product price
        $product = wc_get_product( $cart_item['product_id'] );
        if ( ! $product ) {
            return $price_html;
        }

        $original_price = $product->get_regular_price();
        if ( ! $original_price ) {
            return '<strong style="color:#10b981;">' . esc_html( promobogo_get_text( 'free_text' ) ) . '</strong>';
        }

        $settings = get_option( 'promobogo_settings', array() );
        $color = $settings['message_color'] ?? '#10b981';

        return '<del style="opacity:0.6;">' . wc_price( $original_price ) . '</del> '
             . '<strong style="color:' . esc_attr( $color ) . ';">' . esc_html( promobogo_get_text( 'free_text' ) ) . '</strong>';
    }

    /**
     * Display gift product subtotal - strikethrough + FREE
     *
     * @param string $subtotal_html
     * @param array $cart_item
     * @param string $cart_item_key
     * @return string
     */
    public function display_gift_subtotal( $subtotal_html, $cart_item, $cart_item_key ) {
        if ( empty( $cart_item['promobogo_gift'] ) ) {
            return $subtotal_html;
        }

        $product = wc_get_product( $cart_item['product_id'] );
        if ( ! $product ) {
            return $subtotal_html;
        }

        $original_price = (float) $product->get_regular_price();
        $quantity = (int) $cart_item['quantity'];
        $original_subtotal = $original_price * $quantity;

        $settings = get_option( 'promobogo_settings', array() );
        $color = $settings['message_color'] ?? '#10b981';

        if ( $original_subtotal <= 0 ) {
            return '<strong style="color:' . esc_attr( $color ) . ';">' . esc_html( promobogo_get_text( 'free_text' ) ) . '</strong>';
        }

        return '<del style="opacity:0.6;">' . wc_price( $original_subtotal ) . '</del><br>'
             . '<strong style="color:' . esc_attr( $color ) . ';">' . esc_html( promobogo_get_text( 'free_text' ) ) . '</strong>';
    }

    /**
     * Calculate total savings from BOGO
     *
     * @return float
     */
    public static function get_total_savings() {
        if ( ! WC()->cart ) {
            return 0;
        }

        $savings = 0;
        foreach ( WC()->cart->get_cart() as $cart_item ) {
            if ( empty( $cart_item['promobogo_gift'] ) ) {
                continue;
            }

            $product = wc_get_product( $cart_item['product_id'] );
            if ( ! $product ) {
                continue;
            }

            $original_price = (float) $product->get_regular_price();
            $savings += $original_price * (int) $cart_item['quantity'];
        }

        return $savings;
    }

    /**
     * Display savings on cart page (under Total)
     */
    public function show_savings_on_cart() {
        $savings = self::get_total_savings();
        if ( $savings <= 0 ) {
            return;
        }

        $settings = get_option( 'promobogo_settings', array() );
        $color = $settings['message_color'] ?? '#10b981';
        ?>
        <tr class="promobogo-savings-row">
            <th><?php echo esc_html( promobogo_get_text( 'savings_label' ) ); ?></th>
            <td data-title="<?php echo esc_attr( promobogo_get_text( 'savings_label' ) ); ?>">
                <strong style="color: <?php echo esc_attr( $color ); ?>; font-size: 16px;">
                    <?php echo wp_kses_post( wc_price( $savings ) ); ?>
                </strong>
            </td>
        </tr>
        <?php
    }

    /**
     * Display savings on checkout (under Total)
     */
    public function show_savings_on_checkout() {
        $savings = self::get_total_savings();
        if ( $savings <= 0 ) {
            return;
        }

        $settings = get_option( 'promobogo_settings', array() );
        $color = $settings['message_color'] ?? '#10b981';
        ?>
        <tr class="promobogo-savings-row">
            <th><?php echo esc_html( promobogo_get_text( 'savings_label' ) ); ?></th>
            <td>
                <strong style="color: <?php echo esc_attr( $color ); ?>; font-size: 16px;">
                    <?php echo wp_kses_post( wc_price( $savings ) ); ?>
                </strong>
            </td>
        </tr>
        <?php
    }

    /**
     * Save gift meta to order line item (for emails and admin)
     *
     * @param WC_Order_Item_Product $item
     * @param string $cart_item_key
     * @param array $values
     * @param WC_Order $order
     */
    public function save_gift_meta_to_order( $item, $cart_item_key, $values, $order ) {
        if ( ! empty( $values['promobogo_gift'] ) ) {
            $item->add_meta_data( '_promobogo_gift', 'yes', true );
            $item->add_meta_data( wp_encode_emoji( __( '🎁 Type', 'kombat-bogo' ) ), wp_encode_emoji( promobogo_get_text( 'gift_label' ) ), true );
        }
    }

    /**
     * Format metadata for display in order (admin + email)
     *
     * @param array $formatted_meta
     * @param WC_Order_Item $item
     * @return array
     */
    public function format_order_item_meta( $formatted_meta, $item ) {
        // Hide internal underscore meta, keep only user-friendly
        foreach ( $formatted_meta as $key => $meta ) {
            if ( isset( $meta->key ) && strpos( $meta->key, '_promobogo' ) === 0 ) {
                unset( $formatted_meta[ $key ] );
            }
        }
        return $formatted_meta;
    }

    /**
     * Clean all gifts from cart
     *
     * @param WC_Cart $cart
     */
    protected function remove_all_gifts( $cart ) {
        if ( ! $cart ) {
            return;
        }

        foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
            if ( ! empty( $cart_item['promobogo_gift'] ) ) {
                $cart->remove_cart_item( $cart_item_key );
            }
        }
    }

    /**
     * Remove all gifts when cart is emptied
     */
    public function clear_gifts() {
        // Cart already emptied, nothing more to do
        // hook kept here for future extensibility
    }

    /**
     * Check how many "buy" products are still needed for gift
     *
     * @return array|null Returns ['needed' => X, 'rule' => $rule_data] or null
     */
    public static function get_progress_status() {
        if ( ! WC()->cart ) {
            return null;
        }

        $active_rules = PromoBOGO_Rules::get_active_rules();
        if ( empty( $active_rules ) ) {
            return null;
        }

        $rule_data = PromoBOGO_Rules::get_rule_data( $active_rules[0]->ID );
        if ( ! $rule_data ) {
            return null;
        }

        $buy_count = 0;
        foreach ( WC()->cart->get_cart() as $cart_item ) {
            if ( ! empty( $cart_item['promobogo_gift'] ) ) {
                continue;
            }
            if ( (int) $cart_item['product_id'] === $rule_data['buy_product'] ) {
                $buy_count += $cart_item['quantity'];
            }
        }

        $remaining = $rule_data['buy_qty'] - ( $buy_count % $rule_data['buy_qty'] );

        return array(
            'rule'      => $rule_data,
            'in_cart'   => $buy_count,
            'needed'    => $rule_data['buy_qty'],
            'remaining' => ( $buy_count >= $rule_data['buy_qty'] && $remaining === $rule_data['buy_qty'] ) ? 0 : $remaining,
            'achieved'  => ( $buy_count >= $rule_data['buy_qty'] ),
        );
    }
}
