<?php
// Prevent direct access to this file.
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'ARWC_Refund_Button' ) ) :

    /**
     * ARWC Refund Button Class
     *
     * Adds a refund button to the WooCommerce My Account page.
     */
    class ARWC_Refund_Button {

        /**
         * Plugin settings.
         *
         * @var array
         */
        public $settings;

        /**
         * Constructor: Initialize hooks.
         *
         */
        public function __construct() {
            $this->settings = get_option( 'arwc_settings', [] );
            add_filter( 'woocommerce_my_account_my_orders_actions', [ $this, 'add_refund_button' ], 10, 2 );
            add_action( 'wp_footer', [ $this, 'render_refund_popup' ] );
            add_action( 'wp_enqueue_scripts', [ $this, 'enqueue_scripts' ] );
        }

        /**
         * Adds a refund button to the order actions.
         *
         * @param array $actions The existing order actions.
         * @param WC_Order $order The current order object.
         * @return array Modified order actions with the refund button added.
         */
        public function add_refund_button( $actions, $order ) {

            if ( 'yes' !== ( isset( $this->settings['enable'] ) ? $this->settings['enable'] : 'no' ) ) :
                return $actions;
            endif;

            // Check if the user has the required role to see the refund button.
            $current_user   = wp_get_current_user();
            $disabled_roles = isset( $this->settings['disabled_user_roles'] ) ? (array) $this->settings['disabled_user_roles'] : [];
            if ( array_intersect( $current_user->roles, $disabled_roles ) ) :
                return $actions;
            endif;

            // Check minimum order amount
            $min_amount     = isset( $this->settings['min_order_amount'] ) ? floatval( $this->settings['min_order_amount'] ) : 0;
            if ( $min_amount > 0 && floatval( $order->get_total() ) < $min_amount ) :
                return $actions;
            endif;

            $allowed_status = isset( $this->settings['allowed_status'] ) ? $this->settings['allowed_status'] : [ 'wc-completed' ];
            if ( ! in_array( 'wc-' . $order->get_status(), $allowed_status, true ) ) :
                return $actions;
            endif;

            $refund_days = isset( $this->settings['refund_days'] ) ? absint( $this->settings['refund_days'] ) : 0;
            $created     = $order->get_date_created();

            if ( $created && $refund_days > 0 ) :
                $diff = current_time( 'timestamp' ) - $created->getTimestamp();
                if ( $diff > $refund_days * DAY_IN_SECONDS ) :      
                    return $actions;
                endif;
            endif;

            $existing_requests = get_posts( [
                'post_type'      => 'arwc_refund',
                'post_status'    => 'any',
                'posts_per_page' => 1,
                'meta_query'     => [
                    'relation' => 'AND',
                    [
                        'key'     => 'arwc_order_id',
                        'value'   => $order->get_id(),
                        'compare' => '=',
                    ],
                    [
                        'key'     => 'arwc_user_id',
                        'value'   => get_current_user_id(),
                        'compare' => '=',
                    ],
                ],
            ] );

            if ( ! empty( $existing_requests ) ) :
                $refund_id  = $existing_requests[0]->ID;

                $view_endpoint = ! empty( $this->settings['view_refund_endpoint'] ) 
                    ? sanitize_title( $this->settings['view_refund_endpoint'] ) 
                    : 'view-refunds';

                $refund_url = wc_get_endpoint_url( $view_endpoint, $refund_id, wc_get_page_permalink( 'myaccount' ) );

                $view_button = ! empty( $this->settings['view_request_button'] ) 
                    ? sanitize_text_field( $this->settings['view_request_button'] ) 
                    : 'View Request';

                $actions['arwc_view_refund'] = [
                    'name' => $view_button,
                    'url'  => esc_url( $refund_url ),
                    'attributes' => array(
                        'class'         => 'arwc-refund-button view-request',
                        'data-order-id' => esc_attr( $order->get_id() ),
                    ),
                ];
            else :
                $request_endpoint = ! empty( $this->settings['refund_request_endpoint'] ) 
                    ? sanitize_title( $this->settings['refund_request_endpoint'] ) 
                    : 'refund-request';

                $url = wc_get_endpoint_url( $request_endpoint, $order->get_id(), wc_get_page_permalink( 'myaccount' ) );

                // Get dynamic button text from settings
                $refund_button = ! empty( $this->settings['refund_button'] ) 
                    ? sanitize_text_field( $this->settings['refund_button'] ) 
                    : 'Request Refund';

                $actions['arwc_refund'] = [
                    'name' => $refund_button,
                    'url'  => esc_url( $url ),
                    'attributes' => array(
                        'class'         => 'arwc-refund-button',
                        'data-order-id' => esc_attr( $order->get_id() ),
                    ),
                ];
            endif;

            return $actions;
        }

        /**
         * Enqueue scripts and styles.
         */
        public function enqueue_scripts() {

            /* Enqueue the necessary scripts and styles for the refund button */
            wp_enqueue_script( 
                'arwc-refund', 
                ARWC_URL . 'assets/js/frontend-script.js',  
                [ 'jquery' ], 
                ARWC_VERSION, 
                true 
            );

            wp_enqueue_script( 
                'arwc-preview-script', 
                ARWC_URL . 'assets/js/preview-script.js',  
                [ 'jquery' ], 
                ARWC_VERSION, 
                true 
            );
            
            /* Enqueue the CSS for the refund button */
            wp_enqueue_style( 
                'arwc-refund', 
                ARWC_URL . 'assets/css/frontend-style.css',
                [], 
                ARWC_VERSION
            );

             wp_enqueue_style( 
                'arwc-preview-style', 
                ARWC_URL . 'assets/css/preview-style.css',
                [], 
                ARWC_VERSION
            );

			/* Localize script to pass data to the frontend */
			$request_endpoint = ! empty( $this->settings['refund_request_endpoint'] )
				? sanitize_title( $this->settings['refund_request_endpoint'] )
				: 'refund-request';
                
			$refund_page = wc_get_endpoint_url( $request_endpoint, '', wc_get_page_permalink( 'myaccount' ) );

			wp_localize_script(		
				'arwc-refund', 'arwc_refund',
				[
					'ajax_url'          => admin_url( 'admin-ajax.php' ),
					'nonce'             => wp_create_nonce( 'arwc_nonce' ),
					'currency'          => get_woocommerce_currency_symbol(),
					'refund_page'       => $refund_page,
					'select_items'      => esc_html__( 'Please select at least one item to refund.', 'advanced-refunds-for-woocommerce' ),
                    'settings'          => $this->settings,
				]
			);

        }

        /**
         * Render the refund form popup.
         */
        public function render_refund_popup() {
            if ( ! is_account_page() && ! is_checkout() ) :
                return;
            endif; 
            
            $reasons = isset( $this->settings['refund_reason'] ) ? explode( '|', $this->settings['refund_reason'] ) : [];

            wc_get_template(
                'refund-popup.php',
                [
                    'settings' => $this->settings,
                    'reasons'  => $reasons,
                ],
                'advanced-refunds-for-woocommerce/',
                ARWC_TEMPLATE_PATH
            );
        }

    }

    // Initialize the ARWC Refund Button class.
    new ARWC_Refund_Button();

endif;