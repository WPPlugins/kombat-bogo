<?php
/**
 * View - BOGO Rules list
 *
 * @package PromoBOGO
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$promobogo_rules = PromoBOGO_Rules::get_all_rules();
?>

<div class="wrap promobogo-wrap">

    <div class="promobogo-header">
        <h1>
            🎁 <?php esc_html_e( 'Kombat BOGO - Rules', 'kombat-bogo' ); ?>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=promobogo-add' ) ); ?>" class="page-title-action">
                <?php esc_html_e( 'Add new rule', 'kombat-bogo' ); ?>
            </a>
        </h1>
        <p class="promobogo-subtitle"><?php esc_html_e( 'Create "Buy X Get Y Free" promotions in your store.', 'kombat-bogo' ); ?></p>
    </div>

    <?php if ( isset( $_GET['message'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
        <?php $promobogo_msg = sanitize_key( wp_unslash( $_GET['message'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
        <?php if ( $promobogo_msg === 'saved' ) : ?>
            <div class="notice notice-success is-dismissible">
                <p><?php esc_html_e( 'Rule saved successfully!', 'kombat-bogo' ); ?></p>
            </div>
        <?php elseif ( $promobogo_msg === 'deleted' ) : ?>
            <div class="notice notice-success is-dismissible">
                <p><?php esc_html_e( 'Rule deleted.', 'kombat-bogo' ); ?></p>
            </div>
        <?php elseif ( $promobogo_msg === 'toggled' ) : ?>
            <div class="notice notice-success is-dismissible">
                <p><?php esc_html_e( 'Rule status updated.', 'kombat-bogo' ); ?></p>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <div class="promobogo-info-notice">
        <strong>📌 <?php esc_html_e( 'Note', 'kombat-bogo' ); ?>:</strong>
        <?php esc_html_e( 'You can save multiple rules, but only one rule can be active at a time. Activating a new rule will automatically deactivate any other active rule.', 'kombat-bogo' ); ?>
    </div>

    <?php if ( empty( $promobogo_rules ) ) : ?>

        <div class="promobogo-empty-state">
            <div class="promobogo-empty-icon">🎁</div>
            <h2><?php esc_html_e( 'No rules created yet', 'kombat-bogo' ); ?></h2>
            <p><?php esc_html_e( 'Create your first BOGO rule to start offering attractive promotions to your customers.', 'kombat-bogo' ); ?></p>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=promobogo-add' ) ); ?>" class="button button-primary button-hero">
                + <?php esc_html_e( 'Add first rule', 'kombat-bogo' ); ?>
            </a>
        </div>

    <?php else : ?>

        <table class="wp-list-table widefat fixed striped promobogo-rules-table">
            <thead>
                <tr>
                    <th width="60"><?php esc_html_e( 'Status', 'kombat-bogo' ); ?></th>
                    <th><?php esc_html_e( 'Rule name', 'kombat-bogo' ); ?></th>
                    <th><?php esc_html_e( 'Type', 'kombat-bogo' ); ?></th>
                    <th><?php esc_html_e( 'Details', 'kombat-bogo' ); ?></th>
                    <th width="180"><?php esc_html_e( 'Actions', 'kombat-bogo' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $promobogo_rules as $promobogo_rule ) :
                    $promobogo_rule_data = PromoBOGO_Rules::get_rule_data( $promobogo_rule->ID );
                    if ( ! $promobogo_rule_data ) continue;

                    $promobogo_is_active = $promobogo_rule_data['active'] === 'yes';
                    $promobogo_buy_product = wc_get_product( $promobogo_rule_data['buy_product'] );
                    $promobogo_get_product = wc_get_product( $promobogo_rule_data['get_product'] );

                    $promobogo_edit_url = add_query_arg( array(
                        'page'    => 'promobogo-add',
                        'rule_id' => $promobogo_rule->ID,
                    ), admin_url( 'admin.php' ) );

                    $promobogo_toggle_url = wp_nonce_url(
                        add_query_arg( array(
                            'page'             => 'promobogo',
                            'promobogo_action' => 'toggle',
                            'rule_id'          => $promobogo_rule->ID,
                        ), admin_url( 'admin.php' ) ),
                        'promobogo_toggle_' . $promobogo_rule->ID
                    );

                    $promobogo_delete_url = wp_nonce_url(
                        add_query_arg( array(
                            'page'             => 'promobogo',
                            'promobogo_action' => 'delete',
                            'rule_id'          => $promobogo_rule->ID,
                        ), admin_url( 'admin.php' ) ),
                        'promobogo_delete_' . $promobogo_rule->ID
                    );
                ?>
                    <tr class="<?php echo $promobogo_is_active ? 'rule-active' : 'rule-inactive'; ?>">
                        <td>
                            <?php if ( $promobogo_is_active ) : ?>
                                <span class="promobogo-badge promobogo-badge-active">✓ <?php esc_html_e( 'Active', 'kombat-bogo' ); ?></span>
                            <?php else : ?>
                                <span class="promobogo-badge promobogo-badge-inactive">✗ <?php esc_html_e( 'Inactive', 'kombat-bogo' ); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong>
                                <a href="<?php echo esc_url( $promobogo_edit_url ); ?>"><?php echo esc_html( $promobogo_rule->post_title ); ?></a>
                            </strong>
                        </td>
                        <td>
                            <?php if ( $promobogo_rule_data['rule_type'] === 'same_product' ) : ?>
                                <span class="promobogo-type-badge"><?php esc_html_e( 'Same product', 'kombat-bogo' ); ?></span>
                            <?php else : ?>
                                <span class="promobogo-type-badge promobogo-type-different"><?php esc_html_e( 'Different product', 'kombat-bogo' ); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ( $promobogo_buy_product ) : ?>
                                <small>
                                    <?php
                                    printf(
                                        /* translators: 1: buy quantity, 2: buy product name, 3: get quantity, 4: get product name */
                                        esc_html__( 'Buy %1$d × %2$s → Get %3$d × %4$s', 'kombat-bogo' ),
                                        (int) $promobogo_rule_data['buy_qty'],
                                        '<strong>' . esc_html( $promobogo_buy_product->get_name() ) . '</strong>',
                                        (int) $promobogo_rule_data['get_qty'],
                                        '<strong>' . ( $promobogo_get_product ? esc_html( $promobogo_get_product->get_name() ) : '?' ) . '</strong>'
                                    );
                                    ?>
                                </small>
                            <?php else : ?>
                                <small class="error"><?php esc_html_e( 'Invalid product', 'kombat-bogo' ); ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="actions">
                            <a href="<?php echo esc_url( $promobogo_edit_url ); ?>" class="button button-small"><?php esc_html_e( 'Edit', 'kombat-bogo' ); ?></a>
                            <a href="<?php echo esc_url( $promobogo_toggle_url ); ?>" class="button button-small">
                                <?php echo $promobogo_is_active ? esc_html__( 'Deactivate', 'kombat-bogo' ) : esc_html__( 'Activate', 'kombat-bogo' ); ?>
                            </a>
                            <a href="<?php echo esc_url( $promobogo_delete_url ); ?>" class="button button-small button-link-delete" onclick="return confirm('<?php esc_attr_e( 'Are you sure you want to delete this rule?', 'kombat-bogo' ); ?>');">
                                <?php esc_html_e( 'Delete', 'kombat-bogo' ); ?>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php endif; ?>

</div>
