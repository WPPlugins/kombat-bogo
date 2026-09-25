<?php
/**
 * PromoBOGO - admin panel
 *
 * @package PromoBOGO
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PromoBOGO_Admin {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_menu' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'admin_init', array( $this, 'handle_form_submissions' ) );

        // AJAX pentru search produse
        add_action( 'wp_ajax_promobogo_search_products', array( $this, 'ajax_search_products' ) );
    }

    /**
     * Add menu in WP Admin
     */
    public function add_menu() {
        add_menu_page(
            __( 'Kombat BOGO', 'kombat-bogo' ),
            __( 'Kombat BOGO', 'kombat-bogo' ),
            'manage_woocommerce',
            'promobogo',
            array( $this, 'render_rules_page' ),
            'dashicons-tickets-alt',
            58
        );

        add_submenu_page(
            'promobogo',
            __( 'BOGO Rules', 'kombat-bogo' ),
            __( 'BOGO Rules', 'kombat-bogo' ),
            'manage_woocommerce',
            'promobogo',
            array( $this, 'render_rules_page' )
        );

        add_submenu_page(
            'promobogo',
            __( 'Add Rule', 'kombat-bogo' ),
            __( 'Add Rule', 'kombat-bogo' ),
            'manage_woocommerce',
            'promobogo-add',
            array( $this, 'render_rule_edit_page' )
        );

        add_submenu_page(
            'promobogo',
            __( 'Settings', 'kombat-bogo' ),
            __( 'Settings', 'kombat-bogo' ),
            'manage_woocommerce',
            'promobogo-settings',
            array( $this, 'render_settings_page' )
        );
    }

    /**
     * Enqueue CSS and JS for admin
     */
    public function enqueue_admin_assets( $hook ) {
        // Only on plugin pages
        if ( strpos( $hook, 'promobogo' ) === false ) {
            return;
        }

        wp_enqueue_style(
            'promobogo-admin',
            PROMOBOGO_PLUGIN_URL . 'admin/css/promobogo-admin.css',
            array(),
            PROMOBOGO_VERSION
        );

        // Select2 / SelectWoo (livrat cu WooCommerce)
        // wc-enhanced-select loads selectWoo, jquery, etc.
        wp_enqueue_script( 'wc-enhanced-select' );
        wp_enqueue_style( 'woocommerce_admin_styles' );
        wp_enqueue_style( 'select2' );

        wp_enqueue_script(
            'promobogo-admin',
            PROMOBOGO_PLUGIN_URL . 'admin/js/promobogo-admin.js',
            array( 'jquery', 'wc-enhanced-select', 'selectWoo' ),
            PROMOBOGO_VERSION,
            true
        );

        wp_localize_script( 'promobogo-admin', 'promobogoAdmin', array(
            'ajaxUrl' => admin_url( 'admin-ajax.php' ),
            'nonce'   => wp_create_nonce( 'promobogo_admin' ),
            'i18n'    => array(
                'searchProducts' => __( 'Search product...', 'kombat-bogo' ),
                'noResults'      => __( 'No products found', 'kombat-bogo' ),
                'searching'      => __( 'Searching...', 'kombat-bogo' ),
            ),
        ) );
    }

    /**
     * Handler for form submissions
     */
    public function handle_form_submissions() {
        // Note: nonce verification is performed inside each individual handler method.
        // phpcs:disable WordPress.Security.NonceVerification.Missing,WordPress.Security.NonceVerification.Recommended

        // Save rule
        if ( isset( $_POST['promobogo_save_rule'] ) ) {
            $this->handle_save_rule();
        }

        // Delete rule
        if ( isset( $_GET['promobogo_action'] ) && sanitize_key( wp_unslash( $_GET['promobogo_action'] ) ) === 'delete' && isset( $_GET['rule_id'] ) ) {
            $this->handle_delete_rule();
        }

        // Toggle active
        if ( isset( $_GET['promobogo_action'] ) && sanitize_key( wp_unslash( $_GET['promobogo_action'] ) ) === 'toggle' && isset( $_GET['rule_id'] ) ) {
            $this->handle_toggle_rule();
        }

        // Save settings
        if ( isset( $_POST['promobogo_save_settings'] ) ) {
            $this->handle_save_settings();
        }

        // phpcs:enable
    }

    /**
     * Save a rule
     */
    protected function handle_save_rule() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to perform this action.', 'kombat-bogo' ) );
        }

        check_admin_referer( 'promobogo_save_rule', 'promobogo_nonce' );

        $data = array(
            'id'          => isset( $_POST['rule_id'] ) ? (int) $_POST['rule_id'] : 0,
            'title'       => isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '',
            'active'      => isset( $_POST['active'] ) ? 'yes' : 'no',
            'rule_type'   => isset( $_POST['rule_type'] ) ? sanitize_key( $_POST['rule_type'] ) : 'same_product',
            'buy_product' => isset( $_POST['buy_product'] ) ? (int) $_POST['buy_product'] : 0,
            'buy_qty'     => isset( $_POST['buy_qty'] ) ? (int) $_POST['buy_qty'] : 1,
            'get_product' => isset( $_POST['get_product'] ) ? (int) $_POST['get_product'] : 0,
            'get_qty'     => isset( $_POST['get_qty'] ) ? (int) $_POST['get_qty'] : 1,
        );

        // PRO: allow extensions to add their own fields to $data.
        // The nonce is verified above via check_admin_referer(); sanitize the raw
        // request array before exposing it to any filter callbacks.
        $post_data = map_deep( wp_unslash( $_POST ), 'sanitize_text_field' );
        $data      = apply_filters( 'promobogo_save_rule_data', $data, $post_data );

        $result = PromoBOGO_Rules::save_rule( $data );

        if ( is_wp_error( $result ) ) {
            $redirect = add_query_arg(
                array(
                    'page'  => 'promobogo-add',
                    'error' => urlencode( $result->get_error_message() ),
                ),
                admin_url( 'admin.php' )
            );
        } else {
            $redirect = add_query_arg(
                array(
                    'page'    => 'promobogo',
                    'message' => 'saved',
                ),
                admin_url( 'admin.php' )
            );
        }

        wp_safe_redirect( $redirect );
        exit;
    }

    /**
     * Delete a rule
     */
    protected function handle_delete_rule() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to perform this action.', 'kombat-bogo' ) );
        }

        $rule_id = isset( $_GET['rule_id'] ) ? (int) $_GET['rule_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        check_admin_referer( 'promobogo_delete_' . $rule_id );

        PromoBOGO_Rules::delete_rule( $rule_id );

        wp_safe_redirect( add_query_arg(
            array(
                'page'    => 'promobogo',
                'message' => 'deleted',
            ),
            admin_url( 'admin.php' )
        ) );
        exit;
    }

    /**
     * Activate/deactivate a rule
     */
    protected function handle_toggle_rule() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to perform this action.', 'kombat-bogo' ) );
        }

        $rule_id = isset( $_GET['rule_id'] ) ? (int) $_GET['rule_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
        check_admin_referer( 'promobogo_toggle_' . $rule_id );

        $current = get_post_meta( $rule_id, '_promobogo_active', true );
        $new_status = ( $current === 'yes' ) ? 'no' : 'yes';

        // FREE: if activating, deactivate others (PRO can override)
        if ( $new_status === 'yes' && apply_filters( 'promobogo_auto_deactivate_other_rules', true ) ) {
            PromoBOGO_Rules::deactivate_all_rules( $rule_id );
        }

        update_post_meta( $rule_id, '_promobogo_active', $new_status );

        wp_safe_redirect( add_query_arg(
            array(
                'page'    => 'promobogo',
                'message' => 'toggled',
            ),
            admin_url( 'admin.php' )
        ) );
        exit;
    }

    /**
     * Save settingsle
     */
    protected function handle_save_settings() {
        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_die( esc_html__( 'You do not have permission to perform this action.', 'kombat-bogo' ) );
        }

        check_admin_referer( 'promobogo_save_settings', 'promobogo_nonce' );

        $settings = array(
            'enable_plugin'         => isset( $_POST['enable_plugin'] ) ? 'yes' : 'no',
            'product_message'       => isset( $_POST['product_message'] ) ? sanitize_text_field( wp_unslash( $_POST['product_message'] ) ) : '',
            'cart_message_progress' => isset( $_POST['cart_message_progress'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_message_progress'] ) ) : '',
            'cart_message_success'  => isset( $_POST['cart_message_success'] ) ? sanitize_text_field( wp_unslash( $_POST['cart_message_success'] ) ) : '',
            'gift_label'            => isset( $_POST['gift_label'] ) ? sanitize_text_field( wp_unslash( $_POST['gift_label'] ) ) : '',
            'free_text'             => isset( $_POST['free_text'] ) ? sanitize_text_field( wp_unslash( $_POST['free_text'] ) ) : '',
            'savings_label'         => isset( $_POST['savings_label'] ) ? sanitize_text_field( wp_unslash( $_POST['savings_label'] ) ) : '',
            'status_label'          => isset( $_POST['status_label'] ) ? sanitize_text_field( wp_unslash( $_POST['status_label'] ) ) : '',
            'message_color'         => isset( $_POST['message_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['message_color'] ) ) : '#10b981',
        );

        // Databases still on utf8 (not utf8mb4) cannot store emoji: the query
        // fails silently and nothing is saved. Store emoji as HTML entities
        // (same approach WordPress core uses for post content).
        foreach ( array_keys( promobogo_default_texts() ) as $promobogo_text_key ) {
            if ( isset( $settings[ $promobogo_text_key ] ) ) {
                $settings[ $promobogo_text_key ] = wp_encode_emoji( $settings[ $promobogo_text_key ] );
            }
        }

        update_option( 'promobogo_settings', $settings );

        // Verify the save really reached the database.
        $promobogo_saved = get_option( 'promobogo_settings', array() );
        $promobogo_ok    = is_array( $promobogo_saved ) && $promobogo_saved == $settings; // phpcs:ignore Universal.Operators.StrictComparisons.LooseEqual

        wp_safe_redirect( add_query_arg(
            array(
                'page'    => 'promobogo-settings',
                'message' => $promobogo_ok ? 'saved' : 'save_error',
            ),
            admin_url( 'admin.php' )
        ) );
        exit;
    }

    /**
     * AJAX product search
     */
    public function ajax_search_products() {
        check_ajax_referer( 'promobogo_admin', 'nonce' );

        if ( ! current_user_can( 'manage_woocommerce' ) ) {
            wp_send_json_error();
        }

        $term = isset( $_GET['q'] ) ? sanitize_text_field( wp_unslash( $_GET['q'] ) ) : '';
        if ( strlen( $term ) < 2 ) {
            wp_send_json( array( 'results' => array() ) );
        }

        $args = array(
            'post_type'      => array( 'product' ),
            'post_status'    => 'publish',
            's'              => $term,
            'posts_per_page' => 20,
        );

        $query = new WP_Query( $args );
        $results = array();

        foreach ( $query->posts as $post ) {
            $product = wc_get_product( $post->ID );
            if ( ! $product ) {
                continue;
            }

            // FREE: doar produse simple
            if ( $product->get_type() !== 'simple' ) {
                continue;
            }

            $results[] = array(
                'id'   => $product->get_id(),
                'text' => $product->get_name() . ' (#' . $product->get_id() . ')',
            );
        }

        wp_send_json( array( 'results' => $results ) );
    }

    /**
     * Main page - Rules list
     */
    public function render_rules_page() {
        require_once PROMOBOGO_PLUGIN_DIR . 'admin/views/rules-list.php';
    }

    /**
     * Rule edit page
     */
    public function render_rule_edit_page() {
        require_once PROMOBOGO_PLUGIN_DIR . 'admin/views/rule-edit.php';
    }

    /**
     * Settings page
     */
    public function render_settings_page() {
        require_once PROMOBOGO_PLUGIN_DIR . 'admin/views/settings.php';
    }

}
