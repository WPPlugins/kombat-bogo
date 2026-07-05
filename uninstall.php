<?php
/**
 * Uninstall Kombat BOGO
 *
 * Removes all plugin data when uninstalled.
 *
 * @package PromoBOGO
 */

// Security: only run via WordPress uninstall.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

// Delete options.
delete_option( 'promobogo_settings' );
delete_option( 'promobogo_version' );

// Delete all rules (CPT). wp_delete_post() with force=true also removes related postmeta.
$promobogo_rules = get_posts(
    array(
        'post_type'      => 'promobogo_rule',
        'post_status'    => 'any',
        'numberposts'    => -1,
        'fields'         => 'ids',
    )
);

foreach ( $promobogo_rules as $promobogo_rule_id ) {
    wp_delete_post( $promobogo_rule_id, true );
}
