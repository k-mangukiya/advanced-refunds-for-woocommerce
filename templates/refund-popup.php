<?php
// Prevent direct access to this file.  
if ( ! defined( 'ABSPATH' ) ) exit; ?>

<?php
// If called in items-only mode (AJAX), render just the items section and return
if ( ! empty( $arwc_items ) && ! empty( $order ) ) : ?>
    <div class="arwc-form-group arwc-refund-amount" style="display: none;">
        <label for="refund_amount"><?php esc_html_e( 'Refund Amount', 'advanced-refunds-for-woocommerce' ); ?></label>
        <span class="arwc-refund-amount">
            <?php echo wp_kses_post( wc_price( isset( $order_total ) ? $order_total : 0 ) ); ?>
        </span>
    </div>

    <input type="hidden" id="arwc_refund_items" name="arwc_refund_items" value="">
    <input type="hidden" id="refund_amount" name="refund_amount" value="">

    <div class="arwc-form-group arwc-refund-items" style="display: none;">
        <table class="arwc-refund-items-table">
            <thead>
                <tr>
                    <th><?php esc_html_e( 'Select Items', 'advanced-refunds-for-woocommerce' ); ?></th>
                    <th><?php esc_html_e( 'Product', 'advanced-refunds-for-woocommerce' ); ?></th>
                    <th><?php esc_html_e( 'Quantity', 'advanced-refunds-for-woocommerce' ); ?></th>
                    <th><?php esc_html_e( 'Total', 'advanced-refunds-for-woocommerce' ); ?></th>
                    <th><?php esc_html_e( 'Refund Quantity', 'advanced-refunds-for-woocommerce' ); ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ( $order->get_items() as $item_id => $item ) : 
                    $product = $item->get_product();
                    $qty     = $item->get_quantity();
                    $total   = $order->get_line_total( $item, true );
                ?>
                <tr class="arwc-refund-item">
                    <td>
                        <input type="checkbox" 
                                class="arwc-refund-check"  
                                data-price="<?php echo esc_attr( $qty ? ( $total / $qty ) : 0 ); ?>"
                                data-item_id="<?php echo esc_attr( $item_id ); ?>"
                                data-product_id="<?php echo esc_attr( $product ? $product->get_id() : 0 ); ?>">
                    </td>
                    <td><?php echo esc_html( $product ? $product->get_name() : $item->get_name() ); ?></td>
                    <td><?php echo esc_html( $qty ); ?></td>
                    <td><?php echo wp_kses_post( wc_price( $total ) ); ?></td>
                    <td>
                        <input type="number" 
                            class="arwc-refund-qty" 
                            data-max="<?php echo esc_attr( $qty ); ?>" 
                            value="<?php echo esc_attr( $qty ); ?>">
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p class="arwc-refund-total">
            <strong><?php esc_html_e( 'Refund Amount: ', 'advanced-refunds-for-woocommerce' ); ?></strong>
            <span class="arwc-refund-total-amount"><?php echo wp_kses_post( wc_price(0) ); ?></span>
        </p>
    </div>
<?php return; endif; ?>

<div class="arwc-refund-form-loader" style="display: none;">]
    <div class="loader">
        <div class="circle"></div>
        <div class="circle"></div>
        <div class="circle"></div>
        <div class="circle"></div>
    </div>
