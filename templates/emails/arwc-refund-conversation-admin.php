<?php
if ( ! defined( 'ABSPATH' ) ) exit;

do_action( 'woocommerce_email_header', $email_heading, $email );
?>

<p>
	<?php echo wp_kses_post( isset( $email_body ) ? wpautop( $email_body ) : '' ); ?>
</p>

<div style="background:#f3f3f3; border:1px solid #e5e5e5; padding:25px;margin:0 0 16px; border-radius:3px; max-width: 400px; margin-left: 10%;">
	<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
		<strong style="background:#2ea3f2; color:#fff; padding:5px 5px; border-radius:2px; display:inline-block; font-size: 16px;">
			<?php echo esc_html( isset( $sender_label ) ? $sender_label : '' ); ?>
		</strong>
		<span style="color:#666; font-size:12px; margin-left: 150px;">
			<?php echo esc_html( isset( $sent_at ) ? $sent_at : '' ); ?>
		</span>
	</div>
	<div style="color:#333; margin-top: 30px; font-size: 14px;">
		<?php echo wp_kses_post( nl2br( isset( $conversation_message ) ? $conversation_message : '' ) ); ?>
	</div>
</div>

<?php do_action( 'woocommerce_email_footer', $email ); ?>
