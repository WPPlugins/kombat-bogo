<?php
/**
 * View - PromoBOGO Settings
 *
 * @package PromoBOGO
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$promobogo_settings = get_option( 'promobogo_settings', array() );
$promobogo_defaults = array(
    'enable_plugin'         => 'yes',
    'product_message'       => __( '🎁 Buy {buy_qty} and get {get_qty} FREE!', 'kombat-bogo' ),
    'cart_message_progress' => __( '🎁 Add {remaining} more to get your free gift!', 'kombat-bogo' ),
    'cart_message_success'  => __( '🎉 Congratulations! You\'ve unlocked your free gift!', 'kombat-bogo' ),
    'gift_label'            => __( '🎁 FREE GIFT', 'kombat-bogo' ),
    'message_color'         => '#10b981',
);
$promobogo_settings = wp_parse_args( $promobogo_settings, $promobogo_defaults );
?>

<div class="wrap promobogo-wrap">

    <div class="promobogo-header">
        <h1>⚙️ <?php esc_html_e( 'Kombat BOGO - Settings', 'kombat-bogo' ); ?></h1>
    </div>

    <?php if ( isset( $_GET['message'] ) && sanitize_key( wp_unslash( $_GET['message'] ) ) === 'saved' ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
        <div class="notice notice-success is-dismissible">
            <p><?php esc_html_e( 'Settings saved successfully!', 'kombat-bogo' ); ?></p>
        </div>
    <?php endif; ?>

    <form method="post" action="">
        <?php wp_nonce_field( 'promobogo_save_settings', 'promobogo_nonce' ); ?>

        <div class="promobogo-card">
            <h2>🔌 <?php esc_html_e( 'General settings', 'kombat-bogo' ); ?></h2>

            <table class="form-table">
                <tr>
                    <th scope="row"><label><?php esc_html_e( 'Enable plugin', 'kombat-bogo' ); ?></label></th>
                    <td>
                        <label class="promobogo-switch">
                            <input type="checkbox" name="enable_plugin" value="yes" <?php checked( $promobogo_settings['enable_plugin'], 'yes' ); ?>>
                            <span class="promobogo-slider"></span>
                        </label>
                        <p class="description"><?php esc_html_e( 'Temporarily disable the plugin without losing your configured rules.', 'kombat-bogo' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="message_color"><?php esc_html_e( 'Messages color', 'kombat-bogo' ); ?></label></th>
                    <td>
                        <input type="color" name="message_color" id="message_color" value="<?php echo esc_attr( $promobogo_settings['message_color'] ); ?>">
                        <p class="description"><?php esc_html_e( 'Color used to highlight BOGO messages.', 'kombat-bogo' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <div class="promobogo-card">
            <h2>💬 <?php esc_html_e( 'Customer-facing messages', 'kombat-bogo' ); ?></h2>

            <p class="description" style="margin-bottom: 20px;">
                <?php esc_html_e( 'Customize the displayed text. You can use the following placeholders:', 'kombat-bogo' ); ?>
                <code>{buy_qty}</code> - <?php esc_html_e( 'quantity to buy', 'kombat-bogo' ); ?>,
                <code>{get_qty}</code> - <?php esc_html_e( 'gift quantity', 'kombat-bogo' ); ?>,
                <code>{remaining}</code> - <?php esc_html_e( 'how many more are needed', 'kombat-bogo' ); ?>
            </p>

            <table class="form-table">
                <tr>
                    <th scope="row"><label for="product_message"><?php esc_html_e( 'Product page message', 'kombat-bogo' ); ?></label></th>
                    <td>
                        <input type="text" name="product_message" id="product_message" class="large-text"
                               value="<?php echo esc_attr( $promobogo_settings['product_message'] ); ?>">
                        <p class="description"><?php esc_html_e( 'Appears under the Add to Cart button on the product page.', 'kombat-bogo' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cart_message_progress"><?php esc_html_e( 'Cart progress message', 'kombat-bogo' ); ?></label></th>
                    <td>
                        <input type="text" name="cart_message_progress" id="cart_message_progress" class="large-text"
                               value="<?php echo esc_attr( $promobogo_settings['cart_message_progress'] ); ?>">
                        <p class="description"><?php esc_html_e( 'Shows in the cart when the customer hasn\'t met the conditions yet.', 'kombat-bogo' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cart_message_success"><?php esc_html_e( 'Cart success message', 'kombat-bogo' ); ?></label></th>
                    <td>
                        <input type="text" name="cart_message_success" id="cart_message_success" class="large-text"
                               value="<?php echo esc_attr( $promobogo_settings['cart_message_success'] ); ?>">
                        <p class="description"><?php esc_html_e( 'Shows when the customer has unlocked the gift.', 'kombat-bogo' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="gift_label"><?php esc_html_e( 'Gift label', 'kombat-bogo' ); ?></label></th>
                    <td>
                        <input type="text" name="gift_label" id="gift_label" class="regular-text"
                               value="<?php echo esc_attr( $promobogo_settings['gift_label'] ); ?>">
                        <p class="description"><?php esc_html_e( 'Label displayed next to the gift product in the cart.', 'kombat-bogo' ); ?></p>
                    </td>
                </tr>
            </table>
        </div>

        <p class="submit">
            <button type="submit" name="promobogo_save_settings" class="button button-primary button-hero">
                💾 <?php esc_html_e( 'Save settings', 'kombat-bogo' ); ?>
            </button>
        </p>

    </form>

    <?php promobogo_render_pro_box(); ?>
</div>
