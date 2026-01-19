<?php
// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'ARWC_Coupon_Handler' ) ) :

	/**
	 * Class ARWC_Coupon_Handler
	 * Handles offering coupons via the refund screen in WooCommerce Admin.
	 */
	class ARWC_Coupon_Handler {
		
		public $settings;

		public function __construct() {
			$this->settings = get_option( 'arwc_settings', [] );
		}
		
		/**
		 * Render the "Offer Coupon" button.
		 */
		public static function render_offer_coupon_button( $order, $refund_post_id, $refund_amount ) {
			if ( ! $order || ! $order->get_total() ) return;

			$order_id = is_object( $order ) ? $order->get_id() : absint( $order );

			$button_text = sprintf(
				esc_html( 'Offer a coupon for %s', 'advanced-refunds-for-woocommerce' ),
				// wc_price( $refund_amount, [ 'currency' => $order->get_currency() ] )
				'<span class="arwc-refund-amt">' . wc_price( $refund_amount, [ 'currency' => $order->get_currency() ] ) . '</span>'
			);

			$refund_status   = $refund_post_id ? get_post_meta($refund_post_id, 'arwc_order_status', true) : '';
			$has_coupon      = $refund_post_id ? get_post_meta($refund_post_id, 'arwc_coupon_code', true) : false;
			$refund_disabled = $refund_status === 'rejected' || $has_coupon || ( is_object($order) && count($order->get_refunds()) > 0 );

			wc_get_template(
				'offer-coupon.php',
				array(
					'order'       	 => $order,
					'refund_id'   	 => $refund_post_id,
					'order_id'   	 => $order_id,
					'refund_amount'  => $refund_amount,
					'button_text' 	 => $button_text,
					'refund_disabled'=> $refund_disabled,
				),
				'advanced-refunds-for-woocommerce/',
				ARWC_TEMPLATE_PATH
			);
		}

		public function handle_coupon_offer() {

			if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), 'arwc_nonce')) :
				wp_send_json_error(['message' => esc_html__('Invalid security token.', 'advanced-refunds-for-woocommerce')]);
			endif;

			$order_id 		= absint(isset($_POST['order_id']) ? $_POST['order_id'] : 0);
			$refund_amount 	= floatval(isset($_POST['refund_amount']) ? $_POST['refund_amount'] : 0);
			$refund_post_id = absint(isset($_POST['refund_id']) ? $_POST['refund_id'] : 0);
			$order          = wc_get_order( $order_id );
			$length 		= ! empty( $this->settings['coupon_length'] ) ? max( 1, absint( $this->settings['coupon_length'] ) ) : 10;
			$type 			= isset( $this->settings['coupon_type'] ) ? $this->settings['coupon_type'] : 'alphanumeric';

			$prefix			= isset($this->settings['coupon_prefix']) ? (string) $this->settings['coupon_prefix'] : '';
			$suffix			= isset($this->settings['coupon_suffix']) ? (string) $this->settings['coupon_suffix'] : '';

			// Ensure total length includes prefix and suffix
			$random_length = $length - strlen($prefix) - strlen($suffix);
			$random_length = $random_length < 1 ? 1 : $random_length;

			// Generate code based on type
			$allowed 	= $type === 'numeric' ? '0123456789' : 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
			$random 	= '';
			for ($i = 0; $i < $random_length; $i++) :
				$random .= $allowed[wp_rand(0, strlen($allowed) - 1)];
			endfor;

			$coupon_code = $prefix . $random . $suffix;

			$coupon = new WC_Coupon();
			$coupon->set_code( $coupon_code );
			$coupon->set_amount( $refund_amount );
			$coupon->set_description( 'Refund offer for order #' . $order_id );
			$coupon->set_discount_type( 'fixed_cart' );
			$coupon->set_usage_limit( 1 );
			$coupon->set_usage_limit_per_user( 1 );

			if ( ! empty( $this->settings['coupon_expiry_days'] ) ) :
				$expiry = strtotime( '+' . absint( $this->settings['coupon_expiry_days'] ) . ' days' );
				$coupon->set_date_expires( $expiry );
			endif;

			$coupon_id = $coupon->save();

			if ( $coupon_id ) :
				// Determine refund post to update
				$target_refund_post_id = 0;
				if ( $refund_post_id ) :
					$target_refund_post_id = $refund_post_id;
				else :
					$refund_posts = get_posts(array(
						'post_type'   => 'arwc_refund',
						'meta_key'    => 'arwc_order_id',
						'meta_value'  => $order_id,
						'fields'      => 'ids',
						'numberposts' => 1,
					) );

					if ( ! empty( $refund_posts ) ) :
						$target_refund_post_id = $refund_posts[0];
					endif;

				endif;

				if ( $target_refund_post_id ) :
					update_post_meta( $target_refund_post_id, 'arwc_coupon_code', $coupon_code );
					update_post_meta( $target_refund_post_id, 'arwc_coupon_amount', floatval( $refund_amount ) );
					update_post_meta( $target_refund_post_id, 'arwc_coupon_id', (int) $coupon_id );
					update_post_meta( $target_refund_post_id, 'arwc_order_status', 'coupon-offered' );

					$current_post = get_post( $target_refund_post_id );
					if ( $current_post && $current_post->post_status !== 'arwc-coupon-offered' ) :
						wp_update_post( array(
							'ID'          => $target_refund_post_id,
							'post_status' => 'arwc-coupon-offered',
						) );
					endif;
				endif;

				// Trigger WooCommerce email to customer
				WC()->mailer();
				do_action( 'arwc_send_coupon_user', $order_id, $target_refund_post_id );

				wp_send_json_success([
					'id'   		=> $coupon_id,
					'code' 		=> $coupon_code,
					'message' 	=> esc_html__( 'Coupon has been created successfully.', 'advanced-refunds-for-woocommerce' ),
				]);
			endif;

			wp_send_json_error( esc_html__( 'Could not create coupon.', 'advanced-refunds-for-woocommerce' ) );
		}
	}

	new ARWC_Coupon_Handler();

endif; 