</div>
<div id="arwc-refund-popup" style="display:none;">
    <div class="arwc-refund-popup-inner">
        <div class="arwc-refund-close" aria-label="Close popup">
            <svg xmlns="http://www.w3.org/2000/svg" width="10" height="10" viewBox="0 0 48 48" fill="none">
                <path d="m28.39 24 18.7-18.7A3.09 3.09 0 0 0 48 3.1a3 3 0 0 0-.91-2.19A3 3 0 0 0 44.9 0a3.09 3.09 0 0 0-2.2.91L24 19.61 5.3.91A3.09 3.09 0 0 0 3.1 0 3 3 0 0 0 .91.91 3 3 0 0 0 0 3.1a3.09 3.09 0 0 0 .91 2.2L19.61 24 .91 42.7A3.09 3.09 0 0 0 0 44.9a3 3 0 0 0 .91 2.19A3 3 0 0 0 3.1 48a3.09 3.09 0 0 0 2.2-.91L24 28.39l18.7 18.7a3.09 3.09 0 0 0 2.2.91 3.11 3.11 0 0 0 3.1-3.1 3.09 3.09 0 0 0-.91-2.2z" fill="#333"/>
            </svg>
        </div>

        <h2 class="arwc_form-title">
            <?php
            $title = isset( $settings['refund_form_title'] ) && $settings['refund_form_title'] !== ''
                ? $settings['refund_form_title']
                : esc_html__( 'Request Refund', 'advanced-refunds-for-woocommerce' );
            echo esc_html( $title );
            ?>
        </h2>
        
        <form id="arwc-refund-form">
            <input type="hidden" id="arwc_order_id" name="order_id" value="">
            
            <?php if ( isset( $settings['allow_partial'] ) && 'yes' === $settings['allow_partial'] ) : ?>
            
                <div class="arwc-form-group">
                    <label for="arwc_refund_type" class="arwc_label-title"><?php esc_html_e( 'Refund Type', 'advanced-refunds-for-woocommerce' ); ?></label>
                    <select id="arwc_refund_type" class="arwc_select-data" name="arwc_refund_type" required>
                        <option value=""><?php esc_html_e( 'Select a refund', 'advanced-refunds-for-woocommerce' ); ?></option>
                        <option value="full-refund"><?php esc_html_e( 'Full Refund', 'advanced-refunds-for-woocommerce' ); ?></option>
                        <option value="partial-refund"><?php esc_html_e( 'Partial Refund', 'advanced-refunds-for-woocommerce' ); ?></option>
                    </select>
                </div>

                <!-- Order items will be loaded here via AJAX -->
                <div class="arwc-popup-items"></div>
            <?php endif; ?>
            
            <div class="arwc-form-group">
                <label for="refund_reason" class="arwc_label-title"><?php esc_html_e( 'Reason for Refund', 'advanced-refunds-for-woocommerce' ); ?></label>
                <select name="refund_reason" class="arwc_select-data" required>
                    <option value=""><?php esc_html_e( 'Select a reason', 'advanced-refunds-for-woocommerce' ); ?></option>
                    <?php foreach ( $reasons as $reason ) : $reason = trim( $reason ); ?>
                        <option value="<?php echo esc_attr( $reason ); ?>"><?php echo esc_html( $reason ); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="arwc-form-group">
                <label for="refund_message" class="arwc_label-title"><?php esc_html_e( 'Additional Information', 'advanced-refunds-for-woocommerce' ); ?></label>
                <textarea id="refund_message" name="refund_message" class="arwc_text-message" rows="4" placeholder="<?php esc_attr_e( 'Please provide any additional information regarding your refund request.', 'advanced-refunds-for-woocommerce' ); ?>"></textarea>
            </div>
            <div class="arwc-form-group">
                <label for="refund_attachment" class="arwc_label-title"><?php esc_html_e( 'Attach a file (optional)', 'advanced-refunds-for-woocommerce' ); ?></label>
                <input type="file" id="refund_attachment" class="arwc_file-upload" name="refund_attachment" accept="" multiple>
                <small><?php esc_html_e( 'Maximum file size: 5MB', 'advanced-refunds-for-woocommerce' ); ?></small>
            </div>
            <div class="arwc-form-group arwc-submit-group">
                <button type="submit" class="arwc-submit-button"><?php echo esc_html( isset( $settings['submit_button'] ) && $settings['submit_button'] !== '' ? $settings['submit_button'] : esc_html__( 'Submit Request', 'advanced-refunds-for-woocommerce' ) ); ?></button>
            </div>
            <div class="arwc-refund-message"></div>
        </form>
    </div>
</div>