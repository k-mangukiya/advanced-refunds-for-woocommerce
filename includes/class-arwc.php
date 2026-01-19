<?php

// Exit if accessed directly.
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'ARWC' ) ) :

    /**
     * Main ARWC Class
     *
     * @class ARWC
     * @version 1.0.0
     */
    final class ARWC {

        /**
         * The single instance of the class.
         *
         * @var ARWC
         */
        protected static $instance = null;

        /**
         * Constructor for the class.
         */
        public function __construct() {
            $this->event_handler();
            $this->includes();
        }

        /**
         * Initialize hooks and filters.
         */
        private function event_handler() {
            // Register plugin activation hook
            register_activation_hook( ARWC_FILE, array( 'ARWC_Install', 'install' ) );

            // Hook to install the plugin after plugins are loaded
            add_action( 'plugins_loaded', array( $this, 'arwc_install' ), 11 );
            add_action( 'arwc_init', array( $this, 'includes' ), 11 );
        }

        /**
         * Main ARWC Instance.
         *
         * Ensures only one instance of ARWC is loaded or can be loaded.
         *
         * @static
         * @return ARWC - Main instance.
         */
        public static function instance() {
            if ( is_null( self::$instance ) ) :
                self::$instance = new self();

                /**
                 * Fire a custom action to allow dependencies
                 * after the successful plugin setup
                 */
                do_action( 'arwc_plugin_loaded' );
            endif;
            return self::$instance;
        }

        /**
         * Function to display admin notice if WooCommerce is not active.
         */
        public function woocommerce_admin_notice() {
            ?>
            <div class="error">
                <p><?php esc_html_e( 'Refunds for WooCommerce is enabled but not effective. It requires WooCommerce to work.', 'advanced-refunds-for-woocommerce' ); ?></p>
            </div>
            <?php
        }

        /**
         * Function to initialize the plugin after WooCommerce is loaded.
         */
        public function arwc_install() {
            if ( ! function_exists( 'WC' ) ) :
                add_action( 'admin_notices', array( $this, 'woocommerce_admin_notice' ) );
            else :
                do_action( 'arwc_init' );
            endif;
        }

        /**
         * Flush rewrite rules on plugin activation.
         */
        public static function plugin_activate() {
            
            // Save default options on first activation
            $default = include_once ARWC_PATH . 'includes/static/arwc-default-option.php';

            foreach ( $default as $optionKey => $option ) :
                $existingOption = get_option( $optionKey );

                // If the option is not set, update it with the default value
                if ( ! $existingOption ) :
                    update_option( $optionKey, $option );
                endif;
            endforeach;
        }

        /**
         * Include required files.
         */
        public function includes() {
            if ( is_admin() ) :
                $this->includes_admin();
            else :
                $this->includes_public();
            endif;
            require_once ARWC_PATH . 'includes/helper/class-arwc-file-uploader.php';
            require_once ARWC_PATH . 'includes/emails/class-arwc-emails.php';
            require_once ARWC_PATH . 'includes/public/class-arwc-auto-refund.php';
            require_once ARWC_PATH . 'includes/public/class-arwc-refund-form-handler.php';
        }

        /**
         * Include Admin required files.
         */
        public function includes_admin() {
            require_once ARWC_PATH . 'includes/class-arwc-install.php';
            require_once ARWC_PATH . 'includes/admin/dashboard/class-cosmic-dashboard.php';
            require_once ARWC_PATH . 'includes/admin/settings/class-arwc-setting-fields.php';
            require_once ARWC_PATH . 'includes/admin/settings/class-arwc-admin-menu.php';
            require_once ARWC_PATH . 'includes/admin/class-arwc-refund-cpt.php';
            require_once ARWC_PATH . 'includes/admin/class-arwc-refund-metabox.php';
            require_once ARWC_PATH . 'includes/admin/class-arwc-refund-items-handler.php';
            require_once ARWC_PATH . 'includes/admin/class-arwc-refund-reject-handler.php';
            require_once ARWC_PATH . 'includes/admin/class-arwc-refund-conversation-handler.php';
            require_once ARWC_PATH . 'includes/admin/class-arwc-coupon-handler.php';
        }

        /**
         * Include Public required files.
         */
        public function includes_public() {
            // Add frontend includes here when needed
            require_once ARWC_PATH . 'includes/public/class-arwc-myaccount.php';
            require_once ARWC_PATH . 'includes/public/class-arwc-refund-button.php'; 
            require_once ARWC_PATH . 'includes/public/class-arwc-refund-request.php';
        }
    }

endif;
