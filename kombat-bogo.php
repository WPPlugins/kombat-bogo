<?php
/**
 * Plugin Name: Kombat BOGO - Buy One Get One for WooCommerce
 * Plugin URI: https://webdesign-profesional.com/plugins/Kombat-BOGO
 * Description: Create "Buy X Get Y Free" promotions in your WooCommerce store. Simple, visual, ready to use.
 * Version: 1.2.2
 * Author: ADAD Design
 * Author URI: https://webdesign-profesional.com
 * Text Domain: kombat-bogo
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 6.0
 * WC tested up to: 9.4
 * License: GPL v2 or later
 *
 * @package PromoBOGO
 */

// Security - block direct access
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// Constante plugin
define( 'PROMOBOGO_VERSION', '1.2.2' );
define( 'PROMOBOGO_PLUGIN_FILE', __FILE__ );
define( 'PROMOBOGO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PROMOBOGO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PROMOBOGO_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );
define( 'PROMOBOGO_PRO_URL', 'https://webdesign-profesional.com/product/kombat-bogo-pro/?utm_source=kombat-bogo-free&utm_medium=plugin&utm_campaign=upsell' );

/**
 * Check if WooCommerce is active
 */
function promobogo_check_woocommerce() {
    if ( ! class_exists( 'WooCommerce' ) ) {
        add_action( 'admin_notices', 'promobogo_woocommerce_missing_notice' );
        return false;
    }
    return true;
}

/**
 * Notice when WooCommerce is missing
 */
function promobogo_woocommerce_missing_notice() {
    ?>
    <div class="notice notice-error">
        <p>
            <strong>Kombat BOGO</strong> requires <strong>WooCommerce</strong> to be installed and active.
            <a href="<?php echo esc_url( admin_url( 'plugin-install.php?s=woocommerce&tab=search&type=term' ) ); ?>">Install WooCommerce</a>
        </p>
    </div>
    <?php
}

/**
 * Plugin initialization
 */
function promobogo_init() {
    // Check WooCommerce
    if ( ! promobogo_check_woocommerce() ) {
        return;
    }

    // Load translations
    // Note: load_plugin_textdomain() is no longer needed since WordPress 4.6
    // WordPress.org will automatically load translations from the /languages/ folder.

    // Load core files
    require_once PROMOBOGO_PLUGIN_DIR . 'includes/class-promobogo-rules.php';
    require_once PROMOBOGO_PLUGIN_DIR . 'includes/class-promobogo-cart.php';
    require_once PROMOBOGO_PLUGIN_DIR . 'includes/class-promobogo-display.php';

    // Initialize frontend classes
    new PromoBOGO_Rules();
    new PromoBOGO_Cart();
    new PromoBOGO_Display();

    // Load admin only in admin panel
    if ( is_admin() ) {
        require_once PROMOBOGO_PLUGIN_DIR . 'includes/class-promobogo-admin.php';
        new PromoBOGO_Admin();
    }
}
add_action( 'plugins_loaded', 'promobogo_init', 20 );

/**
 * Default customer-facing texts.
 *
 * @return array
 */
function promobogo_default_texts() {
    return array(
        'product_message'       => __( '🎁 Buy {buy_qty} and get {get_qty} FREE!', 'kombat-bogo' ),
        'cart_message_progress' => __( '🎁 Add {remaining} more to get your free gift!', 'kombat-bogo' ),
        'cart_message_success'  => __( '🎉 Congratulations! You\'ve unlocked your free gift!', 'kombat-bogo' ),
        'gift_label'            => __( '🎁 FREE GIFT', 'kombat-bogo' ),
        'free_text'             => __( 'FREE', 'kombat-bogo' ),
        'savings_label'         => __( '🎁 You saved', 'kombat-bogo' ),
        'status_label'          => __( 'Status', 'kombat-bogo' ),
    );
}

/**
 * Get a customer-facing text: the value saved in Settings, or the
 * (translatable) default when the field is missing or empty.
 *
 * @param string $key Setting key.
 * @return string
 */
function promobogo_get_text( $key ) {
    $settings = get_option( 'promobogo_settings', array() );
    if ( isset( $settings[ $key ] ) && '' !== trim( (string) $settings[ $key ] ) ) {
        return (string) $settings[ $key ];
    }
    $defaults = promobogo_default_texts();
    return isset( $defaults[ $key ] ) ? $defaults[ $key ] : '';
}

/**
 * Activare plugin
 */
function promobogo_activate() {
    // Set default options on first activation
    if ( ! get_option( 'promobogo_settings' ) ) {
        $defaults = array(
            'enable_plugin'           => 'yes',
            'product_message'         => __( '🎁 Buy {buy_qty} and get {get_qty} FREE!', 'kombat-bogo' ),
            'cart_message_progress'   => __( '🎁 Add {remaining} more to get your free gift!', 'kombat-bogo' ),
            'cart_message_success'    => __( '🎉 Congratulations! You\'ve unlocked your free gift!', 'kombat-bogo' ),
            'gift_label'              => __( '🎁 FREE GIFT', 'kombat-bogo' ),
            'message_color'           => '#10b981',
        );
        $defaults = array_map( 'wp_encode_emoji', $defaults );
        update_option( 'promobogo_settings', $defaults );
    }

    // Save version in DB
    update_option( 'promobogo_version', PROMOBOGO_VERSION );

    // Flush rewrite rules
    flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'promobogo_activate' );

/**
 * Dezactivare plugin
 */
function promobogo_deactivate() {
    flush_rewrite_rules();
}
register_deactivation_hook( __FILE__, 'promobogo_deactivate' );

/**
 * Link rapid spre settings din lista de plugin-uri
 */
function promobogo_action_links( $links ) {
    $settings_link = '<a href="' . esc_url( admin_url( 'admin.php?page=promobogo' ) ) . '">' . __( 'Settings', 'kombat-bogo' ) . '</a>';
    array_unshift( $links, $settings_link );

    // Discreet upsell link (only on the Plugins screen row for this plugin).
    $links['promobogo_pro'] = '<a href="' . esc_url( PROMOBOGO_PRO_URL ) . '" target="_blank" rel="noopener noreferrer" style="color:#10b981;font-weight:600;">' . __( 'Go PRO', 'kombat-bogo' ) . '</a>';

    return $links;
}
add_filter( 'plugin_action_links_' . PROMOBOGO_PLUGIN_BASENAME, 'promobogo_action_links' );

/**
 * Small, self-contained PRO upsell box.
 *
 * Rendered only inside this plugin's own admin pages (never as a global admin
 * notice), so it stays within the WordPress.org plugin guidelines.
 */
function promobogo_render_pro_box() {
    $features = array(
        __( 'Run unlimited offers at the same time', 'kombat-bogo' ),
        __( 'Percentage discounts, not just 100% free', 'kombat-bogo' ),
        __( 'Schedule offers with start & end dates', 'kombat-bogo' ),
        __( 'Category rules, variable products & usage stats', 'kombat-bogo' ),
    );
    ?>
    <div class="promobogo-pro-box" style="margin:20px 0;padding:18px 22px;border:1px solid #10b981;border-left:4px solid #10b981;border-radius:8px;background:#f6fefb;max-width:720px;">
        <h2 style="margin:0 0 6px;font-size:16px;color:#0f172a;">
            <?php esc_html_e( 'Kombat BOGO PRO', 'kombat-bogo' ); ?>
            <span style="display:inline-block;margin-left:6px;padding:1px 8px;font-size:11px;font-weight:700;color:#fff;background:#10b981;border-radius:10px;vertical-align:middle;">PRO</span>
        </h2>
        <p style="margin:0 0 10px;color:#475569;">
            <?php esc_html_e( 'The free version runs one offer at a time. Unlock more:', 'kombat-bogo' ); ?>
        </p>
        <ul style="margin:0 0 14px;padding:0;list-style:none;color:#334155;">
            <?php foreach ( $features as $promobogo_feature ) : ?>
                <li style="margin:4px 0;">&#10003; <?php echo esc_html( $promobogo_feature ); ?></li>
            <?php endforeach; ?>
        </ul>
        <a href="<?php echo esc_url( PROMOBOGO_PRO_URL ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary" style="background:#10b981;border-color:#0ea371;">
            <?php esc_html_e( 'Get Kombat BOGO PRO', 'kombat-bogo' ); ?> &rarr;
        </a>
    </div>
    <?php
}

/**
 * Declare compatibility for HPOS (High-Performance Order Storage)
 */
add_action( 'before_woocommerce_init', function() {
    if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility(
            'custom_order_tables',
            __FILE__,
            true
        );
    }
} );
