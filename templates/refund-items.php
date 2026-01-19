<?php
if ( ! defined( 'ABSPATH' ) ) exit;
?>

<div class="arwc-refund-items-meta-box">
    <div class="arwc-refund-items-loader" style="display: none;"><span class="spinner is-active"></span></div>
    <table class="arwc-list-table widefat fixed striped">
        <thead>
            <tr>
                <th><?php esc_html_e('Item', 'advanced-refunds-for-woocommerce'); ?></th>
                <th><?php esc_html_e('Item Value', 'advanced-refunds-for-woocommerce'); ?></th>

                <?php if ($refund_tax): ?>
                <th><?php esc_html_e('Tax per item', 'advanced-refunds-for-woocommerce'); ?></th>
                <?php endif; ?>

                <th><?php esc_html_e('Qty', 'advanced-refunds-for-woocommerce'); ?></th>

                <?php if ($refund_tax): ?>
                <th><?php esc_html_e('Item Total', 'advanced-refunds-for-woocommerce'); ?></th>
                <th><?php esc_html_e('Tax Total', 'advanced-refunds-for-woocommerce'); ?></th>
                <?php endif; ?>

                <th><?php esc_html_e('Order Total', 'advanced-refunds-for-woocommerce'); ?></th>
                <th><?php esc_html_e('Qty to refund', 'advanced-refunds-for-woocommerce'); ?></th>
                <th><?php esc_html_e('Total to refund', 'advanced-refunds-for-woocommerce'); ?></th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $original_refund_amount = get_post_meta( $refund_id, 'arwc_refund_amount', true );
            $refund_amount          = $original_refund_amount;

            if ( !$refund_tax && $original_refund_amount && !empty($refund_items) ) :
                $total_tax = 0;
                foreach ( $refund_items as $item ) :
                    if ( $order_item = $order->get_item( $item['item_id'] ) ) :
                        $refund_qty = (float) $item['qty'];
                        $item_tax   = $order_item->get_total_tax() / max( 1, $order_item->get_quantity() );
                        $total_tax += $item_tax * $refund_qty;
                    endif;
                endforeach;
                $refund_amount = max( 0, $original_refund_amount - $total_tax );
            endif;


            if (!empty($refund_items)) : 
                foreach ($refund_items as $item) : 
                    $item_id     = $item['item_id'];
                    $order_item  = $order->get_item($item_id);
                    $item_name    = $order_item->get_name();
                    $item_value   = $order_item->get_total() / max(1, $order_item->get_quantity());
                    $tax_per_item = $order_item->get_total_tax() / max(1, $order_item->get_quantity());
                    $qty          = $order_item->get_quantity();
                    $item_total   = $order_item->get_total();
                    $tax_total    = $refund_tax ? $order_item->get_total_tax() : 0;
                    $order_total  = $refund_tax ? ($item_total + $tax_total) : $item_total;
                    $refund_qty   = $item['qty'];
                    $refund_total = $refund_tax ? (($item_value + $tax_per_item) * $refund_qty) : ($item_value * $refund_qty);
                    $rejected     = $refund_disabled;

                    if ( $rejected ) :
                        [$refund_qty, $refund_total, $refund_amount] = [0, 0, 0];
                    endif;
                    ?>
                    <tr class="arwc-refund-item">
                        <td><?php echo esc_html($item_name); ?></td>
                        <td><?php echo wp_kses_post( wc_price($item_value) ); ?></td>

                        <?php if ($refund_tax): ?>
                        <td><?php echo wp_kses_post( wc_price($tax_per_item) ); ?></td>
                        <?php endif; ?>

                        <td><?php echo esc_html($qty); ?></td>

                        <?php if ($refund_tax): ?>
                        <td><?php echo wp_kses_post( wc_price($item_total) ); ?></td>
                        <td><?php echo wp_kses_post( wc_price($tax_total) ); ?></td>
                        <?php endif; ?>
                        
                        <td><?php echo wp_kses_post( wc_price($order_total) ); ?></td>
                        <td>
                            <input type="number" 
                                name="arwc_refund_qty[<?php echo esc_attr($item_id); ?>]" 
                                value="<?php echo esc_attr($refund_qty); ?>" 
                                min="0" 
                                max="<?php echo esc_attr($refund_qty); ?>" 
                                class="arwc-refund-qty" 
                                data-item-id="<?php echo esc_attr($item_id); ?>" 
                                data-item-value="<?php echo esc_attr($item_value); ?>" 
                                data-tax-per-item="<?php echo esc_attr($tax_per_item); ?>" 
                                data-original-qty="<?php echo esc_attr($refund_qty); ?>" 
                                <?php echo $rejected ? 'disabled' : ''; ?> />
                        </td>
                        <td class="arwc-refund-total" data-item-id="<?php echo esc_attr($item_id); ?>">
                            <?php echo wp_kses_post( wc_price($refund_total) ); ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php else : ?>
                <tr>
                    <td colspan="<?php echo $refund_tax ? '9' : '7'; ?>"><?php esc_html_e('No refund items selected.', 'advanced-refunds-for-woocommerce'); ?></td>
                </tr>
            <?php endif; ?>
        </tbody>
        <tfoot>
            <tr>
                <th colspan="<?php echo $refund_tax ? '4' : '3'; ?>"><?php esc_html_e('Subtotal', 'advanced-refunds-for-woocommerce'); ?></th>
               
                <?php if ($refund_tax): ?>
                <td><?php echo wp_kses_post( wc_price($totals['subtotal']) ); ?></td>
                <td><?php echo wp_kses_post( wc_price($totals['tax']) ); ?></td>
                <?php endif; ?>
                
                <td>
                    <?php 
                    $original  = $refund_tax ? $totals['total'] : $totals['subtotal'];
                    $refunded  = (float) ( is_object($order) ? $order->get_total_refunded() : 0.0 );
                    $remaining = max(0, $original - $refunded);

                    echo $refunded > 0
                        ? '<del>' . wp_kses_post( wc_price($original) ) . '</del> ' . wp_kses_post( wc_price($remaining) )
                        : wp_kses_post( wc_price($original) );
                    ?>
                </td>

                <td></td>

                <td class="arwc-refund-amt">
                    <?php echo wp_kses_post( wc_price($refund_amount) ); ?>
                </td>
            </tr>
        </tfoot>
    </table>

    <div class="arwc-restock">
        <label>
            <input type="checkbox" id="arwc-restock-items" value="yes" checked/>
            <?php esc_html_e('Restock selected items?', 'advanced-refunds-for-woocommerce'); ?>
        </label>
    </div>

    <div class="arwc-custom-amount">
        <label>
            <?php esc_html_e('Use a custom refund amount ', 'advanced-refunds-for-woocommerce'); ?>
            <input type="number" id="arwc-custom-refund-amt" />
        </label>
    </div>

    <div class="arwc-refund-actions">

        <button class="button arwc-process-refund"
                data-order-id="<?php echo esc_attr( $order->get_id() ); ?>"
                data-refund-id="<?php echo esc_attr( $refund_id ); ?>" 
                data-refund-total="<?php echo esc_attr( $refund_amount ); ?>"
                <?php echo $refund_disabled ? 'disabled' : ''; ?>>
            <?php esc_html_e( 'Refund', 'advanced-refunds-for-woocommerce' ); ?>
            <span class="arwc-refund-amt"><?php echo wp_kses_post( wc_price( $refund_amount ) ); ?></span>
            <?php esc_html_e( 'manually', 'advanced-refunds-for-woocommerce' ); ?>
        </button>

        <?php if ( $method && isset( $available[$method] ) ) :
            $gateway = $available[$method];
            $title   = $gateway->title ?? $method;
            ?>
            <button class="button arwc-process-refund"
                    data-order-id="<?php echo esc_attr($order->get_id()); ?>"
                    data-refund-id="<?php echo esc_attr( $refund_id ); ?>" 
                    data-refund-total="<?php echo esc_attr($refund_amount); ?>"
                    <?php echo $refund_disabled ? 'disabled' : ''; ?>>
                <?php esc_html_e('Refund', 'advanced-refunds-for-woocommerce'); ?>
                <span class="arwc-refund-amt"><?php echo wp_kses_post( wc_price($refund_amount) ); ?></span>
                <?php 
                /* translators: %s payment gateway */
                echo esc_html( sprintf(esc_html__('via %s','advanced-refunds-for-woocommerce'), $title) ); ?>
            </button>
        <?php endif;

        // Offer coupon button
        ARWC_Coupon_Handler::render_offer_coupon_button( $order, $refund_id, $refund_amount ); ?>

        <button class="button arwc-reject-refund"
                data-order-id="<?php echo esc_attr( $order->get_id() ); ?>"
                data-refund-id="<?php echo esc_attr( $refund_id ); ?>" 
                <?php echo $refund_disabled ? 'disabled' : ''; ?>>
            <?php esc_html_e( 'Reject request', 'advanced-refunds-for-woocommerce' ); ?>
        </button>

    </div>
</div>
