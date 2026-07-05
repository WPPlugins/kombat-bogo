<?php
/**
 * View - Edit/Create BOGO rule
 *
 * @package PromoBOGO
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$promobogo_rule_id   = isset( $_GET['rule_id'] ) ? (int) $_GET['rule_id'] : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
$promobogo_rule_data = $promobogo_rule_id ? PromoBOGO_Rules::get_rule_data( $promobogo_rule_id ) : null;
$promobogo_is_edit   = ! empty( $promobogo_rule_data );

$promobogo_defaults = array(
    'title'       => '',
    'active'      => 'yes',
    'rule_type'   => 'same_product',
    'buy_product' => 0,
    'buy_qty'     => 2,
    'get_product' => 0,
    'get_qty'     => 1,
);

if ( $promobogo_is_edit ) {
    $promobogo_rule_data = wp_parse_args( $promobogo_rule_data, $promobogo_defaults );
    $promobogo_rule_data['title'] = get_the_title( $promobogo_rule_id );
} else {
    $promobogo_rule_data = $promobogo_defaults;
}

$promobogo_buy_product_obj = $promobogo_rule_data['buy_product'] ? wc_get_product( $promobogo_rule_data['buy_product'] ) : null;
$promobogo_get_product_obj = $promobogo_rule_data['get_product'] ? wc_get_product( $promobogo_rule_data['get_product'] ) : null;
?>

<div class="wrap promobogo-wrap">

    <div class="promobogo-header">
        <h1>
            <?php echo $promobogo_is_edit ? '✏️ ' . esc_html__( 'Edit BOGO rule', 'kombat-bogo' ) : '➕ ' . esc_html__( 'Add BOGO rule', 'kombat-bogo' ); ?>
        </h1>
    </div>

    <?php if ( isset( $_GET['error'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
        <div class="notice notice-error">
            <p><strong><?php esc_html_e( 'Error:', 'kombat-bogo' ); ?></strong> <?php echo esc_html( urldecode( sanitize_text_field( wp_unslash( $_GET['error'] ) ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?></p>
        </div>
    <?php endif; ?>

    <div class="notice notice-info inline" style="margin: 20px 0; padding: 12px 15px;">
        <p style="margin: 0;">
            <strong>📌 <?php esc_html_e( 'Note:', 'kombat-bogo' ); ?></strong>
            <?php esc_html_e( 'This plugin supports simple products only. Variable products with per-variation BOGO rules are not currently supported.', 'kombat-bogo' ); ?>
        </p>
    </div>

    <form method="post" action="" class="promobogo-form">
        <?php wp_nonce_field( 'promobogo_save_rule', 'promobogo_nonce' ); ?>
        <input type="hidden" name="rule_id" value="<?php echo esc_attr( $rule_id ); ?>">

        <div class="promobogo-card">
            <h2>1. <?php esc_html_e( 'General information', 'kombat-bogo' ); ?></h2>

            <table class="form-table">
                <tr>
                    <th scope="row"><label for="title"><?php esc_html_e( 'Rule name', 'kombat-bogo' ); ?> <span class="required">*</span></label></th>
                    <td>
                        <input type="text" name="title" id="title" class="regular-text" required
                               value="<?php echo esc_attr( $promobogo_rule_data['title'] ); ?>"
                               placeholder="<?php esc_attr_e( 'E.g.: Christmas Promotion', 'kombat-bogo' ); ?>">
                        <p class="description"><?php esc_html_e( 'Internal name only - not displayed to customers.', 'kombat-bogo' ); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="active"><?php esc_html_e( 'Active?', 'kombat-bogo' ); ?></label></th>
                    <td>
                        <label class="promobogo-switch">
                            <input type="checkbox" name="active" id="active" value="yes" <?php checked( $promobogo_rule_data['active'], 'yes' ); ?>>
                            <span class="promobogo-slider"></span>
                        </label>
                        <p class="description">
                            <?php esc_html_e( 'In the FREE version you can have only one active rule. Activating this rule will deactivate the others.', 'kombat-bogo' ); ?>
                        </p>
                    </td>
                </tr>
            </table>
        </div>

        <div class="promobogo-card">
            <h2>2. <?php esc_html_e( 'Rule type', 'kombat-bogo' ); ?></h2>

            <div class="promobogo-rule-types">
                <label class="promobogo-rule-type-option">
                    <input type="radio" name="rule_type" value="same_product" <?php checked( $promobogo_rule_data['rule_type'], 'same_product' ); ?>>
                    <div class="promobogo-rule-type-card">
                        <div class="promobogo-rule-type-icon">📦</div>
                        <h3><?php esc_html_e( 'Same product', 'kombat-bogo' ); ?></h3>
                        <p><?php esc_html_e( 'Buy 2 → get 1 free (same product)', 'kombat-bogo' ); ?></p>
                    </div>
                </label>

                <label class="promobogo-rule-type-option">
                    <input type="radio" name="rule_type" value="different_product" <?php checked( $promobogo_rule_data['rule_type'], 'different_product' ); ?>>
                    <div class="promobogo-rule-type-card">
                        <div class="promobogo-rule-type-icon">🎁</div>
                        <h3><?php esc_html_e( 'Different product', 'kombat-bogo' ); ?></h3>
                        <p><?php esc_html_e( 'Buy X → get Y free (a different product)', 'kombat-bogo' ); ?></p>
                    </div>
                </label>
            </div>
        </div>

        <div class="promobogo-card">
            <h2>3. <?php esc_html_e( 'Rule configuration', 'kombat-bogo' ); ?></h2>

            <div class="promobogo-rule-builder">

                <div class="promobogo-rule-section">
                    <h3>🛒 <?php esc_html_e( 'Customer buys...', 'kombat-bogo' ); ?></h3>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><label for="buy_qty"><?php esc_html_e( 'Quantity', 'kombat-bogo' ); ?></label></th>
                            <td>
                                <input type="number" name="buy_qty" id="buy_qty" min="1" max="100" class="small-text"
                                       value="<?php echo esc_attr( $promobogo_rule_data['buy_qty'] ); ?>" required>
                                <span class="promobogo-multiply">×</span>
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label for="buy_product"><?php esc_html_e( 'Product', 'kombat-bogo' ); ?> <span class="required">*</span></label></th>
                            <td>
                                <select
                                    name="buy_product"
                                    id="buy_product"
                                    class="wc-product-search"
                                    style="width: 350px;"
                                    data-placeholder="<?php esc_attr_e( 'Search product...', 'kombat-bogo' ); ?>"
                                    data-action="woocommerce_json_search_products"
                                    data-allow_clear="true"
                                    required>
                                    <?php if ( $promobogo_buy_product_obj ) : ?>
                                        <option value="<?php echo esc_attr( $promobogo_buy_product_obj->get_id() ); ?>" selected="selected">
                                            <?php echo esc_html( wp_strip_all_tags( $promobogo_buy_product_obj->get_formatted_name() ) ); ?>
                                        </option>
                                    <?php endif; ?>
                                </select>
                                <p class="description"><?php esc_html_e( 'Search and select the product the customer needs to buy.', 'kombat-bogo' ); ?></p>
                            </td>
                        </tr>
                    </table>
                </div>

                <div class="promobogo-rule-arrow">⬇️</div>

                <div class="promobogo-rule-section promobogo-rule-section-gift">
                    <h3>🎁 <?php esc_html_e( 'And gets FREE...', 'kombat-bogo' ); ?></h3>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><label for="get_qty"><?php esc_html_e( 'Gift quantity', 'kombat-bogo' ); ?></label></th>
                            <td>
                                <input type="number" name="get_qty" id="get_qty" min="1" max="100" class="small-text"
                                       value="<?php echo esc_attr( $promobogo_rule_data['get_qty'] ); ?>" required>
                                <span class="promobogo-multiply">×</span>
                            </td>
                        </tr>
                        <tr id="get_product_row" style="<?php echo $promobogo_rule_data['rule_type'] === 'same_product' ? 'display:none;' : ''; ?>">
                            <th scope="row"><label for="get_product"><?php esc_html_e( 'Gift product', 'kombat-bogo' ); ?></label></th>
                            <td>
                                <select
                                    name="get_product"
                                    id="get_product"
                                    class="wc-product-search"
                                    style="width: 350px;"
                                    data-placeholder="<?php esc_attr_e( 'Search product...', 'kombat-bogo' ); ?>"
                                    data-action="woocommerce_json_search_products"
                                    data-allow_clear="true">
                                    <?php if ( $promobogo_get_product_obj && $promobogo_rule_data['rule_type'] === 'different_product' ) : ?>
                                        <option value="<?php echo esc_attr( $promobogo_get_product_obj->get_id() ); ?>" selected="selected">
                                            <?php echo esc_html( wp_strip_all_tags( $promobogo_get_product_obj->get_formatted_name() ) ); ?>
                                        </option>
                                    <?php endif; ?>
                                </select>
                            </td>
                        </tr>
                    </table>
                </div>

            </div>
        </div>

        <div class="promobogo-card promobogo-preview-card">
            <h2>👁 <?php esc_html_e( 'How it appears to customers', 'kombat-bogo' ); ?></h2>
            <div class="promobogo-preview">
                <div class="promobogo-preview-message" id="promobogo-preview-text">
                    🎁 <?php esc_html_e( 'Buy X and get Y FREE!', 'kombat-bogo' ); ?>
                </div>
                <p class="description"><?php esc_html_e( 'This message appears on the product page. You can customize it from Settings.', 'kombat-bogo' ); ?></p>
            </div>
        </div>

        <p class="submit">
            <button type="submit" name="promobogo_save_rule" class="button button-primary button-hero">
                💾 <?php echo $promobogo_is_edit ? esc_html__( 'Save changes', 'kombat-bogo' ) : esc_html__( 'Create rule', 'kombat-bogo' ); ?>
            </button>
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=promobogo' ) ); ?>" class="button button-large">
                <?php esc_html_e( 'Cancel', 'kombat-bogo' ); ?>
            </a>
        </p>

    </form>
</div>
