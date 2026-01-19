<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'ARWC_Refund_Meta_Boxes' ) ) :

class ARWC_Refund_Meta_Boxes {

	public $settings;
	/**
	 * Constructor: Initialize hooks.
	 */
	public function __construct() {
		$this->event_handler();
	}

	/**
	 * Initialize hooks for the Refund Meta Boxes.
	 *
	 * This method adds the necessary hooks to create and save custom meta boxes for the Refund CPT.
	 */
	public function event_handler() {
		$this->settings = get_option('arwc_settings', []);
		// Add custom metaboxes for the Refund CPT
		add_action( 'add_meta_boxes', [ $this, 'add_meta_boxes' ] );

		// Save custom meta data from the Refund Order Data metabox
		add_action( 'save_post_arwc_refund', [ $this, 'save_order_meta_boxes' ] );
		
		// Remove the default Publish box from the ARWC Refund post type
		add_action( 'admin_menu', [ $this, 'remove_submit_meta_box' ] );
	}

	/**
	 * Add custom metaboxes like WooCommerce Order screen.
	 */
	public function add_meta_boxes() {
		add_meta_box( 
			'arwc_refund_order_data', 
			esc_html__( 'Refund Order Data', 'advanced-refunds-for-woocommerce' ), 
			[ $this, 'render_order_data_meta_box' ], 
			'arwc_refund', 
			'normal', 
			'high' 
		);

		add_meta_box( 
			'arwc_order_items', 
			esc_html__( 'Refund Items', 'advanced-refunds-for-woocommerce' ), 
			[ $this, 'render_refund_items_meta_box' ], 
			'arwc_refund', 
			'normal', 
			'default' 
		);

		add_meta_box(
			'arwc_refund_custom_save',
			esc_html__( 'Save Refund Request', 'advanced-refunds-for-woocommerce' ),
			[ $this, 'refund_save_meta_box' ],
			'arwc_refund',
			'side',
			'high'
		);

		add_meta_box(
			'arwc_refund_coupon_box',
			esc_html__( 'Refund Requests - Coupon Offered', 'advanced-refunds-for-woocommerce' ),
			[ $this, 'render_coupon_meta_box' ],
			'arwc_refund',
			'side',
			'default'
		);
	}

	/**
	 * Order Data Metabox (like WooCommerce Order Panel).
	 */
	public function render_order_data_meta_box( $post ) {
		$settings 			= get_option( 'arwc_settings', [] );
		$order_id           = get_post_meta( $post->ID, 'arwc_order_id', true );
		$refund_reason      = get_post_meta( $post->ID, 'arwc_refund_reason', true );
		$refund_message     = get_post_meta( $post->ID, 'arwc_refund_message', true );
		$refund_type     	= get_post_meta( $post->ID, 'arwc_refund_type', true );
		$user_id            = get_post_meta( $post->ID, 'arwc_user_id', true );
		$attachments 		= get_post_meta( $post->ID, 'arwc_attachments', true );
		$order              = wc_get_order( $order_id );         

        $order_id           = $order ? $order->get_id() : 0;
        $customer_user      = $user_id ? get_userdata( $user_id ) : false;
        $billing_address    = $order ? $order->get_formatted_billing_address() : '';
        $shipping_address   = $order ? $order->get_formatted_shipping_address() : '';
        $created_gmt        = get_post_field( 'post_date_gmt', get_the_ID() );
        $created            = $created_gmt ? get_date_from_gmt( $created_gmt ) : current_time( 'mysql' );
        $datetime           = new DateTime( $created );
        $order_date         = $datetime->format( 'Y-m-d' );
        $order_hour         = $datetime->format( 'H' );
        $order_min          = $datetime->format( 'i' );
        $order_sec          = $datetime->format( 's' );
        $post_status 		= get_post_meta( $post->ID, 'arwc_order_status', true );
        $post_statuses      = apply_filters( 'arwc_custom_post_statuses', array(
                                'new'        		=> esc_html__( 'New', 'advanced-refunds-for-woocommerce' ),
                                'processing' 		=> esc_html__( 'Processing', 'advanced-refunds-for-woocommerce' ),
                                'on-hold'    		=> esc_html__( 'On Hold', 'advanced-refunds-for-woocommerce' ),
                                'approved'   		=> esc_html__( 'Approved', 'advanced-refunds-for-woocommerce' ),
                                'rejected'   		=> esc_html__( 'Rejected', 'advanced-refunds-for-woocommerce' ),
								'coupon-offered'    => esc_html__( 'Coupon Offered', 'advanced-refunds-for-woocommerce' ),
                            ) );

		wc_get_template( 
            'order-details.php', 
            array(
				'settings'          => $settings,
				'post_id'           => $post->ID,
                'order'             => $order,
                'refund_reason'     => $refund_reason,
                'refund_message'    => $refund_message,
				'refund_type'       => $refund_type,
                'user_id'           => $user_id,
                'attachments'       => $attachments,
                'order_id'          => $order_id,
                'customer_user'     => $customer_user,
                'billing_address'   => $billing_address,
                'shipping_address'  => $shipping_address,
                'created_gmt'       => $created_gmt,
                'created'           => $created,
                'datetime'          => $datetime,
                'order_date'        => $order_date,
                'order_hour'        => $order_hour,
                'order_min'         => $order_min,
                'order_sec'         => $order_sec,
                'post_status'       => $post_status,
                'post_statuses'     => $post_statuses,
				
            ),
            'advanced-refunds-for-woocommerce',  // Relative path inside the plugin.
            ARWC_TEMPLATE_PATH                     // Absolute template directory constant.
        );

	}

