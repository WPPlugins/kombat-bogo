/**
 * PromoBOGO - Admin JavaScript
 *
 * Note: Product search is handled natively by WooCommerce
 * prin clasa .wc-product-search (data-action="woocommerce_json_search_products_and_variations")
 */
(function($) {
    'use strict';

    $(document).ready(function() {

        // Toggle pentru rule_type - same/different product
        $('input[name="rule_type"]').on('change', function() {
            var ruleType = $('input[name="rule_type"]:checked').val();
            if (ruleType === 'different_product') {
                $('#get_product_row').show();
                $('#get_product').prop('required', true);
            } else {
                $('#get_product_row').hide();
                $('#get_product').prop('required', false);
            }
            updatePreview();
        });

        // Live preview update
        $('#buy_qty, #get_qty').on('change input', updatePreview);
        $('#buy_product, #get_product').on('change', updatePreview);

        function updatePreview() {
            var $preview = $('#promobogo-preview-text');
            if (!$preview.length) return;

            var buyQty = $('#buy_qty').val() || 'X';
            var getQty = $('#get_qty').val() || 'Y';
            var ruleType = $('input[name="rule_type"]:checked').val();

            var message = '🎁 Buy ' + buyQty + ' and get ' + getQty + ' FREE!';

            if (ruleType === 'different_product') {
                var getProductText = $('#get_product option:selected').text();
                if (getProductText && getProductText.length > 0) {
                    var cleanName = getProductText.replace(/\s*\(#\d+\)$/, '').trim();
                    if (cleanName.length > 0) {
                        message += ' (' + cleanName + ')';
                    }
                }
            }

            $preview.text(message);
        }

        // Initial preview update
        updatePreview();

    });

})(jQuery);
