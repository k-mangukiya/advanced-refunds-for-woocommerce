<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'ARWC_Refund_Items_Handler' ) ) :

    class ARWC_Refund_Items_Handler {

        public $settings;

        /**
         * Constructor: Initialize hooks.
         */
        public function __construct() {
            $this->event_handler();
        }

        public function event_handler() {
            $this->settings = get_option('arwc_settings', []);
            
            // Add refund items AJAX handler
            add_action( 'wp_ajax_arwc_process_refund', [$this, 'process_refund'] );
            add_action( 'wp_ajax_nopriv_arwc_process_refund', [$this, 'process_refund'] );
        }

        public function process_refund() {

            if ( ! isset( $_POST['nonce'] ) || ! 
            wp_verify_nonce( 
                sanitize_text_field( wp_unslash( $_POST['nonce'] ) ),
                'arwc_nonce' 
                )
            ) :
                return;
            endif;

            $action_type   = isset($_POST['action_type']) ? sanitize_text_field( wp_unslash($_POST['action_type']) ) : 'refund';
            $order_id      = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
            $refund_id     = isset($_POST['refund_id']) ? absint($_POST['refund_id']) : 0;
            $refund_amount = isset($_POST['refund_amount']) ? floatval($_POST['refund_amount']) : 0;
            $restock       = isset($_POST['restock']) && $_POST['restock'] === 'yes'; 
            $items         = isset($_POST['items']) ?  sanitize_text_field( wp_unslash($_POST['items']) ) : [];
            $refund_tax    = isset($this->settings['refund_with_tax']) && $this->settings['refund_with_tax'] === 'yes';

            // If this is a coupon action, let the coupon handler process it
            if ( $action_type === 'coupon' ) :
                if ( class_exists( 'ARWC_Coupon_Handler' ) ) :
                    $coupon_handler = new ARWC_Coupon_Handler();
                    $coupon_handler->handle_coupon_offer();
                endif;
                return;
            endif;

            if ( ! is_array($items) ) :
                $items = json_decode($items, true);
            endif;
            
            $items  = is_array($items) ? $items : [];

            try {
                $order = wc_get_order($order_id);
                if (!$order) :
                    wp_send_json_error('Invalid order.');
                    wp_die();
                endif;

                $refund_items = ! empty( $items ) ? $items : ( get_post_meta($refund_id, 'arwc_refund_items', true) ?: [] );
                $line_items   = [];

                foreach ($refund_items as $item) :
                    $item_id = absint($item['item_id']);
                    $qty = absint($item['qty']);

                    if ($qty <=  0) :
                        continue;
                    endif;
                    
                    $order_item = $order->get_item($item_id);

                    if ($order_item) :
                        $per_item_total = $order_item->get_total() / max(1, $order_item->get_quantity());
                        $per_item_tax   = $refund_tax ? ($order_item->get_total_tax() / max(1, $order_item->get_quantity())) : 0;
                        
                        $line_items[$item_id] = [
                            'qty'          => $qty,
                            'refund_total' => $per_item_total * $qty,
                            'refund_tax'   => $refund_tax ? array_fill_keys(
                                array_keys($order_item->get_taxes()['total']),
                                $per_item_tax * $qty
                            ) : [],
                        ];
                    endif;
                endforeach;

                $calculated_amount = 0;
                foreach ( $line_items as $li ) :
                    $tax_amount = 0;
                    if ( $refund_tax && is_array( $li['refund_tax'] ) ) :
                        $tax_amount = array_sum( $li['refund_tax'] );
                    endif;
                    $calculated_amount += floatval( $li['refund_total'] ) + floatval( $tax_amount );
                endforeach;

                if ( $refund_amount > 0 && $refund_amount != $calculated_amount ) :
                    $total_amount = $refund_amount;
                else :
                    $total_amount = $calculated_amount;
                endif;

                $refund_args = array(
                    'amount'         => $total_amount,
                    'order_id'       => $order_id,
                    'line_items'     => $line_items,
                    'restock_items'  => $restock,
                );

                $refund = wc_create_refund( $refund_args );

                if (is_wp_error($refund)) :
                    wp_send_json_error($refund->get_error_message());
                endif;

                update_post_meta($refund_id, 'arwc_refund_amount', $total_amount);

                // Mark refund request status as refunded/approved persistently
                if ( $refund_id ) :
                    update_post_meta( $refund_id, 'arwc_order_status', 'approved' );
                    $current_post = get_post( $refund_id );
                    if ( $current_post && $current_post->post_status !== 'arwc-approved' ) :
                        wp_update_post( array(
                            'ID'          => $refund_id,
                            'post_status' => 'arwc-approved',
                        ) );
                    endif;
                endif;

                $success_message = esc_html__( 'Refund processed successfully.', 'advanced-refunds-for-woocommerce' );
                wp_send_json_success(['message' => $success_message]);

            } catch (Exception $e) {
                wp_send_json_error($e->getMessage());
            }
        }

    }

    new ARWC_Refund_Items_Handler();
endif;