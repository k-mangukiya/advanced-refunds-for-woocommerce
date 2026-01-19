<?php
/**
 * Register Refund Request CPT and statuses for ARWC plugin
 */

if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Prevent direct access to this file.
 * This file is part of the Advanced Refunds for WooCommerce plugin.
 * It handles the registration of the Refund Request Custom Post Type and its statuses.
 */
if( ! class_exists( 'ARWC_Refund_CPT' ) ) :

    /**
     * Class ARWC_Refund_CPT
     *
     * Handles the registration of the Refund Request Custom Post Type and its statuses.
     */
    class ARWC_Refund_CPT {

        /**
         * Constructor for the ARWC_Refund_CPT class.
         * Hooks into WordPress to register the custom post type and statuses.
         */
        public function __construct() {
            add_action( 'init', array( $this, 'register_refund_cpt' ) );
            add_action( 'init', array( $this, 'register_refund_statuses' ) );
            add_action( 'init', array( $this, 'flush_rules' ), 99 );
            add_filter( 'manage_arwc_refund_posts_columns', [ $this, 'add_columns' ] );
            add_action( 'manage_arwc_refund_posts_custom_column', [ $this, 'render_column_data' ], 10, 2 );
            add_filter( 'add_menu_classes', [$this, 'refund_counts']);
        }

        // Post status is now updated where the full post save occurs (see class-arwc-refund-metabox.php)

        public function refund_counts( $menu ) {
            global $submenu;

            $new_posts = get_posts( array(
                'post_type'      => 'arwc_refund',
                'post_status'    => 'arwc-new',
                'numberposts'    => -1,
                'fields'         => 'ids', 
            ) );

            $new_count = is_array( $new_posts ) ? count( $new_posts ) : 0;

            if ( $new_count > 0 && isset( $menu ) ) :
                foreach ( $menu as $key => $value ) :
                    if ( $value[2] === 'edit.php?post_type=arwc_refund' ) :
                        $menu[$key][0] .= sprintf(
                            '<span class="awaiting-mod update-plugins count-%1$d"><span class="plugin-count">%1$d</span></span>',
                            $new_count
                        );
                    endif;
                endforeach;
            endif;

            return $menu;
        }

        /**
         * Registers the Refund Request Custom Post Type.
         */
        public function register_refund_cpt() {
            $labels = array(
                'name'               => esc_html__( 'Refund Requests', 'advanced-refunds-for-woocommerce' ),
                'singular_name'      => esc_html__( 'Refund Request', 'advanced-refunds-for-woocommerce' ),
                'menu_name'          => esc_html__( 'Refund Requests', 'advanced-refunds-for-woocommerce' ),
                'edit_item'          => esc_html__( 'Edit Refund Request', 'advanced-refunds-for-woocommerce' ),
                'view_item'          => esc_html__( 'View Refund Request', 'advanced-refunds-for-woocommerce' ),
                'all_items'          => esc_html__( 'All Refund Requests', 'advanced-refunds-for-woocommerce' ),
                'not_found'          => esc_html__( 'No Refund Requests found.', 'advanced-refunds-for-woocommerce' ),
                'not_found_in_trash' => esc_html__( 'No Refund Requests found in Trash.', 'advanced-refunds-for-woocommerce' ),
            );

            $args = array(
                'label'               => esc_html__( 'Refund Requests', 'advanced-refunds-for-woocommerce' ),
                'labels'              => $labels,
                'public'              => false,
                'show_ui'             => true,
                'show_in_menu'        => true,
                'menu_icon'           => 'dashicons-money',
                'supports'            => array( 'title' ),
                'capability_type'     => 'post',
                'has_archive'         => false,
                'exclude_from_search' => true,
                'publicly_queryable'  => false,
                'capabilities'        => array( 'create_posts' => 'do_not_allow' ),
                'map_meta_cap'        => true,
            );

            register_post_type( 'arwc_refund', $args );
        }

        /**
         * Registers custom post statuses for the Refund Request CPT.
         */
        public function register_refund_statuses() {

            $statuses = array(
                'new'            => array(
                    'label' => 'New',
                    // translators: %s is the number of refunds in this status.
                    'count' => _n_noop(
                        'New <span class="count">(%s)</span>',
                        'New <span class="count">(%s)</span>',
                        'advanced-refunds-for-woocommerce'
                    ),
                ),
                'processing'     => array(
                    'label' => 'Processing',
                    // translators: %s is the number of refunds in this status.
                    'count' => _n_noop(
                        'Processing <span class="count">(%s)</span>',
                        'Processing <span class="count">(%s)</span>',
                        'advanced-refunds-for-woocommerce'
                    ),
                ),
                'on-hold'        => array(
                    'label' => 'On Hold',
                    // translators: %s is the number of refunds in this status.
                    'count' => _n_noop(
                        'On Hold <span class="count">(%s)</span>',
                        'On Hold <span class="count">(%s)</span>',
                        'advanced-refunds-for-woocommerce'
                    ),
                ),
                'approved'       => array(
                    'label' => 'Approved',
                    // translators: %s is the number of refunds in this status.
                    'count' => _n_noop(
                        'Approved <span class="count">(%s)</span>',
                        'Approved <span class="count">(%s)</span>',
                        'advanced-refunds-for-woocommerce'
                    ),
                ),
                'rejected'       => array(
                    'label' => 'Rejected',
                    // translators: %s is the number of refunds in this status.
                    'count' => _n_noop(
                        'Rejected <span class="count">(%s)</span>',
                        'Rejected <span class="count">(%s)</span>',
                        'advanced-refunds-for-woocommerce'
                    ),
                ),
                'coupon-offered' => array(
                    'label' => 'Coupon Offered',
                    // translators: %s is the number of refunds in this status.
                    'count' => _n_noop(
                        'Coupon Offered <span class="count">(%s)</span>',
                        'Coupon Offered <span class="count">(%s)</span>',
                        'advanced-refunds-for-woocommerce'
                    ),
                ),
            );

            foreach ( $statuses as $key => $data ) :
                register_post_status( 'arwc-' . $key, array(
                    'label'                     => esc_html( $data['label'], 'advanced-refunds-for-woocommerce' ),
                    'public'                    => true,
                    'exclude_from_search'       => true,
                    'show_in_admin_all_list'    => true,
                    'show_in_admin_status_list' => true,
                    'label_count'               => $data['count'],
                ));
            endforeach;
        }


        /**
         * Flush rewrite rules once after CPT is registered.
         */
        public function flush_rules() {
            if ( get_option( 'arwc_flush_rewrite_rules', true ) ) :
                flush_rewrite_rules();
                update_option( 'arwc_flush_rewrite_rules', false );
            endif;
        }

        /**
         * Adds custom columns to the Refund Request CPT list table.
         */
        public function add_columns( $columns ) {
            unset( $columns['date'] );

            $columns['request_id'] = esc_html__( 'Request ID', 'advanced-refunds-for-woocommerce' );
            $columns['status']     = esc_html__( 'Status', 'advanced-refunds-for-woocommerce' );
            $columns['reason']     = esc_html__( 'Reason', 'advanced-refunds-for-woocommerce' );
            $columns['amount']     = esc_html__( 'Amount', 'advanced-refunds-for-woocommerce' );
            $columns['type']       = esc_html__( 'Type', 'advanced-refunds-for-woocommerce' );
            $columns['submitted']  = esc_html__( 'Submitted', 'advanced-refunds-for-woocommerce' );

            return $columns;
        }

        /**
         * Renders custom column data.
         */
        public function render_column_data( $column, $post_id ) {
            switch ( $column ) :

                case 'request_id':
                    $order_id      = get_post_meta( $post_id, 'arwc_order_id', true );
                    $customer_name = '';

                    if ( $order_id && ( $order = wc_get_order( $order_id ) ) ) :
                        $customer_name = $order->get_formatted_billing_full_name();
                    endif;

                    $link   = admin_url( 'post.php?post=' . absint( $post_id ) . '&action=edit' );
                    if ( $post_id ) :
                        echo '<a href="' . esc_url( $link ) . '"><b>Refund #' . esc_html( $post_id ) . ' ' . ( $customer_name ? esc_html( $customer_name ) : esc_html__( 'Guest', 'advanced-refunds-for-woocommerce' ) ) . '</b></a>';
                    else :
                        echo '-';
                    endif;
                    break;

                case 'status':
                    $status = get_post_meta( $post_id, 'arwc_order_status', true );
                    $refund_label = ucwords( str_replace( '-', ' ', $status ) );
                    echo '<span class="arwc-status arwc-status-' . esc_attr( $status ) . '">' . esc_html( $refund_label ) . '</span>';
                    break;

                case 'reason':
                    echo esc_html( get_post_meta( $post_id, 'arwc_refund_reason', true ) );
                    break;

                case 'amount':
                    $order_id = get_post_meta($post_id, 'arwc_order_id', true);
                    $order    = wc_get_order($order_id);
                    $refunded = $order ? $order->get_total_refunded() : 0;
                
                    if ($refunded > 0) :
                        echo wp_kses_post(wc_price($refunded));
                        break;
                    endif;
                
                    $requested       = get_post_meta($post_id, 'arwc_refund_amount', true);
                    $arwc_settings   = get_option('arwc_settings', []);
                    $refund_with_tax = $arwc_settings['refund_with_tax'] ?? 'yes';
                
                    if ('no' === $refund_with_tax && $order) :
                        $requested = $order->get_subtotal() * ($requested / $order->get_total());
                    endif;
                
                    echo wp_kses_post(wc_price($requested));
                    break;
                    
                case 'type':
                    $refund_type = get_post_meta( $post_id, 'arwc_refund_type', true );
                    echo esc_html( $refund_type ? ucwords( str_replace( '-', ' ', $refund_type ) ) : '-' );
                    break;

                case 'submitted':
                    $post_time = get_post_time( 'U', true, $post_id );
                    echo sprintf(
                        // translators: %s is a human-readable time
                        esc_html__( '%s ago', 'advanced-refunds-for-woocommerce' ),
                        esc_html( human_time_diff( $post_time, current_time( 'timestamp' ) ) )
                    );
                    break;

            endswitch;
        }
    }

    new ARWC_Refund_CPT();
endif;
