<?php 
// Prevent direct access.
if ( ! defined( 'ABSPATH' ) ) exit;

printf(
    wp_kses_post(
        
        /* translators: 1: Refund ID, 2: Order ID, 3: Date, 4: Status */
        __(
            'Refund Request #<strong class="arwc-text">%1$s</strong> for Order #<strong class="arwc-text">%2$s</strong> was initiated on <strong class="arwc-text">%3$s</strong> and is currently <strong class="arwc-text">%4$s</strong>.',
            'advanced-refunds-for-woocommerce'
        )
    ),
    esc_html( $refund_id ),
    esc_html( $order_id ),
    esc_html( $date ),
    esc_html( $label )
);

?>

<h2><?php echo esc_html__( 'Refund Details', 'advanced-refunds-for-woocommerce' ); ?></h2>

<table class="shop_table shop_table_responsive request_orders">
    <tbody>
        <tr>
            <th><?php esc_html_e( 'Order ID', 'advanced-refunds-for-woocommerce' ); ?></th>
            <td><a href="<?php echo esc_url( $order_url ); ?>">#<?php echo esc_html( $order ? $order->get_id() : '-' ); ?></td>
        </tr>
        <tr>
            <th><?php esc_html_e( 'Status', 'advanced-refunds-for-woocommerce' ); ?></th>
            <td><?php echo esc_html( $label ); ?></td>
        </tr>
        <tr>
            <?php if ( $refund_label ) : ?>
                <th><?php esc_html_e( 'Refund Type', 'advanced-refunds-for-woocommerce' ); ?></th>
                <td><?php echo esc_html( $refund_label ); ?></td>
            <?php endif; ?>
        </tr>
        <tr>
            <th><?php esc_html_e( 'Method', 'advanced-refunds-for-woocommerce' ); ?></th>
            <td><?php echo esc_html( $reason ); ?></td>
        </tr>
        <tr>
            <th><?php esc_html_e( 'Reason', 'advanced-refunds-for-woocommerce' ); ?></th>
            <td><?php echo esc_html( $message ); ?></td>
        </tr>
    </tbody>
</table>

<h2><?php esc_html_e( 'Refund totals', 'advanced-refunds-for-woocommerce' ); ?></h2>

<table class="shop_table shop_table_responsive refund_totals">
    <thead>
        <tr>
            <th><?php esc_html_e( 'Product', 'advanced-refunds-for-woocommerce' ); ?></th>
            <th><?php esc_html_e( 'Total', 'advanced-refunds-for-woocommerce' ); ?></th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ( $items as $item ) : 
            $product = $item['product']; ?>
            <tr>
                <td>
                    <?php if ( $product && $product->is_visible() ) : ?>
                        <a href="<?php echo esc_url( get_permalink( $product->get_id() ) ); ?>">
                            <?php echo esc_html( $item['name'] ); ?>
                        </a>
                    <?php else : ?>
                        <?php echo esc_html( $item['name'] ); ?>
                    <?php endif; ?>
                    × <?php echo esc_html( $item['qty'] ); ?>
                </td>
                <td><?php echo wp_kses_post( wc_price( $item['total_tax'] ) ); ?></td>
            </tr>
        <?php endforeach; ?>
        <tr>
            <th><?php esc_html_e( 'Subtotal:', 'advanced-refunds-for-woocommerce' ); ?></th>
            <td><?php echo wp_kses_post( wc_price( $total - $tax ) ); ?></td>
        </tr>
        <tr>
            <th><?php esc_html_e( 'Tax:', 'advanced-refunds-for-woocommerce' ); ?></th>
            <td><?php echo wp_kses_post( wc_price( $tax ) ); ?></td>
        </tr>
        <tr>
            <th><?php esc_html_e( 'Total:', 'advanced-refunds-for-woocommerce' ); ?></th>
            <td>
                <?php  
                $order_refunded  = isset( $order ) && is_object( $order ) ? (float) $order->get_total_refunded() : 0;
                $order_remaining = max( 0, $total - $order_refunded );

                if ( $order_refunded > 0 ) :
                    echo wp_kses_post( '<del>' . wp_kses_post( wc_price( $total ) ) . '</del> ' . wp_kses_post( wc_price( $order_remaining ) ) );
                else :
                    echo wp_kses_post( wc_price( $total ) );
                endif;
                ?>
            </td>
        </tr>
    </tbody>
