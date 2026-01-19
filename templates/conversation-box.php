<?php
/**
 * Refund Conversation Box
 *
 * @package Advanced_Refunds_For_WooCommerce
 * @var array $messages
 * @var int   $post_id
 */

if ( ! defined( 'ABSPATH' ) ) exit; 
?>

<div class="arwc-refund-conversation">
	<?php if ( empty( $messages ) ) : ?>
		<div class="arwc-refund-chat-message arwc-placeholder-message">
			<div class="arwc-message-content"><?php esc_html_e( 'Start the conversation from here...', 'advanced-refunds-for-woocommerce' ); ?></div>
		</div>
	<?php else : ?>
		<?php foreach ( $messages as $msg ) :
			$class = $msg['role'] === 'admin' ? 'arwc-receiver' : 'arwc-sender'; ?>
			<div class="arwc-refund-chat-message <?php echo esc_attr( $class ); ?>">
				<div class="arwc-message-content"><?php echo esc_html( $msg['body'] ); ?></div>
				<?php if ( ! empty( $msg['attachments'] ) && is_array( $msg['attachments'] ) ) : ?>
					<div class="arwc-message-attachments">
						<?php foreach ( $msg['attachments'] as $file ) : ?>
							<?php 
								$url 	= isset( $file['url'] ) ? $file['url'] : '';
								$name 	= isset( $file['name'] ) ? $file['name'] : '';
								$image 	= preg_match( '/\.(jpg|jpeg|png|gif|webp|svg)$/i', $url );
                                $pdf   	= preg_match( '/\.pdf$/i', $url );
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
	<?php endif; ?>
</div>

<div class="arwc-file-previews">
    <div class="arwc-preview-item" style="display:none;">
        <img src="" alt="">
        <embed src="" type="application/pdf" style="display:none;">
        <span class="arwc-preview-remove">&times;</span>
    </div>
</div>

<div class="arwc-message-fields">
	<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" id="arwc-refund-message-form" class="arwc-conversation-form" enctype="multipart/form-data">
		<input type="hidden" name="refund_id" value="<?php echo esc_attr( $post_id ); ?>">
		<input type="text" name="arwc_admin_message" class="arwc-message-field" placeholder="Type a reply..." />
		
		<label for="file-upload" class="arwc-file-label">📎</label>
		<input type="file" id="file-upload" name="arwc_conversation_files[]" class="arwc-message-files" accept="image/*,application/pdf" multiple />

		<input type="submit" class="btn arwc-message-submit" value="<?php esc_attr_e( 'Send', 'advanced-refunds-for-woocommerce' ); ?>">

	</form>
</div>
