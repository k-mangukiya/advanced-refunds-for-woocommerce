<?php
// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'ARWC_Emails' ) ) :

	class ARWC_Emails {

		public function __construct() {
			add_filter( 'woocommerce_email_classes', [ $this, 'register_emails' ] );
		}

		public function register_emails( $emails ) {
			// Require email classes
			require_once ARWC_PATH . 'includes/emails/class-arwc-refund-request-admin-email.php';
			require_once ARWC_PATH . 'includes/emails/class-arwc-refund-rejected-user-email.php';
			require_once ARWC_PATH . 'includes/emails/class-arwc-refund-coupon-user-email.php';  
			require_once ARWC_PATH . 'includes/emails/class-arwc-refund-request-user-email.php';
			require_once ARWC_PATH . 'includes/emails/class-arwc-refund-conversation-user-email.php';
			require_once ARWC_PATH . 'includes/emails/class-arwc-refund-conversation-admin-email.php';

			$emails['Arwc_Refund_Request_Admin_Email']  	= new Arwc_Refund_Request_Admin_Email();
			$emails['Arwc_Refund_Rejected_User_Email']  	= new Arwc_Refund_Rejected_User_Email();
			$emails['ARWC_Refund_Coupon_User_Email']    	= new ARWC_Refund_Coupon_User_Email(); 
			$emails['ARWC_Refund_Request_User_email']  		= new ARWC_Refund_Request_User_email();
			$emails['ARWC_Refund_Conversation_User_Email']  = new ARWC_Refund_Conversation_User_Email();
			$emails['ARWC_Refund_Conversation_Admin_Email'] = new ARWC_Refund_Conversation_Admin_Email();

			return $emails;
		}
	}

	new ARWC_Emails();

endif;


