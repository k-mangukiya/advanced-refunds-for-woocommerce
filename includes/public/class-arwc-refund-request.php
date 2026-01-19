<?php
// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'ARWC_Refund_Request_Page' ) ) :

    /**
     * Class ARWC_Refund_Request_Page
     *
     * Handles the custom "refund-request" endpoint under My Account and displays the refund form.
     */
    class ARWC_Refund_Request_Page {

        /**
         * Plugin settings.
         *
         * @var array
         */
        public $settings;

        /**
         * Refund request endpoint slug.
         *
         * @var string
         */
        public $refund_endpoint;

        /**
         * View refund endpoint slug.
         * 
         * @var string
         */ 
        public $view_refund_endpoint;

        /**
         * Refund request tab title.
         *
         * @var string
         */
        public $refund_tab_title;


        /**
         * Constructor: Hooks for endpoint and rendering.
         */
        public function __construct() {

            $this->settings         = get_option( 'arwc_settings', [] );

            $this->refund_endpoint  = ! empty( $this->settings['refund_request_endpoint'] )
                ? sanitize_title( $this->settings['refund_request_endpoint'] )
                : 'refund-requests';

            $this->view_refund_endpoint = ! empty( $this->settings['view_refund_endpoint'] )
                ? sanitize_title( $this->settings['view_refund_endpoint'] )
                : 'view-refunds';

            $this->refund_tab_title = ! empty( $this->settings['refund_request_tab_title'] )
                ? sanitize_text_field( $this->settings['refund_request_tab_title'] )
                : 'Refund Requests';

            if ( 'yes' === ( isset( $this->settings['enable'] ) ? $this->settings['enable'] : 'no' ) ) :
                $this->event_handler();
            endif;
        }
            
        /** 
         * Initialize hooks for the refund request page.
         *
         * This method adds the necessary hooks to handle the refund request endpoint and render the form.
         */
        public function event_handler() {
            add_action( 'init', [ $this, 'add_refund_endpoint' ] );
            add_filter( 'query_vars', [ $this, 'add_query_vars' ] );
            add_action( 'woocommerce_account_'. $this->refund_endpoint .'_endpoint', [ $this, 'render_refund_page' ] );
            add_action( 'woocommerce_account_' . $this->view_refund_endpoint . '_endpoint', [ $this, 'render_single_refund_view' ] );

        }

        /**
         * Add custom endpoint for refund requests.
         */
        public function add_refund_endpoint() {
            add_rewrite_endpoint( $this->refund_endpoint, EP_ROOT | EP_PAGES );
            add_rewrite_endpoint( $this->view_refund_endpoint, EP_ROOT | EP_PAGES );
        }

        /**
         * Register custom query var.
         *
         * @param array $vars Existing query vars.
         * @return array
         */
        public function add_query_vars( $vars ) {
            $vars[] = $this->refund_endpoint;
            $vars[] = $this->view_refund_endpoint;
            return $vars;
        }

        /**
         * Display the refund request form for a given order.
         *
         * @param int $order_id The order ID from the URL.
         */
        public function render_refund_page( $order_id ) {
            $order_id = absint( $order_id );

            if ( ! is_user_logged_in() ) :
                echo esc_html__( 'You must be logged in to view your refunds.', 'advanced-refunds-for-woocommerce' );
                return;
            endif;

            // If valid order ID is passed, show refund form
            if ( $order_id ) :
                $order = wc_get_order( $order_id );

                if ( ! $order || $order->get_user_id() !== get_current_user_id() ) :
                    echo esc_html__( 'You do not have permission to view this order.', 'advanced-refunds-for-woocommerce' );
                    return;
                endif;

                $reasons        = isset( $this->settings['refund_reason'] ) ? explode( '|', $this->settings['refund_reason'] ) : [];
                $order_total    = ( $order && is_a( $order, 'WC_Order' ) ) ? $order->get_total() : 0;

                wc_get_template(
                    'refund-form.php',
                    array(
                        'order_id'      => $order_id,
                        'order'         => $order,
                        'settings'      => $this->settings,
                        'reasons'       => $reasons,
                        'order_total'   => $order_total,
                    ),
                    'advanced-refunds-for-woocommerce/',
                    ARWC_TEMPLATE_PATH
                );
                return;
            endif;

            // No specific order ID: Show user's refund request table
            $user_id = get_current_user_id();

            $refund_requests = get_posts( [
                'post_type'      => 'arwc_refund',
                'post_status'    => 'any',
                'posts_per_page' => -1,
                'meta_key'       => 'arwc_user_id',
                'meta_value'     => $user_id,
                'orderby'        => 'date',
                'order'          => 'DESC',
            ] );

            // Load table template
            wc_get_template(
                'refund-requests-table.php',
                array(
                    'refund_requests'   => $refund_requests,
                    'settings'          => $this->settings,
                ),
                'advanced-refunds-for-woocommerce/',
                ARWC_TEMPLATE_PATH
            );
        }

        /**
         * Render a single refund request view.
         *
         * This method displays the details of a specific refund request.
         *
         * @param int $refund_id The ID of the refund request.
         */
        public function render_single_refund_view( $refund_id ) {

            $refund_id = absint( $refund_id );

            if ( ! is_user_logged_in() ) :
                echo esc_html__( 'You must be logged in to view this refund.', 'advanced-refunds-for-woocommerce' );
                return;
            endif;

            if ( ! $refund_id ) :
                echo esc_html__( 'Invalid refund request.', 'advanced-refunds-for-woocommerce' );
                return;
            endif;

            $refund_post = get_post( $refund_id );

            if ( ! $refund_post || $refund_post->post_type !== 'arwc_refund' ) :
                echo esc_html__( 'Refund request not found.', 'advanced-refunds-for-woocommerce' );
                return;
            endif;

            $user_id = get_post_meta( $refund_id, 'arwc_user_id', true );

            if ( (int) $user_id !== get_current_user_id() ) :
                echo esc_html__( 'You do not have permission to view this refund.', 'advanced-refunds-for-woocommerce' );
                return;
            endif;

            $order_id       = get_post_meta( $refund_id, 'arwc_order_id', true );
            $order          = wc_get_order( $order_id );
            $reason         = get_post_meta( $refund_id, 'arwc_refund_reason', true );
            $message        = get_post_meta( $refund_id, 'arwc_refund_message', true );
            $conversation   = get_post_meta( $refund_id, 'arwc_conversation', true );
            $refund_type    = get_post_meta( $refund_id, 'arwc_refund_type', true );
            $refund_label   = ucwords( str_replace( '-', ' ', $refund_type ) );
            $refund_items   = get_post_meta( $refund_id, 'arwc_refund_items', true );
            $refund_amount  = get_post_meta( $refund_id, 'arwc_refund_amount', true );
            $refund_status  = get_post_meta( $refund_id, 'arwc_order_status', true );
            $label 			= isset( $post_statuses[ $refund_status ] ) ? $post_statuses[ $refund_status ] : ucfirst( $refund_status );
            $order_url 		= wc_get_endpoint_url( 'view-order', $order_id, wc_get_page_permalink( 'myaccount' ) );

            $date           = esc_html( date_i18n( get_option( 'date_format' ), strtotime( $refund_post->post_date ) ) );
            $status_name    = get_post_meta( $refund_post->ID, 'arwc_order_status', true );
            $label          = ucwords( str_replace('-', ' ', $status_name ) );

            $partial        = isset( $refund_type ) && strtolower( $refund_type ) === 'partial-refund';
            $items          = [];
            $total          = 0;
            $tax            = 0;

            if ( $partial && ! empty( $refund_items ) && is_array( $refund_items ) ) :
                $order_items = $order ? $order->get_items() : [];
                foreach ( $refund_items as $item ) :
                    $item_id = isset( $item['item_id'] ) ? absint( $item['item_id'] ) : 0;
                    $qty     = isset( $item['qty'] ) ? absint( $item['qty'] ) : 0;  
                    $price   = isset( $item['price'] ) ? floatval( $item['price'] ) : 0;

                    if ( isset( $order_items[ $item_id ] ) ) :
                        $order_item  = $order_items[ $item_id ];
                        $product     = $order_item ->get_product();
                        $line_total  = $price * $qty;
                        $line_tax    = ($order_item->get_total_tax() / $order_item->get_quantity()) * $qty;
                        $price_tax   = $line_total - $line_tax;
                        $total      += $line_total;
                        $tax        += $line_tax;
                        $items[]    = [
                            'name'      => $order_item->get_name(),
                            'qty'       => $qty,
                            'total_tax' => $price_tax,
                            'tax'       => $line_tax,
                            'product'   => $product,
                        ];
                    endif;
                endforeach;
            elseif ( $order ) :
                foreach ( $order->get_items() as $item_id => $item ) :
                    $product      = $item->get_product();
                    $line_total   = (float) $order->get_line_total( $item, true );
                    $line_tax     = (float) $item->get_total_tax();
                    $price_tax    = $line_total - $line_tax;
                    $total       += $line_total;
                    $tax         += $line_tax;
                    $items[]      = [
                        'name'      => $item->get_name(),
                        'qty'       => $item->get_quantity(),
                        'total_tax' => $price_tax,
                        'tax'       => $line_tax,
                        'product'   => $product,
                    ];
                endforeach;
            endif;

            wc_get_template(
                'refund-details.php',
                [
                    'refund_id'     => $refund_id,
                    'order'         => $order,
                    'reason'        => $reason,
                    'message'       => $message,
                    'post'          => $refund_post,
                    'refund_label'  => $refund_label,
                    'label'         => $label,
                    'settings'      => $this->settings,
                    'conversation'  => $conversation,
                    'order_url'     => $order_url,
                    'date'          => $date,
                    'order_id'      => $order_id,
                    'items'         => $items,
                    'total'         => $total,
                    'tax'           => $tax,
                    'refund_amount' => $refund_amount,
                ],
                'advanced-refunds-for-woocommerce/',
                ARWC_TEMPLATE_PATH
            );
        }

    }

    new ARWC_Refund_Request_Page();

endif;