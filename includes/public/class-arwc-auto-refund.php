<?php
// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'ARWC_Auto_Refund' ) ) :

	class ARWC_Auto_Refund {

		/**
		 *
		 * @param array  $settings       
		 * @param string $payment_method 
		 * @return bool
		 */
		public static function should_auto_approve( $settings, $payment_method ) {
			$auto_setting_enabled = ! empty( $settings['auto_refund'] ) && $settings['auto_refund'] === 'yes';
			if ( ! $auto_setting_enabled ) :
				return false;
			endif;

			$include_tax 			= ! empty( $settings['refund_with_tax'] ) && $settings['refund_with_tax'] === 'yes';
			$unsupported_methods 	= array( 'cod', 'bacs', 'cheque' );
			$method_key 			= is_string( $payment_method ) ? strtolower( $payment_method ) : '';

			if ( ! $include_tax ) :
				return $method_key && ! in_array( $method_key, $unsupported_methods, true );
			endif;

			return $method_key && ! in_array( $method_key, $unsupported_methods, true );
		}

		/**
		 *
		 * @param WC_Order $order
		 * @param array    $settings
		 * @param bool     $auto_approved
		 * @param string   $refund_type
		 * @param float    $original_amount
		 * @return float
		 */
		public static function calculate_refund_amount( $order, $settings, $auto_approved, $refund_type = 'full-refund', $original_amount = 0.0 ) {
			if ( ! $order ) :
				return 0.0;
			endif;
			
			$include_tax = ! empty( $settings['refund_with_tax'] ) && $settings['refund_with_tax'] === 'yes';
			
			if ( $auto_approved && ! $include_tax ) :
				if ( $refund_type === 'full-refund' ) :
					return max( 0.0, $order->get_total() - (float) $order->get_total_tax() );
				else :
					return self::calculate_partial_refund_without_tax( $order, $original_amount );
				endif;
			endif;
			
			return $refund_type === 'full-refund' ? (float) $order->get_total() : (float) $original_amount;
		}

		/**
		 *
		 * @param WC_Order $order
		 * @param float    $original_amount
		 * @return float
		 */
		private static function calculate_partial_refund_without_tax( $order, $original_amount ) {
			$exclude_tax_amt = $order->get_total() - $order->get_total_tax();
			$include_tax_amt = $order->get_total();
			
			if ( $include_tax_amt <= 0 ) :
				return 0.0;
			endif;
			
			$proportional_amount = ( $original_amount / $include_tax_amt ) * $exclude_tax_amt;
			return max( 0.0, $proportional_amount );
		}

		/**
		 *
		 * @param int    $order_id
		 * @param float  $amount
		 * @param string $reason
		 * @param bool   $restock_items
		 * @param array  $line_items
		 */
		public static function process_refund( $order_id, $amount, $reason, $restock_items, $line_items ) {
			$refund_args = array(
				'amount'        => $amount,
				'reason'        => $reason,
				'order_id'      => $order_id,
				'restock_items' => $restock_items,
				'line_items'    => is_array( $line_items ) ? $line_items : array(),
			);

			return wc_create_refund( $refund_args );
		}
	}

endif;


