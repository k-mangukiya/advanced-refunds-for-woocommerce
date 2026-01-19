<?php
if ( ! defined( 'ABSPATH' ) ) exit;

do_action( 'woocommerce_email_header', $email_heading, $email );
?>

<p>
	<?php echo wp_kses_post( isset( $email_body ) ? wpautop( $email_body ) : '' ); ?>
</p>

<?php do_action( 'woocommerce_email_footer', $email ); 
