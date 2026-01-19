<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'ARWC_Refund_Reject_Handler' ) ) :

    class ARWC_Refund_Reject_Handler {

        /**
         * Constructor: Initialize hooks.
         */
        public function __construct() {
            $this->event_handler();
        }

        public function event_handler() {

            // Add reject refund AJAX handler
            add_action( 'wp_ajax_arwc_reject_refund', [$this, 'reject_refund'] );
            add_action( 'wp_ajax_nopriv_arwc_reject_refund', [$this, 'reject_refund'] );
        }

        public function reject_refund() {

            if ( ! isset( $_POST['nonce'] ) || !
            wp_verify_nonce( 
                sanitize_text_field( wp_unslash( $_POST['nonce'] ) ),
                'arwc_nonce' 
                )
            ) :
                return;
            endif;

            $refund_id = isset($_POST['refund_id']) ? absint($_POST['refund_id']) : 0;
            $order_id  = isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;

            update_post_meta($refund_id, 'arwc_order_status', 'rejected');

            wp_update_post(array(
                'ID'          => $refund_id,
                'post_status' => 'arwc-rejected',
            ) );

            $order = wc_get_order($order_id);
            if ( $order ) :
                // Add an order note for admin
                $order->add_order_note(
                    esc_html__('Refund request rejected by admin.', 'advanced-refunds-for-woocommerce')
                );

                // Update order status to completed 
                if ( $order->get_status() !== 'completed' ) :
                    $order->update_status( 'completed' );
                endif;

                $refund_amount = get_post_meta($refund_id, 'arwc_refund_amount', true);
                $refund_reason = get_post_meta($refund_id, 'arwc_refund_reason', true);

                WC()->mailer();
                do_action( 'arwc_new_refund_rejected', $order_id, $refund_id );

            endif;
            
            wp_send_json_success(['message' => esc_html__('Refund request rejected successfully.', 'advanced-refunds-for-woocommerce')]);
        }

    }

    new ARWC_Refund_Reject_Handler();
endif;

