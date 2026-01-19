<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'ARWC_MyAccount' ) ) :

	/**
	 * Class ARWC_MyAccount
	 * Adds a "Refund Requests" tab to the WooCommerce My Account page.
	 */
	class ARWC_MyAccount {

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
		 * Refund request tab title.
		 *
		 * @var string
		 */
		public $refund_tab_title;

		/**
		 * View refund endpoint slug.
		 *
		 * @var string
		 */
		public $view_refund_endpoint;

		/**
		 * Constructor: Initialize hooks.
		 */
		public function __construct() {
			$this->settings         = get_option( 'arwc_settings', [] );

			$this->refund_endpoint  = ! empty( $this->settings['refund_request_endpoint'] )
				? sanitize_title( $this->settings['refund_request_endpoint'] )
				: 'refund-requests';

			$this->refund_tab_title = ! empty( $this->settings['refund_request_tab_title'] )
				? sanitize_text_field( $this->settings['refund_request_tab_title'] )
				: 'Refund Requests';

			$this->view_refund_endpoint = ! empty( $this->settings['view_refund_endpoint'] )
				? sanitize_title( $this->settings['view_refund_endpoint'] )
				: 'view-refunds';

			if ( 'yes' === ( isset( $this->settings['enable'] ) ? $this->settings['enable'] : 'no' ) ) :
				$this->event_handler();
			endif;
		}

		/**
		 * Register hooks.
		 */
		public function event_handler() {
			add_action( 'init', [ $this, 'add_refund_endpoint' ] );
			add_filter( 'query_vars', [ $this, 'add_query_vars' ] );
			add_filter( 'woocommerce_account_menu_items', [ $this, 'add_refund_tab' ] );
			add_filter( 'woocommerce_get_endpoint_title', [ $this, 'set_endpoint_title' ], 10, 2 );
			add_filter( 'the_title', [ $this, 'change_my_account_title' ], 10, 2 );
			add_filter( 'woocommerce_get_breadcrumb', [ $this, 'create_breadcrumbs' ], 20, 2 );
		}
		
		/**
		 * Register the refund request endpoint.
		 */
		public function add_refund_endpoint() {
			add_rewrite_endpoint( $this->refund_endpoint, EP_ROOT | EP_PAGES );
			add_rewrite_endpoint( $this->view_refund_endpoint, EP_ROOT | EP_PAGES );
			flush_rewrite_rules();
		}

		/**
		 * Add the refund tab to the My Account menu, after 'orders'.
		 *
		 * @param array $items Existing account menu items.
		 * @return array Modified account menu items.
		 */
		public function add_refund_tab( $items ) {
			$new_items = [];

			foreach ( $items as $key => $label ) :
				$new_items[ $key ] = $label;

				if ( 'orders' === $key ) :
					$new_items[ $this->refund_endpoint ] = esc_html( $this->refund_tab_title );
				endif;
			endforeach;

			return $new_items;
		}

		/**
		 * Register custom query variable for the endpoint.
		 *
		 * @param array $vars Query vars.
		 * @return array
		 */
		public function add_query_vars( $vars ) {
			$vars[] = $this->refund_endpoint;
			return $vars;
		}

		/**
		 * Changes the "My Account" page title to "Refund Requests" on the refund requests endpoint.
		 *
		 * @param string $title The original page title.
		 * @param int    $id    The post ID.
		 * @return string The modified page title.
		 */
		public function change_my_account_title( $title, $id = null ) {
			if ( is_account_page() && is_main_query() && in_the_loop() && get_the_ID() === $id ) :
				global $wp;

				// Handle refund single view (refund-request/{id} OR view-refunds/{id})
				if ( 
					( isset( $wp->query_vars[ $this->view_refund_endpoint ] ) && ! empty( $wp->query_vars[ $this->view_refund_endpoint ] ) )
					|| ( isset( $wp->query_vars[ $this->refund_endpoint ] ) && ! empty( $wp->query_vars[ $this->refund_endpoint ] ) )
				) :
					$refund_id = ! empty( $wp->query_vars[ $this->view_refund_endpoint ] ) 
						? absint( $wp->query_vars[ $this->view_refund_endpoint ] ) 
						: absint( $wp->query_vars[ $this->refund_endpoint ] );

					return esc_html__( 'Request #' , 'advanced-refunds-for-woocommerce' ) . $refund_id;
				endif;

				// Handle refund requests list page
				if ( isset( $wp->query_vars[ $this->refund_endpoint ] ) && empty( $wp->query_vars[ $this->refund_endpoint ] ) ) :
					return $this->refund_tab_title;
				endif;
			endif;

			return $title;
		}


		public function create_breadcrumbs( $crumbs, $breadcrumb ) {
			global $wp;

			// Refund requests list
			if ( isset( $wp->query_vars[ $this->refund_endpoint ] ) && empty( $wp->query_vars[ $this->refund_endpoint ] ) ) :
				$crumbs[] = [ $this->refund_tab_title, wc_get_account_endpoint_url( $this->refund_endpoint ) ];
			endif;

			if ( 
				( isset( $wp->query_vars[ $this->view_refund_endpoint ] ) && ! empty( $wp->query_vars[ $this->view_refund_endpoint ] ) )
				|| ( isset( $wp->query_vars[ $this->refund_endpoint ] ) && ! empty( $wp->query_vars[ $this->refund_endpoint ] ) )
			) :
				$refund_id = ! empty( $wp->query_vars[ $this->view_refund_endpoint ] ) 
					? absint( $wp->query_vars[ $this->view_refund_endpoint ] ) 
					: absint( $wp->query_vars[ $this->refund_endpoint ] );

				$crumbs[] = [ esc_html__( 'Request #', 'advanced-refunds-for-woocommerce' ) . $refund_id, '' ];
			endif;

			return $crumbs;
		}

		/**
		 * Set the endpoint title.
		 *
		 * @param string $title Default title.
		 * @param string $endpoint Current endpoint.
		 * @return string
		 */
		public function set_endpoint_title( $title, $endpoint ) {
			if ( $endpoint === $this->refund_endpoint ) :
				return esc_html( $this->refund_tab_title );
			endif;
			return $title;
		}
	}

	// Initialize the class.
	new ARWC_MyAccount();

endif;
