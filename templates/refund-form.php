<?php
// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

?>

<h2 class="arwc_form-title">
    <?php
    $title = isset( $settings['refund_form_title'] ) && $settings['refund_form_title'] !== ''
        ? $settings['refund_form_title']
        : esc_html__( 'Request Refund', 'advanced-refunds-for-woocommerce' );
    echo esc_html( $title );
    ?>
</h2>

<div class="arwc-refund-form-loader" style="display: none;">
    <div class="loader">
        <div class="circle"></div>
        <div class="circle"></div>
        <div class="circle"></div>
        <div class="circle"></div>
    </div>
</div>
<form id="arwc-refund-form">
    <input type="hidden" id="arwc_order_id" name="order_id" value="<?php echo esc_attr($order_id); ?>">

    <?php if (isset($settings['allow_partial']) && 'yes' === $settings['allow_partial']) : ?>
        <div class="arwc-form-group">
            <label for="arwc_refund_type" class="arwc_label-title"><?php esc_html_e('Refund Type', 'advanced-refunds-for-woocommerce'); ?></label>
            <select id="arwc_refund_type" name="arwc_refund_type" class="arwc_select-data" required>
                <option value=""><?php esc_html_e('Select a refund', 'advanced-refunds-for-woocommerce'); ?></option>
                <option value="full-refund"><?php esc_html_e('Full Refund', 'advanced-refunds-for-woocommerce'); ?></option>
                <option value="partial-refund"><?php esc_html_e('Partial Refund', 'advanced-refunds-for-woocommerce'); ?></option>
            </select>
        </div>

        <div class="arwc-form-group arwc-refund-amount">
            <label for="refund_amount"><?php esc_html_e('Refund Amount', 'advanced-refunds-for-woocommerce'); ?></label>
            <span class="arwc-refund-amount">
                <?php echo wp_kses_post( wc_price($order_total) ); ?>
            </span>
        </div>

        <input type="hidden" id="arwc_refund_items" name="arwc_refund_items" value="">
        <input type="hidden" id="refund_amount" name="refund_amount" value="">

        <div class="arwc-form-group arwc-refund-items">
            <table class="arwc-refund-items-table">
                <thead>
                    <tr>
                        <th><?php esc_html_e('Select Items', 'advanced-refunds-for-woocommerce'); ?></th>
                        <th><?php esc_html_e('Product', 'advanced-refunds-for-woocommerce'); ?></th>
                        <th><?php esc_html_e('Quantity', 'advanced-refunds-for-woocommerce'); ?></th>
                        <th><?php esc_html_e('Total', 'advanced-refunds-for-woocommerce'); ?></th>
                        <th><?php esc_html_e('Refund Quantity', 'advanced-refunds-for-woocommerce'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order->get_items() as $item_id => $item) :
                        $product = $item->get_product();
                        $qty     = $item->get_quantity();
                        $total   = $order->get_line_total($item, true);
                    ?>
                        <tr class="arwc-refund-item">
                            <td>
                                <input type="checkbox"
                                    class="arwc-refund-check"
                                    data-price="<?php echo esc_attr($total / $qty); ?>"
                                    data-item_id="<?php echo esc_attr($item_id); ?>"
                                    data-product_id="<?php echo esc_attr($product ? $product->get_id() : 0); ?>">
                            </td>
                            <td><?php echo esc_html($product ? $product->get_name() : $item->get_name()); ?></td>
                            <td><?php echo esc_html($qty); ?></td>
                            <td><?php echo wp_kses_post( wc_price($total) ); ?></td>
                            <td>
                                <input type="number"
                                    class="arwc-refund-qty"
                                    data-max="<?php echo esc_attr( $qty ); ?>" 
                                    value="<?php echo esc_attr($qty); ?>">
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <p class="arwc-refund-total">
                <strong><?php esc_html_e('Refund Amount: ', 'advanced-refunds-for-woocommerce'); ?></strong>
                <span class="arwc-refund-total-amount"><?php echo wp_kses_post( wc_price(0) ); ?></span>
            </p>
        </div>

    <?php endif; ?>
    <div class="arwc-form-group">
        <label for="refund_reason" class="arwc_label-title"><?php esc_html_e('Reason for Refund', 'advanced-refunds-for-woocommerce'); ?></label>
        <select name="refund_reason" class="arwc_select-data" required>
            <option value=""><?php esc_html_e('Select a reason', 'advanced-refunds-for-woocommerce'); ?></option>
            <?php foreach ($reasons as $reason) : $reason = trim($reason); ?>
                <option value="<?php echo esc_attr($reason); ?>"><?php echo esc_html($reason); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="arwc-form-group">
        <label for="refund_message" class="arwc_label-title"><?php esc_html_e('Additional Information', 'advanced-refunds-for-woocommerce'); ?></label>
        <textarea id="refund_message" class="arwc_text-message" name="refund_message" rows="4" placeholder="<?php esc_attr_e('Please provide any additional information regarding your refund request.', 'advanced-refunds-for-woocommerce'); ?>"></textarea>
    </div>
    <div class="arwc-form-group">
        <label for="refund_attachment" class="arwc_label-title"><?php esc_html_e('Attach a file (optional)', 'advanced-refunds-for-woocommerce'); ?></label>
        <input type="file" id="refund_attachment" class="arwc_file-upload" name="refund_attachment" accept="" multiple>
        <small><?php esc_html_e('Maximum file size: 5MB', 'advanced-refunds-for-woocommerce'); ?></small>
    </div>
    <div class="arwc-form-group arwc-submit-group">
        <button type="submit" class="arwc-submit-button">
            <?php 
                echo esc_html(isset($settings['submit_button']) && $settings['submit_button'] !== '' ? $settings['submit_button'] : esc_html__('Submit Request', 'advanced-refunds-for-woocommerce'));
            ?>
        </button>
    </div>

    <div class="arwc-refund-message"></div>

</form>