</table>

<?php if( isset( $settings[ 'enable_conversation' ] ) && $settings[ 'enable_conversation' ] === 'yes' ) : ?>
    <h2><?php esc_html_e( 'Conversation', 'advanced-refunds-for-woocommerce' ); ?></h2>
    <div class="arwc-chat-wrapper">
        <?php if ( ! empty( $conversation ) && is_array( $conversation ) ) : ?>
            <?php foreach ( $conversation as $msg ) :
                $sender_class = $msg['role'] === 'admin' ? 'admin' : 'user'; ?>
                <div class="arwc-message <?php echo esc_attr( $sender_class ); ?>">
                    <?php echo esc_html( $msg['body'] ); ?>
                    <?php if ( ! empty( $msg['attachments'] ) && is_array( $msg['attachments'] ) ) : ?>
                        <div class="arwc-message-attachments">
                            <?php foreach ( $msg['attachments'] as $file ) : 
                                $url   = isset( $file['url'] ) ? $file['url'] : '';
                                $name  = isset( $file['name'] ) ? $file['name'] : '';
                                $type  = isset( $file['type'] ) ? $file['type'] : '';
                                $image = preg_match( '/\.(jpg|jpeg|png|gif|webp|svg)$/i', $url );
                                $pdf   = preg_match( '/\.pdf$/i', $url );
                            ?>
                            <div class="arwc-attachment-item">
                                <?php if ( $image ) : ?>
                                    <a href="<?php echo esc_url( $url ); ?>" target="_blank">
                                        <img src="<?php echo esc_url( $url ); ?>" alt="<?php echo esc_attr( $name ); ?>" />
                                    </a>
                                <?php elseif ( $pdf ) : ?>
                                    <a href="<?php echo esc_url( $url ); ?>" target="_blank" class="arwc-pdf-link">
                                        <img class="arwc-pdf-icon" src="<?php echo esc_url( ARWC_URL . 'assets/img/pdf-icon.png'); ?>" />
                                        <span class="arwc-pdf-name"><?php echo esc_html( $name ); ?></span>
                                    </a>
                                <?php else : ?>
                                    <a href="<?php echo esc_url( $url ); ?>" target="_blank"><?php echo esc_html( $name ); ?></a>
                                <?php endif; ?>
                            </div>

                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <span class="arwc-message-time">
                        <?php 
                            $timestamp = strtotime( $msg['time'] );
                            echo esc_html( gmdate( 'M d, g:i A', $timestamp ) ); 
                        ?>
                    </span>

                </div>
            <?php endforeach; ?>
        <?php else : ?>
            <p class="arwc_no-message"><?php esc_html_e( 'No messages yet.', 'advanced-refunds-for-woocommerce' ); ?></p>
        <?php endif; ?> 
    </div>

    <div id="arwc-refund-message-form">

        <div class="arwc-file-previews">
            <div class="arwc-preview-item" style="display:none;">
                <img src="" alt="">
                <embed src="" type="application/pdf" style="display:none;">
                <span class="arwc-preview-remove">&times;</span>
            </div>
        </div>

        <form action="#" method="post" class="arwc_conversation-from"  enctype="multipart/form-data">  
            <input type="hidden" name="refund_id" value="<?php echo esc_attr( $refund_id ); ?>">

            <span class="arwc-file-previews"></span>
            <input type="search" name="arwc_refund_message" placeholder="Write a message..." class="arwc-message-field" />

            <label for="file-upload" class="arwc-file-label">📎</label>
            <input type="file" id="file-upload" name="arwc_conversation_files[]" class="arwc-message-files" accept="image/*,application/pdf" multiple />

            <input type="submit" class="btn arwc-message-submit" value="Send">
        </form>
    </div>
<?php endif; ?>