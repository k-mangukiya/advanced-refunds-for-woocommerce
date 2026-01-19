<?php
// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) exit;

if (!class_exists('ARWC_Refund_Form_Handler')) :

	class ARWC_Refund_Form_Handler {

		 /**
         * Plugin settings.
         *
         * @var array
         */
		public $settings;
		/**
		 * Constructor.
		 */
		public function __construct() {
			$this->settings = get_option( 'arwc_settings', [] );

			// Add refund form AJAX handler
			add_action( 'wp_ajax_arwc_submit_refund_request', [$this, 'handle_refund_form_submission'] );
			add_action( 'wp_ajax_nopriv_arwc_submit_refund_request', [$this, 'handle_refund_form_submission'] );

			// Add refund popup AJAX handler
			add_action( 'wp_ajax_arwc_popup_order_items', [$this, 'handler_refund_popup_order_items'] );
			add_action( 'wp_ajax_nopriv_arwc_popup_order_items', [$this, 'handler_refund_popup_order_items'] );
		}
		
		/**
		 * Handle form submission.
		 */
		public function handle_refund_form_submission() {

			if ( ! isset( $_POST['nonce'] ) || ! 
                wp_verify_nonce( 
                    sanitize_text_field( wp_unslash( $_POST['nonce'] ) ),
                    'arwc_nonce' 
                )
            ) :
                return;
            endif;

			$order_id       = isset($_POST['order_id']) ? absint( wp_unslash($_POST['order_id']) ) : 0;
			$refund_reason  = isset($_POST['refund_reason']) ? sanitize_text_field( wp_unslash( $_POST['refund_reason']) ) : '';
			$refund_message = isset($_POST['refund_message']) ? sanitize_textarea_field( wp_unslash( $_POST['refund_message']) ) : '';
			$refund_type    = isset($_POST['arwc_refund_type']) ? sanitize_text_field( wp_unslash( $_POST['arwc_refund_type']) ) : '';
			$refund_items   = isset($_POST['arwc_refund_items']) ? json_decode(sanitize_text_field(wp_unslash($_POST['arwc_refund_items'])), true) : [];
			$refund_amount  = isset($_POST['refund_amount']) ? floatval( wp_unslash( $_POST['refund_amount']) ) : 0;
			$auto_refund 	= isset($this->settings['auto_refund']) && $this->settings['auto_refund'] === 'yes';
			$restock_items 	= isset($this->settings['restock_items']) && $this->settings['restock_items'] === 'yes';
			$order 			= wc_get_order($order_id);
			$payment_method = $order ? $order->get_payment_method() : '';

			// Handle file uploads
			$upload 		= new ARWC_File_Uploader();
			$uploaded_files = $upload->handle_file_uploads();

			if (empty($refund_type) || $refund_type === 'full-refund') :
				$refund_type   = 'full-refund';
				$refund_items  = [];
				$refund_amount = $order->get_total();
				
				// Build refund items using discounted line totals
				foreach ($order->get_items() as $item_id => $item) :
					$qty         = $item->get_quantity();
					$total_tax   = $order->get_line_total( $item, false );
					$price_tax   = $qty > 0 ? $total_tax / $qty : 0.0;
					$refund_items[] = [
						'item_id' => $item_id,
						'qty'     => $qty,
						'price'   => $price_tax,
					];
				endforeach;
			endif;

			// Prepare line items for refund
			foreach ( $refund_items as $item ) :
				$item_id 	= isset($item['item_id']) ? absint($item['item_id']) : 0; 
				$qty 		= isset($item['qty']) ? absint($item['qty']) : 0; 

				$items[$item_id] = array(
					'qty'          => $qty,
				);
			endforeach;

			// Decide auto-approval
			if ( class_exists( 'ARWC_Auto_Refund' ) ) :
				$auto_refund 	= ARWC_Auto_Refund::should_auto_approve( $this->settings, $payment_method );
				$refund_amount 	= ARWC_Auto_Refund::calculate_refund_amount( $order, $this->settings, $auto_refund, $refund_type, $refund_amount );
			else :
				$auto_refund = false;
			endif;
			
			// Create Refund Request CPT entry
			$post_id = wp_insert_post([
				'post_type'   => 'arwc_refund',
				// translators: %d is the order ID.
				'post_title'  => sprintf(esc_html__('Refund Request for Order #%d', 'advanced-refunds-for-woocommerce'), $order_id),
				'post_status' => $auto_refund ? 'arwc-approved' : 'arwc-new',
				'meta_input'  => [
					'arwc_order_id'      => $order_id,
					'arwc_refund_reason' => $refund_reason,
					'arwc_refund_message'=> $refund_message,
					'arwc_refund_type'   => $refund_type,
					'arwc_user_id'       => get_current_user_id(),
					'arwc_order_status'  => $auto_refund ? 'approved' : 'new',
					'arwc_refund_items'  => $refund_items,
					'arwc_refund_amount' => $refund_amount,
					'arwc_attachments'   => $uploaded_files,
				],
			]);

			if ($auto_refund) :
				if ( class_exists('ARWC_Auto_Refund') ) :
					$refund = ARWC_Auto_Refund::process_refund( $order_id, $refund_amount, $refund_reason, $restock_items, $items );
				endif;
			endif;

			WC()->mailer();
			do_action( 'arwc_refund_request_admin', $order_id, $post_id );
			do_action( 'arwc_new_refund_user', $order_id, $post_id );

			// Get dynamic success message from settings
			$success_message = isset($this->settings['success_message']) && !empty($this->settings['success_message']) 
				? $this->settings['success_message'] 
				: esc_html__('Refund request submitted successfully.', 'advanced-refunds-for-woocommerce');
			
			wp_send_json_success(['message' => $success_message]);
		}

		/**
		 * Load order items for refund popup.
		 */
		public function handler_refund_popup_order_items() {
			// Verify nonce for security.
			if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'arwc_nonce')) :
				wp_send_json_error(['message' => esc_html__('Invalid security token.', 'advanced-refunds-for-woocommerce')]);
			endif;

			$order_id 	= isset($_POST['order_id']) ? absint($_POST['order_id']) : 0;
			
			if (!$order_id) :
				wp_send_json_error(['message' => esc_html__('Invalid order ID.', 'advanced-refunds-for-woocommerce')]);
			endif;

			$order 		 = wc_get_order($order_id);
			$order_total = $order->get_total();

			// Load the refund items template
			ob_start();
			wc_get_template(
				'refund-popup.php',
				[
					'order' 		=> $order,
					'order_total' 	=> $order_total,
					'arwc_items'    => true,
				],
				'advanced-refunds-for-woocommerce/',
				ARWC_TEMPLATE_PATH
			);
			$popup_html = ob_get_clean();

			wp_send_json_success([
				'html' 		  => $popup_html,
				'order_total' => $order_total
			]);
		}
		
	}

	new ARWC_Refund_Form_Handler();

endif;