<?php
use Automattic\WooCommerce\Utilities\FeaturesUtil;

if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'Arwc_Refund_Request_Admin_Email' ) ) :

	class Arwc_Refund_Request_Admin_Email extends WC_Email {

		protected $refund_id = 0;

		public function __construct() {

			$this->set_email_properties();
			$this->init_form_fields();

			// Trigger hook to send this email.
			add_action( 'arwc_refund_request_admin', [ $this, 'trigger' ], 10, 2 );

			parent::__construct();
			$this->email_type 	= 'html';

			$this->recipient 	= $this->get_option( 'recipient', get_option( 'admin_email' ) );
		}

		protected function set_email_properties() {
			$this->id             = 'arwc_refund_requested';
			$this->title          = esc_html__( 'ARWC: New refund request - email for admin', 'advanced-refunds-for-woocommerce' );
			$this->subject     	  = esc_html__( 'New refund request received', 'advanced-refunds-for-woocommerce' );
			$this->heading        = esc_html__( 'New Refund Request', 'advanced-refunds-for-woocommerce' );
			$this->description    = esc_html__( 'This email is sent to admin when a new refund request is submitted.', 'advanced-refunds-for-woocommerce' );
			$this->template_html  = 'emails/arwc-refund-request.php';
		}

		public function get_default_subject() {
			return esc_html__( 'New refund request received', 'advanced-refunds-for-woocommerce' );
		}

		public function get_default_heading() {
			return esc_html__( 'New Refund Request', 'advanced-refunds-for-woocommerce' );
		}

		public function get_default_email_body() {
			return __(
				'You have received the following Refund Request from <b>{customer_name}</b> for the Order {order_number}',
				'advanced-refunds-for-woocommerce'
			);
		}

		public function trigger( $order_id, $refund_id ) {

			if ( ! $this->is_enabled() ) return;
			$this->setup_locale();

			$this->object    	= wc_get_order( $order_id );
			$this->refund_id 	= $refund_id;
			$this->setup_placeholders();

			$this->send( 
				$this->get_recipient(), 
				$this->get_subject(), 
				$this->get_content(), 
				$this->get_headers(), 
				$this->get_attachments() 
			);

			$this->restore_locale();
		}

		/**
		 * Setup placeholders for the email body
		 */
		public function setup_placeholders() {
			$order_id      = $this->object ? $this->object->get_id() : 0;
			$customer_name = $this->object ? trim( $this->object->get_billing_first_name() . ' ' . $this->object->get_billing_last_name() ) : '';

			// Order view link for customer
			$order_url = '';
			if ( $this->object && method_exists( $this->object, 'get_view_order_url' ) ) :
				$order_url = $this->object->get_view_order_url();
			endif;
			$order_placeholder = $order_url
				? '<a href="' . esc_url( $order_url ) . '">#' . esc_html( $order_id ) . '</a>'
				: $order_id;

			// Refund view link via endpoint
			$settings = get_option( 'arwc_settings', [] );
			$view_refund_endpoint = ! empty( $settings['view_refund_endpoint'] )
				? sanitize_title( $settings['view_refund_endpoint'] )
				: 'view-refunds';

			$refund_url 		= home_url( '/my-account/' . $view_refund_endpoint . '/' . intval( $this->refund_id ) . '/' );
			$refund_placeholder = '<a href="' . esc_url( $refund_url ) . '">#' . esc_html( $this->refund_id ) . '</a>';

			$this->placeholders = array(
				'{customer_name}'  => $customer_name,
				'{refund_number}'  => $refund_placeholder,
				'{order_number}'   => $order_placeholder,
			);
		}

		public function get_content_html() {
			$order_id       = $this->object ? $this->object->get_id() : 0;
			$refund_post    = get_post( $this->refund_id );
			$refund_date    = $refund_post ? $refund_post->post_date : '';
			$email_body = $this->format_string( $this->get_option( 'email_body', $this->get_default_email_body() ) );

			return wc_get_template_html(
				$this->template_html,
				array(
					'email_heading'  => $this->get_heading(),
					'order'          => $this->object,
					'email'          => $this,
					'refund_id'      => $this->refund_id,
					'refund_date'    => $refund_date,
					'email_body'     => $email_body,
				),
				'advanced-refunds-for-woocommerce/',
				ARWC_TEMPLATE_PATH
			);
		}

		public function init_form_fields() {

			$this->form_fields = array(
				'enabled' => array(
					'title'   => __( 'Enable/Disable', 'advanced-refunds-for-woocommerce' ),
					'type'    => 'checkbox',
					'label'   => __( 'Enable this email notification', 'advanced-refunds-for-woocommerce' ),
					'default' => 'yes',
				),
				'recipient' => array(
					'title'       => esc_html__( 'Recipient(s)', 'advanced-refunds-for-woocommerce' ),
					'type'        => 'text',
					'description' => esc_html__( 'Enter recipients (comma separated) for this email. Defaults to admin email.', 'advanced-refunds-for-woocommerce' ),
					'placeholder' => get_option( 'admin_email' ),
					'default'     => '',
				),
			'subject'            => array(
					'title'       => __( 'Subject', 'advanced-refunds-for-woocommerce' ),
					'type'        => 'text',
					'description' => esc_html__( 'This controls the email subject line. Leave blank to use the default subject:', 'advanced-refunds-for-woocommerce' ) . sprintf( '<code>%s</code>', $this->subject ),
					'placeholder' => $this->get_default_subject(),
					'default'     => '',
				),
				'heading'            => array(
					'title'       => __( 'Email heading', 'advanced-refunds-for-woocommerce' ),
					'type'        => 'text',
					'description' => esc_html__( 'This controls the main heading in the email notification. Leave blank to use the default heading:', 'advanced-refunds-for-woocommerce' ) . sprintf( '<code>%s</code>', $this->heading ),
					'placeholder' => $this->get_default_heading(),
					'default'     => '',
				),
				'email_body' => array(
					'title'       => esc_html__( 'Email Body', 'advanced-refunds-for-woocommerce' ),
					'type'        => 'textarea',
					'description' => esc_html__( 'Defaults to', 'advanced-refunds-for-woocommerce' ) 
						. sprintf( '<code>%s</code>', $this->get_default_email_body() )
						. '<br>' . esc_html_x( 
							'You can use the following placeholders:',
							'Email body placeholder instructions', 
							'advanced-refunds-for-woocommerce' 
						)
						. '<code>{customer_name}, {order_number}</code>',
					'placeholder' => '',
					'default'     => '',
				),
			);
			if ( FeaturesUtil::feature_is_enabled( 'email_improvements' ) ) :
				$this->form_fields['cc']  = $this->get_cc_field();
				$this->form_fields['bcc'] = $this->get_bcc_field();
			endif;
		}
	}

endif;
