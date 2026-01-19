<?php
if ( ! defined( 'ABSPATH' ) ) exit;

do_action( 'woocommerce_email_header', $email_heading, $email );
?>

<?php if ( isset( $email_body ) && $email_body ) : ?>
<div style="margin: 20px 0; font-size: 16px; line-height: 1.6; color: #333;">
	<?php echo wp_kses_post( wpautop( wptexturize( $email_body ) ) ); ?>
</div>
<?php endif; ?>


<?php if ( $order && $order->get_items() ) : ?>
	
	<h2 style="margin:20px 0; font-size:16px;">
		<?php
		echo esc_html__( 'Refund Request', 'advanced-refunds-for-woocommerce' ) . ' ';
		if ( isset( $refund_id ) ) :
			$settings             = get_option( 'arwc_settings', [] );
			$view_refund_endpoint = ! empty( $settings['view_refund_endpoint'] )
				? sanitize_title( $settings['view_refund_endpoint'] )
				: 'view-refunds';
			$refund_url = home_url( '/my-account/' . $view_refund_endpoint . '/' . intval( $refund_id ) . '/' );
			echo sprintf(
				'<a href="%s">#%s</a>',
				esc_url( $refund_url ),
				esc_html( $refund_id )
			);
		else :
			echo '-';
		endif;
		if ( isset( $refund_date ) ) :
			echo ' (' . esc_html( date_i18n( wc_date_format(), strtotime( $refund_date ) ) ) . ')';
		endif;
		?>
	</h2>


<table cellspacing="0" cellpadding="6" style="width:100%; border:1px solid #e5e5e5; border-collapse:collapse; margin-bottom: 30px;">
    <thead>
        <tr>
            <th style="text-align:left; border:1px solid #e5e5e5; padding:8px;"><?php esc_html_e( 'Product', 'advanced-refunds-for-woocommerce' ); ?></th>
            <th style="text-align:center; border:1px solid #e5e5e5; padding:8px;"><?php esc_html_e( 'Quantity', 'advanced-refunds-for-woocommerce' ); ?></th>
            <th style="text-align:right; border:1px solid #e5e5e5; padding:8px;"><?php esc_html_e( 'Price', 'advanced-refunds-for-woocommerce' ); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ( $order->get_items() as $item_id => $item ) : 
            $product = $item->get_product();
            ?>
            <tr>
                <td style="border:1px solid #e5e5e5; padding:8px;"><?php echo esc_html( $item->get_name() ); ?></td>
                <td style="text-align:center; border:1px solid #e5e5e5; padding:8px;"><?php echo esc_html( $item->get_quantity() ); ?></td>
                <td style="text-align:right; border:1px solid #e5e5e5; padding:8px;"><?php echo wp_kses_post( wc_price( $item->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
    <tfoot>
        <tr>
            <th colspan="2" style="text-align:right; border:1px solid #e5e5e5; padding:8px;"><?php esc_html_e( 'Subtotal:', 'advanced-refunds-for-woocommerce' ); ?></th>
            <td style="text-align:right; border:1px solid #e5e5e5; padding:8px;"><?php echo wp_kses_post( wc_price( $order->get_subtotal(), array( 'currency' => $order->get_currency() ) ) ); ?></td>
        </tr>
        <tr>
            <th colspan="2" style="text-align:right; border:1px solid #e5e5e5; padding:8px;"><?php esc_html_e( 'Tax:', 'advanced-refunds-for-woocommerce' ); ?></th>
            <td style="text-align:right; border:1px solid #e5e5e5; padding:8px;"><?php echo wp_kses_post( wc_price( $order->get_total_tax(), array( 'currency' => $order->get_currency() ) ) ); ?></td>
        </tr>
        <tr>
            <th colspan="2" style="text-align:right; border:1px solid #e5e5e5; padding:8px;"><?php esc_html_e( 'Total:', 'advanced-refunds-for-woocommerce' ); ?></th>
            <td style="text-align:right; border:1px solid #e5e5e5; padding:8px;"><?php echo wp_kses_post( wc_price( $order->get_total(), array( 'currency' => $order->get_currency() ) ) ); ?></td>
        </tr>
    </tfoot>
</table>
<?php endif; 

// Customer details
if ( $order ) :
	do_action( 'woocommerce_email_customer_details', $order, true, false, $email );
endif;

do_action( 'woocommerce_email_footer', $email );

