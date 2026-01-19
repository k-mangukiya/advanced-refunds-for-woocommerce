<?php
/**
 * @package Advanced_Refunds_For_WooCommerce
 * @version 1.0.0
 * @var array    $settings
 * @var WC_Order $order
 * @var string   $refund_reason
 * @var string   $refund_message
 * @var int      $user_id
 */

if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div class="panel-wrap woocommerce">
	<input name="post_title" type="hidden" value="Refund for Order #<?php echo esc_attr( $order_id ); ?>">
	<input name="post_status" type="hidden" value="completed">

	<div id="order_data" class="panel woocommerce-order-data">
		<h2 class="woocommerce-order-data__heading">
			<?php 
			// translators: %d is the refund request ID.
			echo esc_html( sprintf( esc_html__( 'Refund Request #%d details', 'advanced-refunds-for-woocommerce' ), intval( $post_id ) ) ); ?>
		</h2>

        <p class="woocommerce-order-data__meta order_number">
            <?php if ( $order ) : ?>
                <?php echo esc_html( $order->get_payment_method_title() ); ?>.
                <?php 
				// translators: %s is the order payment date or 'Not paid' if no payment date exists.
				echo sprintf( esc_html__( 'Paid on %s.', 'advanced-refunds-for-woocommerce' ),
                    $order->get_date_paid() ? esc_html( $order->get_date_paid()->date_i18n() ) : esc_html__( 'Not paid', 'advanced-refunds-for-woocommerce' )
                ); ?>
                <?php 
				// translators: %s is the customer's IP address.
				echo sprintf( esc_html__( 'Customer IP: %s', 'advanced-refunds-for-woocommerce' ), esc_html( $order->get_customer_ip_address() ) ); ?>
            <?php endif; ?>
        </p>

		<div class="order_data_column_container">
			<div class="order_data_column">
				<h3><?php esc_html_e( 'General', 'advanced-refunds-for-woocommerce' ); ?></h3>
				<p class="form-field form-field-wide">
					<label for="order_date"><?php esc_html_e( 'Date created:', 'advanced-refunds-for-woocommerce' ); ?></label>
					<input type="text" class="date-picker" name="order_date" maxlength="10" value="<?php echo esc_attr( $order_date ); ?>"> @
					<input type="number" class="hour" placeholder="h" name="order_date_hour" min="0" max="23" step="1" value="<?php echo esc_attr( $order_hour ); ?>"> :
					<input type="number" class="minute" placeholder="m" name="order_date_minute" min="0" max="59" step="1" value="<?php echo esc_attr( $order_min ); ?>">
					<input type="hidden" name="order_date_second" value="<?php echo esc_attr( $order_sec ); ?>">
				</p>

				<p class="form-field form-field-wide wc-order-status">
					<label for="arwc_order_status"><?php esc_html_e( 'Refund Status:', 'advanced-refunds-for-woocommerce' ); ?></label>
					<select id="arwc_order_status" name="arwc_order_status" class="wc-enhanced-select">
						<?php foreach ( $post_statuses as $status_slug => $status_label ) : ?>
							<option value="<?php echo esc_attr( $status_slug ); ?>" <?php selected( $post_status, $status_slug ); ?>>
								<?php echo esc_html( $status_label ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</p>
				
				<p class="form-field form-field-wide">
					<label><?php esc_html_e( 'Refund Type:', 'advanced-refunds-for-woocommerce' ); ?></label>
					<select name="arwc_refund_type" class="widefat">
						<option value=""><?php esc_html_e( 'Select a refund type', 'advanced-refunds-for-woocommerce' ); ?></option>
						<option value="full-refund" <?php selected( $refund_type, 'full-refund' ); ?>><?php esc_html_e( 'Full Refund', 'advanced-refunds-for-woocommerce' ); ?></option>
						<option value="partial-refund" <?php selected( $refund_type, 'partial-refund' ); ?>><?php esc_html_e( 'Partial Refund', 'advanced-refunds-for-woocommerce' ); ?></option>
					</select>
				</p>

				<p class="form-field form-field-wide">
					<label><?php esc_html_e( 'Refund Reason:', 'advanced-refunds-for-woocommerce' ); ?></label>
					<select name="arwc_refund_reason" class="widefat">
						<?php $reasons = ! empty( $settings['refund_reason'] ) ? explode( '|', $settings['refund_reason'] ) : [];
						foreach ( $reasons as $reason ) :
							$reason = trim( $reason ); ?>
							<option value="<?php echo esc_attr( $reason ); ?>" <?php selected( $refund_reason, $reason ); ?>>
								<?php echo esc_html( $reason ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</p>

				<p class="form-field form-field-wide">
					<label><?php esc_html_e( 'Refund Message:', 'advanced-refunds-for-woocommerce' ); ?></label>
					<textarea name="arwc_refund_message" rows="3" class="widefat"><?php echo esc_textarea( $refund_message ); ?></textarea>
				</p>

				<?php 
				if ( ! empty( $attachments ) && is_array( $attachments ) ) : ?>
				<p class="form-field form-field-wide">
					<label><?php esc_html_e( 'Attached Files:', 'advanced-refunds-for-woocommerce' ); ?></label>
					<div class="arwc-attachments">
						<?php foreach ( $attachments as $attachment ) : ?>
							<div class="arwc-attachment-item">
								<a href="<?php echo esc_url( $attachment['url'] ); ?>" target="_blank" class="arwc-attachment-link">
									<?php echo esc_html( $attachment['name'] ); ?>
								</a>
							</div>
						<?php endforeach; ?>
					</div>
				</p>
				<?php endif; ?>
			</div>

			<div class="order_data_column">
				<h3><?php esc_html_e( 'Billing', 'advanced-refunds-for-woocommerce' ); ?></h3>
				<?php echo wp_kses_post( $billing_address ); ?>
				<p><strong><?php esc_html_e( 'Email:', 'advanced-refunds-for-woocommerce' ); ?></strong> <a href="mailto:<?php echo esc_attr( $order->get_billing_email() ); ?>"><?php echo esc_html( $order->get_billing_email() ); ?></a></p>
				<p><strong><?php esc_html_e( 'Phone:', 'advanced-refunds-for-woocommerce' ); ?></strong> <a href="tel:<?php echo esc_attr( $order->get_billing_phone() ); ?>"><?php echo esc_html( $order->get_billing_phone() ); ?></a></p>
			</div>

			<div class="order_data_column">
				<h3><?php esc_html_e( 'Shipping', 'advanced-refunds-for-woocommerce' ); ?></h3>
				<?php echo $shipping_address ? wp_kses_post( $shipping_address ) : esc_html__( 'No shipping address set.', 'advanced-refunds-for-woocommerce' ); ?>
			</div>
		</div>
		<div class="clear"></div>
	</div>
</div>
