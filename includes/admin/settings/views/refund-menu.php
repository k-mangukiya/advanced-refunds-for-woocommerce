<?php 
// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

?>
<div class="cosmic_page cosmic_settings_page wrap">

    <h2 class="arwc_notice_wrapper"></h2>

    <!-- Navigation tabs for plugin settings -->
    <div class="cosmic_settings_page_nav">
        <h2 class="nav-tab-wrapper">

            <!-- General settings tab -->
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=cosmic-arwc&tab=general' ) ); ?>" 
               class="<?php echo esc_attr( $active_tab === 'general' ? 'nav-tab nav-tab-active' : 'nav-tab' ); ?>">
                <img src="<?php echo esc_url( ARWC_URL . 'assets/img/setting.svg'); ?>" />
                <?php esc_html_e( 'General', 'advanced-refunds-for-woocommerce' ); ?>
            </a>

            <!-- Offer Coupons Setting tab -->
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=cosmic-arwc&tab=coupons' ) ); ?>" 
                class="<?php echo esc_attr( $active_tab === 'coupons' ? 'nav-tab nav-tab-active' : 'nav-tab' ); ?>" >
                <img src="<?php echo esc_url( ARWC_URL . 'assets/img/offer-coupons.svg'); ?>" />
                <?php esc_html_e( 'Offer Coupons', 'advanced-refunds-for-woocommerce' ); ?>
            </a>

            <!-- My Account settings tab -->
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=cosmic-arwc&tab=account' ) ); ?>" 
               class="<?php echo esc_attr( $active_tab === 'account' ? 'nav-tab nav-tab-active' : 'nav-tab' ); ?>">
                <img src="<?php echo esc_url( ARWC_URL . 'assets/img/account.svg'); ?>" />
                <?php esc_html_e( 'My Account', 'advanced-refunds-for-woocommerce' ); ?>
            </a>            

            <!-- Refund Form settings tab -->
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=cosmic-arwc&tab=refund-form' ) ); ?>" 
               class="<?php echo esc_attr( $active_tab === 'refund-form' ? 'nav-tab nav-tab-active' : 'nav-tab' ); ?>">
                <img src="<?php echo esc_url( ARWC_URL . 'assets/img/refund.svg'); ?>" />
                <?php esc_html_e( 'Refund Form', 'advanced-refunds-for-woocommerce' ); ?>
            </a>

            <!-- Localization settings tab -->
            <a href="<?php echo esc_url( admin_url( 'admin.php?page=cosmic-arwc&tab=localization' ) ); ?>" 
               class="<?php echo esc_attr( $active_tab === 'localization' ? 'nav-tab nav-tab-active' : 'nav-tab' ); ?>">
                <img src="<?php echo esc_url( ARWC_URL . 'assets/img/localization.svg'); ?>" />
                <?php esc_html_e( 'Localization', 'advanced-refunds-for-woocommerce' ); ?>
            </a>

        </h2>
    </div>

    <!-- Content area for the active settings tab -->
    <div class="cosmic_settings_page_content">
        <?php
        // Load the content for the currently active tab dynamically.
        require_once ARWC_PATH . 'includes/admin/settings/views/' . $active_tab . '.php';
        ?>
    </div>
</div>
