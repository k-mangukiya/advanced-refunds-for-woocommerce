<?php
/**
 * Offer Coupon Button Template
 *
 * @var WC_Order $order
 * @var int      $order_id
 * @var string   $button_text
 * @var float    $refund_amount
 */

if ( ! defined( 'ABSPATH' ) ) exit;
?>

<button type="button"
	class="button button-primary arwc-offer-coupon"
	data-order-id="<?php echo esc_attr( $order_id ); ?>"
	data-refund-total="<?php echo esc_attr($refund_amount); ?>"
	data-refund-id="<?php echo esc_attr($refund_id); ?>"
	<?php echo $refund_disabled ? 'disabled' : ''; ?>>
	<?php echo wp_kses_post( $button_text ); ?>
</button>
