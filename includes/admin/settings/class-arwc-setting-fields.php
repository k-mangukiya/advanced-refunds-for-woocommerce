<?php
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'ARWC_Setting_Fields' ) ) :

    /**
     * Class ARWC_Setting_Fields
     * Handles the admin settings for Refunds for WooCommerce.
     */
    class ARWC_Setting_Fields {

        /**
         * Generates the general settings fields for refund configuration.
         *
         * @return array The settings fields for the general configuration.
         */
        public static function general_field() {

            $fields = array(
                'enable' => array(
                    'title'      => esc_html__( 'Allow Refund Request', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwcswitch',
                    'default'    => 'yes',
                    'name'       => 'arwc_settings[enable]',
                ),

                'allowed_status' => array(
                    'title'      => esc_html__( 'Allowed Order Status for Refund', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwcselect2',
                    'default'    => array(),
                    'name'       => 'arwc_settings[allowed_status]',
                    'options'    => wc_get_order_statuses(),
                    'multiple'   => true,
                    'placeholder'=> esc_html__( 'Select order status...', 'advanced-refunds-for-woocommerce' ),
                    'desc'       => esc_html__( 'Select which order status are eligible for refund requests.', 'advanced-refunds-for-woocommerce' ),
                ),

                'refund_days' => array(
                    'title'      => esc_html__( 'Refund Request Period in Days', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwcnumber',
                    'default'    => 30,
                    'name'       => 'arwc_settings[refund_days]',
                    'desc'       => esc_html__( 'Specify the number of days within which a customer can request a refund.', 'advanced-refunds-for-woocommerce' ),
                ),

                'partial_title' => array(
                    'title'         => esc_html__('Partial Refunds', 'advanced-refunds-for-woocommerce'),
                    'field_type'    => 'arwctitle',
                    'extra_class'   => 'heading',
                    'default'       => '',
                ),

                'allow_partial' => array(
                    'title'      => esc_html__( 'Allow Partial Refunds', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwcswitch',
                    'default'    => 'no',
                    'name'       => 'arwc_settings[allow_partial]',
                    'desc'       => esc_html__( 'Enable to allow customers to request partial refunds.', 'advanced-refunds-for-woocommerce' ),
                ),

                'refund_with_tax' => array(
                    'title'      => esc_html__( 'Allow Refund with Tax', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwcswitch',
                    'default'    => 'yes',
                    'name'       => 'arwc_settings[refund_with_tax]',
                    'desc'       => esc_html__( 'Include tax amount in the refund if enabled.', 'advanced-refunds-for-woocommerce' ),
                ),

                'refund_title' => array(
                    'title'         => esc_html__('Automatic Refunds', 'advanced-refunds-for-woocommerce'),
                    'field_type'    => 'arwctitle',
                    'extra_class'   => 'heading',
                    'default'       => '',
                ),
                
                'auto_refund' => array(
                    'title'      => esc_html__( 'Allow Automatic Refund Request', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwcswitch',
                    'default'    => 'no',
                    'name'       => 'arwc_settings[auto_refund]',
                    'desc'       => esc_html__( 'Enable to allow WooCommerce to process refunds automatically upon request.', 'advanced-refunds-for-woocommerce' ),
                ),

                'restock_items' => array(
                    'title'      => esc_html__( 'Allow Restock Refunded Items', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwcswitch',
                    'default'    => 'yes',
                    'name'       => 'arwc_settings[restock_items]',
                    'desc'       => esc_html__( 'Enable to automatically restock items when a refund is processed.', 'advanced-refunds-for-woocommerce' ),
                ),

                'restriction_title' => array(
                    'title'         => esc_html__('Restriction', 'advanced-refunds-for-woocommerce'),
                    'field_type'    => 'arwctitle',
                    'extra_class'   => 'heading',
                    'default'       => '',
                ),

                'min_order_amount' => array(
                    'title'      => esc_html__( 'Minimum Order Amount to Claim Refund', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwcnumber',
                    'default'    => '',
                    'name'       => 'arwc_settings[min_order_amount]',
                    'desc'       => esc_html__( 'Set a minimum order total required to submit a refund request.', 'advanced-refunds-for-woocommerce' ),
                ),

                'disabled_user_roles' => array(
                    'title'      => esc_html__( 'Disable Refund for User Role(s)', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwcselect2',
                    'default'    => array(),
                    'name'       => 'arwc_settings[disabled_user_roles]',
                    'options'    => wp_roles()->get_names(),
                    'multiple'   => true,
                    'placeholder'=> esc_html__( 'Select user roles...', 'advanced-refunds-for-woocommerce' ),
                    'desc'       => esc_html__( 'Select user roles who are not allowed to request refunds.', 'advanced-refunds-for-woocommerce' ),
                ),
                
            );

            return apply_filters( 'arwc_general_fields', $fields );
        }

        /**
         * Generates the settings fields related to coupon configuration for refunds.
         *
         * @return array The settings fields for coupon code generation.
         */
        public static function coupons_field() {

            $fields = array(

                'coupon_type' => array(
                    'title'      => esc_html__( 'Coupon Code Type', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwcselect',
                    'default'    => 'alphanumeric',
                    'name'       => 'arwc_settings[coupon_type]',
                    'options'    => array(
                        'alphanumeric'  => esc_html__( 'Alphanumeric', 'advanced-refunds-for-woocommerce' ),
                        'numeric'       => esc_html__( 'Numeric', 'advanced-refunds-for-woocommerce' ),
                    ),
                    'desc'       => esc_html__( 'Select the type of coupon code to generate on refund.', 'advanced-refunds-for-woocommerce' ),
                ),

                'coupon_length'  => array(
                    'title'      => esc_html__( 'Coupon Code Length', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwcnumber',
                    'default'    => 6,
                    'name'       => 'arwc_settings[coupon_length]',
                    'desc'       => esc_html__( 'Set the length of the generated coupon code.', 'advanced-refunds-for-woocommerce' ),
                ),

                'coupon_prefix'  => array(
                    'title'      => esc_html__( 'Coupon Code Prefix', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwctext',
                    'default'    => '',
                    'name'       => 'arwc_settings[coupon_prefix]',
                    'desc'       => esc_html__( 'Add a prefix to the generated coupon code (e.g., RFND-).', 'advanced-refunds-for-woocommerce' ),
                ),

                'coupon_suffix'  => array(
                    'title'      => esc_html__( 'Coupon Code Suffix', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwctext',
                    'default'    => '',
                    'name'       => 'arwc_settings[coupon_suffix]',
                    'desc'       => esc_html__( 'Add a suffix to the generated coupon code.', 'advanced-refunds-for-woocommerce' ),
                ),

                'coupon_expiry_days' => array(
                    'title'      => esc_html__( 'Coupon Expiry (in Days)', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwcnumber',
                    'default'    => 30,
                    'name'       => 'arwc_settings[coupon_expiry_days]',
                    'desc'       => esc_html__( 'Number of days after which the coupon will expire.', 'advanced-refunds-for-woocommerce' ),
                ),

            );

            return apply_filters( 'arwc_coupons_fields', $fields );
        }

        /**
         * Generates the settings fields for My Account page configuration.
         *
         * @return array The settings fields related to My Account endpoints.
         */
        public static function account_field() {

            $fields = array(

                'refund_request_tab_title' => array(
                    'title'      => esc_html__( 'Refund Requests Tab Title', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwctext',
                    'default'    => esc_html__( 'Refund Requests', 'advanced-refunds-for-woocommerce' ),
                    'name'       => 'arwc_settings[refund_request_tab_title]',
                    'desc'       => esc_html__( 'This is the label shown on the My Account menu for the refund request tab.', 'advanced-refunds-for-woocommerce' ),
                ),
                
                'refund_request_endpoint' => array(
                    'title'      => esc_html__( 'Refund Requests Endpoint', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwctext',
                    'default'    => 'refund-request',
                    'name'       => 'arwc_settings[refund_request_endpoint]',
                    'desc'       => esc_html__( 'Slug for the refund request endpoint (e.g., yoursite.com/my-account/refund-request).', 'advanced-refunds-for-woocommerce' ),
                ),

                'view_refund_endpoint' => array(
                    'title'      => esc_html__( 'View Refund Requests Endpoint', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwctext',
                    'default'    => 'view-refunds',
                    'name'       => 'arwc_settings[view_refund_endpoint]',
                    'desc'       => esc_html__( 'Slug for viewing submitted refund requests (e.g., yoursite.com/my-account/view-refunds).', 'advanced-refunds-for-woocommerce' ),
                ),

                'enable_conversation' => array(
                    'title'      => esc_html__( 'Enable Refund Conversations', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwcswitch',
                    'default'    => 'yes',
                    'name'       => 'arwc_settings[enable_conversation]',
                    'desc'       => esc_html__( 'Allow conversation thread between customer and admin on refund request.', 'advanced-refunds-for-woocommerce' ),
                ),

            );

            return apply_filters( 'arwc_account_fields', $fields );
        }

        /**
         * Generates the settings fields for the refund request form display.
         *
         * @return array The settings fields for refund form configuration.
         */
        public static function form_field() {

            $fields = array(

                'show_form_popup' => array(
                    'title'      => esc_html__( 'Show Refund Form in Popup', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwcswitch',
                    'default'    => 'no',
                    'name'       => 'arwc_settings[show_form_popup]',
                    'desc'       => esc_html__( 'Display the refund form in a popup modal instead of a separate page.', 'advanced-refunds-for-woocommerce' ),
                ),

                'refund_reason' => array(
                    'title'      => esc_html__( 'Refund Reasons', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwctextarea',
                    'default'    => "Product damaged | Wrong item delivered | Quality not as expected",
                    'name'       => 'arwc_settings[refund_reason]',
                    'desc'       => esc_html__( 'Enter possible refund reasons separated by a pipe (|). These will appear as selectable options for the customer.', 'advanced-refunds-for-woocommerce' ),
                ),
            );

            return apply_filters( 'arwc_form_fields', $fields );
        }  

         /**
         * Generates the settings fields for the localization display.
         *
         * @return array The settings fields for localization configuration.
         */
        public static function localization_field() {

            $fields = array(

                'refund_form_title' => array(
                    'title'      => esc_html__( 'Refund Form & Popup Title', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwctext',
                    'default'    => esc_html__( 'Request Refund', 'advanced-refunds-for-woocommerce' ),
                    'name'       => 'arwc_settings[refund_form_title]',
                    'desc'       => esc_html__( 'Set the heading/title shown at the top of the refund form.', 'advanced-refunds-for-woocommerce' ),
                ),

                'refund_button' => array(
                    'title'      => esc_html__( 'Request Refund Button', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwctext',
                    'default'    => esc_html__( 'Request Refund', 'advanced-refunds-for-woocommerce' ),
                    'name'       => 'arwc_settings[refund_button]',
                    'desc'       => esc_html__( 'Customize the text displayed on the Request Refund button.', 'advanced-refunds-for-woocommerce' ),
                ),

                'view_request_button' => array(
                    'title'      => esc_html__( 'View Request Button', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwctext',
                    'default'    => esc_html__( 'View Request', 'advanced-refunds-for-woocommerce' ),
                    'name'       => 'arwc_settings[view_request_button]',
                    'desc'       => esc_html__( 'Customize the text displayed on the View Request button.', 'advanced-refunds-for-woocommerce' ),
                ),

                'submit_button' => array(
					'title'      => esc_html__( 'Submit Request Button', 'advanced-refunds-for-woocommerce' ),
					'field_type' => 'arwctext',
					'default'    => esc_html__( 'Submit Request', 'advanced-refunds-for-woocommerce' ),
					'name'       => 'arwc_settings[submit_button]',
					'desc'       => esc_html__( 'Customize the text displayed on the Submit Request button in the refund form.', 'advanced-refunds-for-woocommerce' ),
				),

                'success_message' => array(
                    'title'      => esc_html__( 'Refund Request Success Message', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwctext',
                    'default'    => 'Refund request submitted successfully.',
                    'name'       => 'arwc_settings[success_message]',
                    'desc'       => esc_html__( 'Success message shown after submitting a refund request.', 'advanced-refunds-for-woocommerce' ),
                ),

                'no_refund_requests_message' => array(
                    'title'      => esc_html__( 'No Refund Requests Message', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwctext',
                    'default'    => 'You have not submitted any refund requests yet.',
                    'name'       => 'arwc_settings[no_refund_requests_message]',
                    'desc'       => esc_html__( 'Message to show when a user has not submitted any refund requests.', 'advanced-refunds-for-woocommerce' ),
                ),

                'max_file_error' => array(
                    'title'      => esc_html__( 'Max File Error Message', 'advanced-refunds-for-woocommerce' ),
                    'field_type' => 'arwctext',
                    'default'    => esc_html__( 'Maximum file size exceeded.', 'advanced-refunds-for-woocommerce' ),
                    'name'       => 'arwc_settings[max_file_error]',
                    'desc'       => esc_html__( 'Shown when an uploaded file exceeds the allowed size in the refund form.', 'advanced-refunds-for-woocommerce' ),
                ),
            );

            return apply_filters( 'arwc_localization_fields', $fields );
        }
    }

endif;