	/**
	 * Custom Refund Items Table Metabox.
	 */
	public function render_refund_items_meta_box( $post ) {
		$order_id     = get_post_meta( $post->ID, 'arwc_order_id', true );
		$order        = wc_get_order( $order_id );
		$refund_items = get_post_meta( $post->ID, 'arwc_refund_items', true );

		if ( ! $order ) :
			echo '<p>' . esc_html__( 'No valid order found.', 'advanced-refunds-for-woocommerce' ) . '</p>';
			return;
		endif;

		global $theorder;
		$theorder = $order;

		$refund_tax = ( isset($this->settings['refund_with_tax']) && $this->settings['refund_with_tax'] === 'yes' );

		$totals = array(
			'subtotal' => $order->get_subtotal(),
			'tax'      => $refund_tax ? $order->get_total_tax() : 0,
			'total'    => $refund_tax ? $order->get_total() : $order->get_subtotal(),
		);

		if ( ! empty( $refund_items ) ) :
			$totals = [ 'subtotal' => 0, 'tax' => 0, 'total' => 0 ];
			foreach ( $refund_items as $item ) :
				if ( $order_item 		= $order->get_item( $item['item_id'] ) ) :
					$totals['subtotal'] += $order_item->get_total();
					$totals['tax']      += $refund_tax ? $order_item->get_total_tax() : 0;
				endif;
			endforeach;
			$totals['total'] = $totals['subtotal'] + $totals['tax'];
		endif;

        $refund_status 	 = get_post_meta( $post->ID, 'arwc_order_status', true );
        $rejected 		 = $refund_status === 'rejected';
		$has_coupon 	 = $post->ID ? get_post_meta( $post->ID, 'arwc_coupon_code', true ) : false;
        $refund_disabled = $rejected || ( is_object( $order ) ? ( count( $order->get_refunds() ) > 0 ) : false ) || $has_coupon;

		$available = function_exists('WC') && WC()->payment_gateways()
			? WC()->payment_gateways()->get_available_payment_gateways()
			: [];

		$method = !empty($order) && is_object($order) ? $order->get_payment_method() : '';

		wc_get_template(
			'refund-items.php',
			array(
				'order'              => $order,
				'refund_items'       => $refund_items,
				'totals'             => $totals,
				'refund_id'          => $post->ID,
				'refund_disabled'    => $refund_disabled,
				'refund_tax'         => $refund_tax,
				'available'          => $available,
				'method'         	 => $method,
			),
			'advanced-refunds-for-woocommerce',
			ARWC_TEMPLATE_PATH
		);
	} 

