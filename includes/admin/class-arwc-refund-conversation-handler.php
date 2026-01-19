<?php
// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Refund Conversation Handler
 *
 * @package Advanced_Refunds_For_WooCommerce
 */
if ( ! class_exists( 'ARWC_Refund_Conversation_Handler' ) ) :

	/**
	 * ARWC Refund Conversation Handler Class
	 *
	 * This class handles the refund conversation functionality in the admin area.
	 */
	class ARWC_Refund_Conversation_Handler {
		
		/**
		 * Plugin settings.
		 *
		 * @var array
		 */
		public $settings;

		/**
		 * Initialize hooks.
		 */
		public function __construct() {
			$this->settings = get_option( 'arwc_settings', [] );
			
			if ( isset( $this->settings['enable_conversation'] ) && $this->settings['enable_conversation'] === 'yes' ) :
				$this->event_handler();
			endif;
		}

		/**
		 * Initialize hooks for the refund conversation handler.
		 *
		 * This method adds the necessary hooks to handle the refund conversation.
		 */
		public function event_handler() {
			add_action( 'add_meta_boxes', [ $this, 'add_admin_conversation_metabox' ] );
			add_action( 'wp_ajax_arwc_admin_send_message', [ $this, 'save_conversation_message' ] );
			add_action( 'wp_ajax_nopriv_arwc_admin_send_message', [ $this, 'save_conversation_message' ] );
		}

		/**
		 * Admin: Add meta box to refund CPT.
		 */
		public function add_admin_conversation_metabox() {
			add_meta_box(
				'arwc_refund_conversation',
				esc_html__( 'Refund Conversation', 'advanced-refunds-for-woocommerce' ),
				[ $this, 'render_admin_metabox' ],
				'arwc_refund',
				'normal',
				'default'
			);
		}

		/**
		 * Render the admin conversation metabox.
		 *
		 * @param WP_Post $post The current post object.
		 */
		public function render_admin_metabox( $post ) {
			$messages = get_post_meta( $post->ID, 'arwc_conversation', true );
			if ( ! is_array( $messages ) ) :
				$messages = [];
			endif;

			wc_get_template(
				'conversation-box.php',
				array(
					'messages' => $messages,
					'post_id'  => $post->ID,
				),
				'advanced-refunds-for-woocommerce/fields/',
				ARWC_TEMPLATE_PATH
			);
		}

		/**
		 * AJAX save for admin reply
		 */
		public function save_conversation_message() {

			if ( ! isset( $_POST['nonce'] ) || ! 
                wp_verify_nonce( 
                    sanitize_text_field( wp_unslash( $_POST['nonce'] ) ),
                    'arwc_nonce' 
                )
            ) :
                return;
            endif;

			$refund_id 	= isset( $_POST['refund_id'] ) ? absint( wp_unslash( $_POST['refund_id'] ) ) : 0;
			$message   	= isset( $_POST['message'] ) ? sanitize_text_field( wp_unslash( $_POST['message'] ) ) : '';
			$role	  	= isset( $_POST['role'] ) ? sanitize_text_field( wp_unslash( $_POST['role'] ) ) : 'user';
			$messages  	= get_post_meta( $refund_id, 'arwc_conversation', true );

			if ( ! is_array( $messages ) ) $messages = [];

			// Handle attachments (if any)
			$attachments = [];
			if ( ! empty( $_FILES['arwc_conversation_files'] ) && ! empty( $_FILES['arwc_conversation_files']['name'] ) ) :
				$uploader_path = ARWC_PATH . '/includes/helper/class-arwc-file-uploader.php';
				if ( file_exists( $uploader_path ) ) :
					require_once $uploader_path;
					if ( class_exists( 'ARWC_File_Uploader' ) ) :
						$uploader    = new ARWC_File_Uploader();
						$attachments = $uploader->handle_file_uploads( 'arwc_conversation_files' );
					endif;
				endif;
			endif;

			$messages[] = [
				'sender' 		=> get_current_user_id(),
				'time'   		=> current_time( 'mysql' ),
				'role'   		=> $role,
				'body'   		=> $message,
				'attachments' 	=> $attachments,
			];

			update_post_meta( $refund_id, 'arwc_conversation', $messages );

			// If admin sent the message, notify the customer via email
			if ( $role === 'admin' ) :
				$order_id = get_post_meta( $refund_id, 'arwc_order_id', true );
				WC()->mailer();
				do_action( 'arwc_refund_conversation_user', absint( $order_id ), $refund_id, $message );
			endif;

			// If user sent the message, notify the admin via email
			if ( $role === 'user' ) :
				$order_id = get_post_meta( $refund_id, 'arwc_order_id', true );

				WC()->mailer();
				do_action( 'arwc_refund_conversation_admin', absint( $order_id ), $refund_id, $message );
				
			endif;

			wp_send_json_success( esc_html__( 'Message sent.', 'advanced-refunds-for-woocommerce' ) );
		}
	}

	// Initialize the refund conversation handler.
	new ARWC_Refund_Conversation_Handler();

endif;