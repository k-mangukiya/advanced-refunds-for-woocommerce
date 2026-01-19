<?php
// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) exit;

if ( ! class_exists( 'ARWC_File_Uploader' ) ) :

class ARWC_File_Uploader {

    /**
     * Max file size in bytes.
     *
     * @var int
     */
    private $max_file_size = 5 * 1024 * 1024; // 5MB

    /**
     * Handle file uploads.
     *
     * @param string $field_name Input field name.
     * @return array Uploaded file info.
     */
    public function handle_file_uploads( $field_name = 'refund_attachment' ) {

        if ( ! isset( $_POST['nonce'] ) || ! 
            wp_verify_nonce( 
                sanitize_text_field( wp_unslash( $_POST['nonce'] ) ),
                'arwc_nonce' 
            )
        ) :
            return;
        endif;

        $uploaded_files = [];

        if ( empty( $_FILES[ $field_name ]['name'][0] ) ) :
            return $uploaded_files;
        endif;

        if ( ! function_exists('wp_handle_upload') ) :
            require_once ABSPATH . 'wp-admin/includes/file.php';
        endif;

        $files  = $_FILES[ $field_name ];

        foreach ( $files['name'] as $i => $name ) :
            if ( empty( $name ) ) continue;

            // Size check
           if ( $files['size'][$i] > $this->max_file_size ) :
                $settings       = get_option( 'arwc_settings', [] );
                $error_message  = ! empty( $settings['max_file_error'] ) ? $settings['max_file_error'] : esc_html__( 'Maximum file size exceeded.', 'advanced-refunds-for-woocommerce' );

                wp_send_json_error(array(
                    'message' => esc_html( $error_message )
                ));
            endif;

            // Upload
            $file_array = array(
                'name'     => $name,
                'type'     => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error'    => $files['error'][$i],
                'size'     => $files['size'][$i],
            );

            $result = wp_handle_upload( $file_array, ['test_form' => false] );

            if ( isset( $result['error'] ) ) :
                $message = esc_html__( 'Error uploading file ' , 'advanced-refunds-for-woocommerce' ) . $name;
                wp_send_json_error( array( 'message' => $message ) );
            endif;

            $uploaded_files[] = array(
                'name' => $name,
                'url'  => $result['url'],
                'path' => $result['file'],
            );
        endforeach;

        return $uploaded_files;
    }
}

endif;
