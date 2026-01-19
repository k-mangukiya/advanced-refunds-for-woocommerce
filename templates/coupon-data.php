<?php
/**
 * Coupon Sidebar Table Template
 *
 * @package Advanced_Refunds_For_WooCommerce
 */

if ( ! defined( 'ABSPATH' ) ) exit;

?>
<table class="widefat striped arwc-coupon-data">
	<tbody>
		<tr>
			<td><strong><?php esc_html_e( 'Coupon Name', 'advanced-refunds-for-woocommerce' ); ?></strong></td>
			<td>
				<?php if ( ! empty( $coupon_link ) ) : ?>
					<a href="<?php echo esc_url( $coupon_link ); ?>">
						<?php echo esc_html( $coupon_code ); ?>
					</a>
				<?php else : ?>
					<?php echo esc_html( $coupon_code ); ?>
				<?php endif; ?>
			</td>
		</tr>
		<tr>
			<td><strong><?php esc_html_e( 'Coupon Amount', 'advanced-refunds-for-woocommerce' ); ?></strong></td>
			<td>
				<?php echo wp_kses_post( wc_price( $coupon_price ) ); ?>
			</td>
		</tr>
	</tbody>
</table>