	public function render_coupon_meta_box( $post ) {
		$order_id     = get_post_meta( $post->ID, 'arwc_order_id', true );
		$order        = wc_get_order( $order_id );
		$refund_items = get_post_meta( $post->ID, 'arwc_refund_items', true );
		$coupon_code  = get_post_meta( $post->ID, 'arwc_coupon_code', true );
		$coupon_price = get_post_meta( $post->ID, 'arwc_coupon_amount', true );
		$currency 	  = $order->get_currency();

		if ( $coupon_code ) :
			$coupon_id   = get_post_meta( $post->ID, 'arwc_coupon_id', true );
			$coupon_link = $coupon_id ? get_edit_post_link( $coupon_id ) : '';

			wc_get_template(
				'coupon-data.php',
				array(
					'coupon_code'  => $coupon_code,
					'coupon_price' => $coupon_price,
					'currency'     => $currency,
					'coupon_link'  => $coupon_link,
				),
				'advanced-refunds-for-woocommerce',
				ARWC_TEMPLATE_PATH
			);

			return;
		else :
			echo esc_html__( 'No data found.', 'advanced-refunds-for-woocommerce' );
		endif;
	}

	/**
	 * Save custom meta data from the Refund Order Data metabox.
	 *
	 * @param int $post_id Post ID.
	 */
	public function save_order_meta_boxes( $post_id ) {

		// Avoid autosave, ajax, or if user lacks permission
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) return;
		if ( defined( 'DOING_AJAX' ) && DOING_AJAX ) return;
		if ( ! current_user_can( 'edit_post', $post_id ) ) return;

		// Verify nonce for security
		if ( ! isset( $_POST['arwc_refund_nonce'] ) || ! 
		wp_verify_nonce( 
			sanitize_text_field( wp_unslash( $_POST['arwc_refund_nonce'] ) ), 
			'arwc_refund_save_nonce' 
			) 
		) :
			return;
		endif;

		if ( isset( $_POST['arwc_refund_reason'] ) ) :
			update_post_meta( $post_id, 'arwc_refund_reason', sanitize_text_field( wp_unslash( $_POST['arwc_refund_reason'] ) ) );
		endif;

		if ( isset( $_POST['arwc_refund_type'] ) ) :
			update_post_meta( $post_id, 'arwc_refund_type', sanitize_text_field( wp_unslash( $_POST['arwc_refund_type'] ) ) );
		endif;

		if ( isset( $_POST['arwc_refund_message'] ) ) :
			update_post_meta( $post_id, 'arwc_refund_message', sanitize_textarea_field( wp_unslash( $_POST['arwc_refund_message'] ) ) );
		endif;

		if ( isset( $_POST['arwc_order_status'] ) ) :

			$new_status = sanitize_text_field( wp_unslash( $_POST['arwc_order_status'] ) );
			update_post_meta( $post_id, 'arwc_order_status', $new_status );

			if ( strpos( $new_status, 'arwc-' ) !== 0 ) :
				$new_status = 'arwc-' . $new_status;
			endif;

			$current_status = get_post_status( $post_id );
			if ( $current_status !== $new_status ) :
				wp_update_post( array(
					'ID'          => $post_id,
					'post_status' => $new_status,
				) );

				// If status changed to rejected, send rejected email to user
				if ( 'arwc-rejected' === $new_status ) :
					$order_id = (int) get_post_meta( $post_id, 'arwc_order_id', true );
					if ( $order_id ) :
						WC()->mailer();
						do_action( 'arwc_new_refund_rejected', $order_id, $post_id );
					endif;
				endif;
			endif;
		endif;

		if ( isset( $_POST['arwc_refund_items'] ) ) :
			$refund_items = json_decode( sanitize_text_field( wp_unslash( $_POST['arwc_refund_items'] ) ), true );
			update_post_meta( $post_id, 'arwc_refund_items', $refund_items );
		endif;
	}

	/**
	 * Removes the Publish box from the ARWC Refund post type.
	 */
	public function remove_submit_meta_box() {
		remove_meta_box( 'submitdiv', 'arwc_refund', 'side' );
	}

	/**
	 * Render custom save button in the Refund Order Data metabox.
	 *
	 * @param WP_Post $post The current post object.
	 */
	public function refund_save_meta_box( $post ) {
		wp_nonce_field( 'arwc_refund_save_nonce', 'arwc_refund_nonce' );

		// Move to Trash link
		$trash_url = get_delete_post_link( $post->ID, '', true );
		echo '<a class="arwc-trash-refund" href="' . esc_url( $trash_url ) . '">' . esc_html__( 'Move to Trash', 'advanced-refunds-for-woocommerce' ) . '</a>';
		
		// Update Refund button
		echo '<input type="submit" class="button button-primary arwc-update-refund" value="' . esc_attr__( 'Update Refund', 'advanced-refunds-for-woocommerce' ) . '" />';
	}
}

new ARWC_Refund_Meta_Boxes();

endif;