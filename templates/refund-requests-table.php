<?php
// Prevent direct access to the file.
if ( ! defined( 'ABSPATH' ) ) exit;

if ( empty( $refund_requests ) ) :
    $settings = get_option( 'arwc_settings', [] );
    $empty_msg = ! empty( $settings['no_refund_requests_message'] )
        ? $settings['no_refund_requests_message']
        : esc_html__( 'You have not submitted any refund requests yet.', 'advanced-refunds-for-woocommerce' );
    echo '<p>' . esc_html( $empty_msg ) . '</p>';
    return;
endif; 

?>

<table class="shop_table shop_table_responsive my_account_orders">
	<thead>
		<tr>
			<th><?php esc_html_e( 'Refund ID', 'advanced-refunds-for-woocommerce' ); ?></th>
			<th><?php esc_html_e( 'Order ID', 'advanced-refunds-for-woocommerce' ); ?></th>
			<th><?php esc_html_e( 'Date', 'advanced-refunds-for-woocommerce' ); ?></th>
			<th><?php esc_html_e( 'Status', 'advanced-refunds-for-woocommerce' ); ?></th>
			<th><?php esc_html_e( 'Amount', 'advanced-refunds-for-woocommerce' ); ?></th>
			<th><?php esc_html_e( 'Actions', 'advanced-refunds-for-woocommerce' ); ?></th>
		</tr>
	</thead>
	<tbody>
	<?php foreach ( $refund_requests as $refund_post ) :
		$refund_id     	= $refund_post->ID;
		$order_id      	= get_post_meta( $refund_id, 'arwc_order_id', true );
		$refund_status  = get_post_meta( $refund_id, 'arwc_order_status', true );
		$refund_amount  = get_post_meta( $refund_id, 'arwc_refund_amount', true );
		$label = isset($post_statuses[$refund_status]) 
			? $post_statuses[$refund_status] 
			: ucfirst(str_replace('-', ' ', $refund_status));

		$date          	= get_the_date( wc_date_format(), $refund_post );
		$order_url 		= wc_get_endpoint_url( 'view-order', $order_id, wc_get_page_permalink( 'myaccount' ) );
		$order 			= wc_get_order( $order_id );
		$refund_url 	= ! empty( $settings['view_refund_endpoint'] )
						? wc_get_endpoint_url( $settings['view_refund_endpoint'], $refund_id, wc_get_page_permalink( 'myaccount' ) )
						: ''; ?>
		<tr>
			<td><a href="<?php echo esc_url( $refund_url ); ?>">#<?php echo esc_html( $refund_id ); ?> </a></td>
			<td><a href="<?php echo esc_url( $order_url ); ?>">#<?php echo esc_html( $order_id ); ?></td>
			<td><?php echo esc_html( $date ); ?></td>
			<td><?php echo esc_html( $label ); ?></td>

			<td>
				<?php
				$refunded = 0;
				if ( $order ) :
					$refunded = $order->get_total_refunded(); 
				endif;

				if ( $refund_status === 'approved' && $refunded > 0 ) :
					echo wp_kses_post( wc_price( $refunded ) );
				else :
					echo ( $refund_amount !== '' && $refund_amount > 0 )
						? wp_kses_post( wc_price( $refund_amount ) )
						: ( $order ? wp_kses_post( $order->get_formatted_order_total() ) : '' );
				endif;
				?>
			</td>

			<td>
				<?php if ( $refund_url ) : ?>
					<a class="button" href="<?php echo esc_url( $refund_url ); ?>">
						<?php esc_html_e( 'View', 'advanced-refunds-for-woocommerce' ); ?>
					</a>
				<?php endif; ?>
			</td>
		</tr>
	<?php endforeach; ?>
	</tbody>
</table>