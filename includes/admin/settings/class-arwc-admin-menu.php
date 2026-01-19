<?php

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'ARWC_Admin_Menu' ) ) :

    /**
     * Main ARWC_Admin_Menu Class
     *
     * @class ARWC_Admin_Menu
     * @version 1.0.0
     */
    final class ARWC_Admin_Menu {

        /**
         * The single instance of the class.
         *
         * @var ARWC_Admin_Menu
         */
        protected static $instance = null;


        public $settings;
        /**
         * Constructor for the class.
         */
        public function __construct() {
            $this->event_handler();
        }
        
        /**
         * Initialize hooks and filters.
         */
        private function event_handler() {
            // menu\
            $this->settings = get_option( 'arwc_settings', [] );
            add_action( 'admin_init', [ $this, 'register_settings' ] );
            add_action( 'admin_menu', [ $this, 'admin_menu' ] );
            add_action( 'admin_enqueue_scripts', [ $this, 'enqueue_admin_styles' ], 15 );
            add_action( 'pre_update_option_arwc_settings', [ $this, 'filter_data_before_update' ], 10, 3 );
            add_filter( 'woocommerce_order_items_meta_box_editable', '__return_false' );
        }

        /*
        * Main ARWC_Admin_Menu Instance.
        *
        * Ensures only one instance of ARWC_Admin_Menu is loaded or can be loaded.
        *
        * @static
        * @return ARWC_Admin_Menu - Main instance.
        */
        public function register_settings() {
            // settings
            register_setting( 'arwc_settings', 'arwc_settings' );
        }

        /**
         * Admin menu for the plugin.
         */
        public function admin_menu() {
            add_submenu_page( 
                'woocommerce', 
                esc_html__( 'Cosmic Refund', 'advanced-refunds-for-woocommerce' ), 
                esc_html__( 'Advanced Refunds', 'advanced-refunds-for-woocommerce' ), 
                'manage_options', 
                'cosmic-arwc', 
                [ $this,'admin_menu_content' ] 
            );
        }

        /**
         * Enqueue admin styles.
         */
        public function enqueue_admin_styles() {

            wp_enqueue_style( 'woocommerce_admin_styles' ); 

            // Select2 styles and scripts
            wp_enqueue_style( 
                'select2', 
                ARWC_URL . 'assets/lib/select2.min.css', 
                array(), 
                ARWC_VERSION
            );

            wp_enqueue_script( 
                'select2', 
                ARWC_URL . 'assets/lib/select2.min.js', 
                array( 'jquery' ), 
                ARWC_VERSION, 
                true 
            );

            wp_enqueue_script( 
                'arwc-admin-script', 
                ARWC_URL . 'assets/js/admin-script.js', 
                array( 'jquery', 'select2' ), 
                ARWC_VERSION,   
                true 
            );

            wp_enqueue_script( 
                'arwc-preview-script', 
                ARWC_URL . 'assets/js/preview-script.js', 
                array( 'jquery' ), 
                ARWC_VERSION,   
                true 
            );

            wp_localize_script( 
                'arwc-admin-script', 'arwc_admin_data', 
                [
                    'ajax_url'      => admin_url( 'admin-ajax.php' ),
                    'nonce'         => wp_create_nonce( 'arwc_nonce' ),
                    'currency'      => get_woocommerce_currency_symbol(),
                    'refund_tax'    => $this->settings['refund_with_tax'] === 'yes',
                ] 
            );

            wp_enqueue_style( 
                'arwc-admin-style', 
                ARWC_URL . 'assets/css/admin-style.css', 
                array(), 
                ARWC_VERSION 
            );

              wp_enqueue_style( 
                'arwc-preview-style', 
                ARWC_URL . 'assets/css/preview-style.css', 
                array(), 
                ARWC_VERSION 
            );

        }

        /**
         * Content for the admin menu page.
         */
        public function admin_menu_content() {
            
            if ( isset( $_GET['nonce'] ) && ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['nonce'] ) ), 'arwc_nonce' ) ) :
                wp_die( esc_html__( 'Security check failed.', 'advanced-refunds-for-woocommerce' ) );
            endif;

            $active_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'general';
            require_once ARWC_PATH . 'includes/admin/settings/views/refund-menu.php';
        }

        /**
         * Filter data before updating the option.
         *
         * @param mixed $value The new value.
         * @param mixed $old_value The old value.
         * @param string $option The option name.
         * @return mixed
         */
        public function filter_data_before_update( $value,  $old_value, $option ) {
            $data   = array_merge( (array) $old_value, (array) $value );
            return $data;
        }

    }

    // Initialize the class.
    new ARWC_Admin_Menu();

endif;
