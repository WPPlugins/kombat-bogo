<?php
/**
 * BOGO rules management
 * We use Custom Post Type to store rules
 *
 * @package PromoBOGO
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class PromoBOGO_Rules {

    public function __construct() {
        add_action( 'init', array( $this, 'register_post_type' ) );
    }

    /**
     * Register Custom Post Type for BOGO rules
     */
    public function register_post_type() {
        $args = array(
            'labels' => array(
                'name'          => __( 'BOGO Rules', 'kombat-bogo' ),
                'singular_name' => __( 'BOGO Rule', 'kombat-bogo' ),
            ),
            'public'              => false,
            'show_ui'             => false, // Folosim UI custom
            'show_in_menu'        => false,
            'capability_type'     => 'post',
            'hierarchical'        => false,
            'supports'            => array( 'title' ),
            'has_archive'         => false,
            'rewrite'             => false,
            'query_var'           => false,
        );

        register_post_type( 'promobogo_rule', $args );
    }

    /**
     * Return all active rules
     *
     * @return array
     */
    public static function get_active_rules() {
        // PRO can override the limit through this filter (returns -1 for unlimited)
        $max_rules = apply_filters( 'promobogo_max_active_rules', 1 );

        $args = array(
            'post_type'      => 'promobogo_rule',
            'post_status'    => 'publish',
            'posts_per_page' => $max_rules, // FREE: 1, PRO: -1 (unlimited)
            // meta_query needed - rule count is very low (single digits typically), no performance concern.
            'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
                array(
                    'key'   => '_promobogo_active',
                    'value' => 'yes',
                ),
            ),
            'orderby'        => 'date',
            'order'          => 'DESC',
        );

        $query = new WP_Query( $args );
        $rules = $query->posts;

        // PRO can filter rules (e.g. by schedule, role, etc.)
        return apply_filters( 'promobogo_active_rules', $rules );
    }

    /**
     * Return details of a rule
     *
     * @param int $rule_id
     * @return array|null
     */
    public static function get_rule_data( $rule_id ) {
        $rule_id = (int) $rule_id;
        if ( ! $rule_id ) {
            return null;
        }

        $post = get_post( $rule_id );
        if ( ! $post || $post->post_type !== 'promobogo_rule' ) {
            return null;
        }

        return array(
            'id'           => $rule_id,
            'title'        => $post->post_title,
            'active'       => get_post_meta( $rule_id, '_promobogo_active', true ),
            'rule_type'    => get_post_meta( $rule_id, '_promobogo_rule_type', true ), // 'same_product' or 'different_product'
            'buy_product'  => (int) get_post_meta( $rule_id, '_promobogo_buy_product', true ),
            'buy_qty'      => max( 1, (int) get_post_meta( $rule_id, '_promobogo_buy_qty', true ) ),
            'get_product'  => (int) get_post_meta( $rule_id, '_promobogo_get_product', true ),
            'get_qty'      => max( 1, (int) get_post_meta( $rule_id, '_promobogo_get_qty', true ) ),
        );
    }

    /**
     * Save a rule (used by admin)
     *
     * @param array $data
     * @return int|WP_Error
     */
    public static function save_rule( $data ) {
        // Title validation
        if ( empty( $data['title'] ) ) {
            return new WP_Error( 'no_title', __( 'Rule title is required.', 'kombat-bogo' ) );
        }

        // Rule type validation
        $rule_type = isset( $data['rule_type'] ) ? sanitize_key( $data['rule_type'] ) : 'same_product';
        if ( ! in_array( $rule_type, array( 'same_product', 'different_product' ), true ) ) {
            $rule_type = 'same_product';
        }

        // Validare produs bought
        $buy_product = (int) ( $data['buy_product'] ?? 0 );
        $buy_product_obj = $buy_product ? wc_get_product( $buy_product ) : null;
        if ( ! $buy_product_obj ) {
            return new WP_Error( 'invalid_buy_product', __( 'The "buy" product is not valid.', 'kombat-bogo' ) );
        }

        // FREE limitation: only simple products are supported
        // PRO can override this through filter
        $allow_variable = apply_filters( 'promobogo_allow_variable_products', false );
        if ( ! $allow_variable && $buy_product_obj->get_type() !== 'simple' ) {
            return new WP_Error(
                'variable_product_pro',
                __( 'This plugin currently supports simple products only. Please select a simple product.', 'kombat-bogo' )
            );
        }

        // Quantities validation
        $buy_qty = max( 1, (int) ( $data['buy_qty'] ?? 1 ) );
        $get_qty = max( 1, (int) ( $data['get_qty'] ?? 1 ) );

        // For "different_product", validate gift product
        $get_product = $buy_product; // same product by default
        if ( $rule_type === 'different_product' ) {
            $get_product = (int) ( $data['get_product'] ?? 0 );
            $get_product_obj = $get_product ? wc_get_product( $get_product ) : null;
            if ( ! $get_product_obj ) {
                return new WP_Error( 'invalid_get_product', __( 'The "get" (gift) product is not valid.', 'kombat-bogo' ) );
            }

            // FREE limitation: only simple products
            if ( ! $allow_variable && $get_product_obj->get_type() !== 'simple' ) {
                return new WP_Error(
                    'variable_product_pro',
                    __( 'This plugin currently supports simple products only. Please select a simple product as gift.', 'kombat-bogo' )
                );
            }
        }

        // Prepare data for saving
        $post_data = array(
            'post_title'  => sanitize_text_field( $data['title'] ),
            'post_type'   => 'promobogo_rule',
            'post_status' => 'publish',
        );

        // Update or insert
        if ( ! empty( $data['id'] ) ) {
            $post_data['ID'] = (int) $data['id'];
            $rule_id = wp_update_post( $post_data, true );
        } else {
            // FREE limitation: deactivate existing rules if the new one is active
            // PRO can disable this through the filter
            $active = isset( $data['active'] ) && $data['active'] === 'yes' ? 'yes' : 'no';
            if ( $active === 'yes' && apply_filters( 'promobogo_auto_deactivate_other_rules', true ) ) {
                self::deactivate_all_rules();
            }
            $rule_id = wp_insert_post( $post_data, true );
        }

        if ( is_wp_error( $rule_id ) ) {
            return $rule_id;
        }

        // FREE limitation: deactivate existing rules if the new one is active
        // PRO can disable this through the filter
        $auto_deactivate = apply_filters( 'promobogo_auto_deactivate_other_rules', true );

        // Save meta
        $active = isset( $data['active'] ) && $data['active'] === 'yes' ? 'yes' : 'no';

        // FREE limitation: if activating this rule, deactivate the others
        if ( $active === 'yes' && $auto_deactivate ) {
            self::deactivate_all_rules( $rule_id );
        }

        update_post_meta( $rule_id, '_promobogo_active', $active );
        update_post_meta( $rule_id, '_promobogo_rule_type', $rule_type );
        update_post_meta( $rule_id, '_promobogo_buy_product', $buy_product );
        update_post_meta( $rule_id, '_promobogo_buy_qty', $buy_qty );
        update_post_meta( $rule_id, '_promobogo_get_product', $get_product );
        update_post_meta( $rule_id, '_promobogo_get_qty', $get_qty );

        // PRO can save additional meta (categories, scheduling, etc.)
        do_action( 'promobogo_after_save_rule', $rule_id, $data );

        return $rule_id;
    }

    /**
     * Deactivate all rules (except a specific rule)
     *
     * @param int $except_rule_id
     */
    public static function deactivate_all_rules( $except_rule_id = 0 ) {
        $args = array(
            'post_type'      => 'promobogo_rule',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'fields'         => 'ids',
        );

        $rules = get_posts( $args );
        foreach ( $rules as $rule_id ) {
            if ( $rule_id !== (int) $except_rule_id ) {
                update_post_meta( $rule_id, '_promobogo_active', 'no' );
            }
        }
    }

    /**
     * Delete a rule
     *
     * @param int $rule_id
     * @return bool
     */
    public static function delete_rule( $rule_id ) {
        $rule_id = (int) $rule_id;
        $post = get_post( $rule_id );
        if ( ! $post || $post->post_type !== 'promobogo_rule' ) {
            return false;
        }
        return (bool) wp_delete_post( $rule_id, true );
    }

    /**
     * Return all rules (for admin list)
     *
     * @return array
     */
    public static function get_all_rules() {
        $args = array(
            'post_type'      => 'promobogo_rule',
            'post_status'    => 'publish',
            'posts_per_page' => -1,
            'orderby'        => 'date',
            'order'          => 'DESC',
        );

        $query = new WP_Query( $args );
        return $query->posts;
    }
}
