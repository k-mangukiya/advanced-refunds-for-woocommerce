<?php 

if ( ! defined( 'ABSPATH' ) ) exit;

return apply_filters(
    'arwc_default_options',
    array(
        'arwc_settings'     => array(
            'enable'                        => 'yes',
            'allowed_status'                => array( 'wc-completed' ),
            'refund_days'                   => 30,
            'allow_partial'                 => 'no',
            'refund_with_tax'               => 'no',
            'auto_refund'                   => 'no',
            'restock_items'                 => 'no',   
            'min_order_amount'              => 0,
            'disabled_user_roles'           => array(),
            'coupon_type'                   => 'alphanumeric',
            'coupon_length'                 => 6,
            'coupon_prefix'                 => '',
            'coupon_suffix'                 => '',  
            'coupon_expiry_days'            => 30,
            'refund_request_tab_title'      => 'Refund Requests',
            'refund_request_endpoint'       => 'refund-request',
            'view_refund_endpoint'          => 'view-refunds',
            'enable_conversation'           => 'yes',
            'show_form_popup'               => 'no',
            'refund_reason'                 => 'Product damaged | Wrong item delivered | Quality not as expected',
            'refund_form_title'             => 'Request Refund',
            'refund_button'                 => 'Request Refund',
            'view_request_button'           => 'View Request',
            'succes_message'                => 'Refund request submitted successfully.',
            'no_refund_requests_message'    => 'You have not submitted any refund requests yet.',
            'max_file_error'                => 'Maximum file size exceeded.',

        ),
    )
);