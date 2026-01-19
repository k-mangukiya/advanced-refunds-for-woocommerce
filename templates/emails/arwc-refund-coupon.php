<?php
if ( ! defined( 'ABSPATH' ) ) exit;

do_action( 'woocommerce_email_header', $email_heading, $email );

if ( isset( $email_body ) && $email_body ) : ?>
    
<div style="margin: 20px 0; font-size: 16px; line-height: 1.6; color: #333;">
	<?php echo wp_kses_post( wpautop( wptexturize( $email_body ) ) ); ?>
</div>

<?php endif; ?>

<div style="background-color: #f8f9fa; border: 2px solid #e9ecef; border-radius: 12px; padding: 25px; margin: 25px auto; text-align: center; max-width: 320px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); font-family: Arial, sans-serif;">
    <div style="margin-bottom: 15px;">
        <h3 style="margin: 0; font-size: 24px; font-weight: bold; color: #495057; letter-spacing: 1px; text-align: center;">
            <?php 
            if ( isset( $coupon_code ) && $coupon_code ) :
                echo esc_html( $coupon_code );
            endif;
            ?>
        </h3>
    </div>
    
    <?php 
    if ( $coupon_amount ) : 
    ?>
    <div style="margin-bottom: 10px;">
        <p style="margin: 0; font-size: 16px; color: #6c757d; font-weight: 500;">
            <?php 
            // translators: %s is the formatted coupon amount.
            echo sprintf( esc_html__( 'Value: %s', 'advanced-refunds-for-woocommerce' ), wp_kses_post( wc_price( $coupon_amount, array( 'currency' => $order->get_currency() ) ) ) ); ?>
        </p>
    </div>
    <?php endif; ?>
    
    <?php 
    if ( $coupon_id ) :
        $coupon_post = get_post( $coupon_id );
        if ( $coupon_post && $coupon_post->post_excerpt ) :
            $expiry_date = get_post_meta( $coupon_id, 'date_expires', true );
            if ( $expiry_date ) :
    ?>
    <div>
        <p style="margin: 0; font-size: 14px; color: #6c757d;">
            <?php
            // translators: %s is the coupon expiry date. 
            echo sprintf( esc_html__( 'Expire on: %s', 'advanced-refunds-for-woocommerce' ), esc_html( date_i18n( 'F j, Y', $expiry_date ) ) ); ?>
        </p>
    </div>
    <?php 
            endif;
        endif;
    endif; 
    ?>
</div>

<?php
if ( $order ) :
	do_action( 'woocommerce_email_customer_details', $order, true, false, $email );
endif;

do_action( 'woocommerce_email_footer', $email );

