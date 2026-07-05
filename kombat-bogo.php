<?php
/**
 * Plugin Name: Kombat BOGO - Buy One Get One for WooCommerce
 * Plugin URI: https://webdesign-profesional.com/plugins/Kombat-BOGO
 * Description: Create "Buy X Get Y Free" promotions in your WooCommerce store. Simple, visual, ready to use.
 * Version: 1.1.1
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
define( 'PROMOBOGO_VERSION', '1.1.1' );
define( 'PROMOBOGO_PLUGIN_FILE', __FILE__ );
define( 'PROMOBOGO_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'PROMOBOGO_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'PROMOBOGO_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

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
    $settings_link = '<a href="' . admin_url( 'admin.php?page=promobogo' ) . '">' . __( 'Settings', 'kombat-bogo' ) . '</a>';
    array_unshift( $links, $settings_link );
    return $links;
}
add_filter( 'plugin_action_links_' . PROMOBOGO_PLUGIN_BASENAME, 'promobogo_action_links' );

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
