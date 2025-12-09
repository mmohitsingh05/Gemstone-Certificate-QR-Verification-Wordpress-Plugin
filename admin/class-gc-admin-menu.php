<?php
/**
 * Admin Menu Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class GC_Admin_Menu {
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
    }

    public function add_admin_menu() {
        add_menu_page(
            __('Gemstone Certificate', 'gemstone-certificate'),
            __('Gemstone Certificate', 'gemstone-certificate'),
            'manage_woocommerce',
            'gemstone-certificate',
            array($this, 'display_dashboard'),
            'dashicons-awards',
            56
        );

        add_submenu_page(
            'gemstone-certificate',
            __('Dashboard', 'gemstone-certificate'),
            __('Dashboard', 'gemstone-certificate'),
            'manage_woocommerce',
            'gemstone-certificate',
            array($this, 'display_dashboard')
        );

        add_submenu_page(
            'gemstone-certificate',
            __('Certificate Types', 'gemstone-certificate'),
            __('Certificate Types', 'gemstone-certificate'),
            'manage_woocommerce',
            'gc-certificate-types',
            array('GC_Admin_Certificate_Types', 'display_page')
        );

        add_submenu_page(
            'gemstone-certificate',
            __('All Certificates', 'gemstone-certificate'),
            __('All Certificates', 'gemstone-certificate'),
            'manage_woocommerce',
            'gc-all-certificates',
            array($this, 'display_all_certificates')
        );

        add_submenu_page(
            'gemstone-certificate',
            __('Settings', 'gemstone-certificate'),
            __('Settings', 'gemstone-certificate'),
            'manage_woocommerce',
            'gc-settings',
            array($this, 'display_settings')
        );
    }

    public function enqueue_admin_scripts($hook) {
        if (strpos($hook, 'gemstone-certificate') === false && strpos($hook, 'gc-') === false) {
            return;
        }

        wp_enqueue_style('gc-admin-css', GC_PLUGIN_URL . 'assets/css/admin.css', array(), GC_VERSION);
        wp_enqueue_script('gc-admin-js', GC_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), GC_VERSION, true);
        
        wp_localize_script('gc-admin-js', 'gc_admin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('gc_admin_nonce')
        ));
    }

    public function display_dashboard() {
        global $wpdb;
        
        // Get statistics
        $total_certificates = $wpdb->get_var("SELECT COUNT(*) FROM " . GC_Database::get_certificates_table());
        $total_types = $wpdb->get_var("SELECT COUNT(*) FROM " . GC_Database::get_certificate_types_table());
        $recent_certificates = $wpdb->get_results(
            "SELECT * FROM " . GC_Database::get_certificates_table() . " ORDER BY created_at DESC LIMIT 10",
            ARRAY_A
        );

        ?>
        <div class="wrap">
            <h1><?php _e('Gemstone Certificate Dashboard', 'gemstone-certificate'); ?></h1>
            
            <div class="gc-dashboard-stats" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin: 30px 0;">
                <div class="gc-stat-box" style="background: white; padding: 20px; border-left: 4px solid #d4af37; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                    <h3 style="margin: 0 0 10px 0; color: #666;"><?php _e('Total Certificates', 'gemstone-certificate'); ?></h3>
                    <p style="font-size: 36px; margin: 0; color: #d4af37; font-weight: bold;"><?php echo number_format($total_certificates); ?></p>
                </div>
                
                <div class="gc-stat-box" style="background: white; padding: 20px; border-left: 4px solid #0073aa; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                    <h3 style="margin: 0 0 10px 0; color: #666;"><?php _e('Certificate Types', 'gemstone-certificate'); ?></h3>
                    <p style="font-size: 36px; margin: 0; color: #0073aa; font-weight: bold;"><?php echo number_format($total_types); ?></p>
                </div>
                
                <div class="gc-stat-box" style="background: white; padding: 20px; border-left: 4px solid #46b450; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                    <h3 style="margin: 0 0 10px 0; color: #666;"><?php _e('This Month', 'gemstone-certificate'); ?></h3>
                    <p style="font-size: 36px; margin: 0; color: #46b450; font-weight: bold;">
                        <?php 
                        $this_month = $wpdb->get_var("SELECT COUNT(*) FROM " . GC_Database::get_certificates_table() . " WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
                        echo number_format($this_month);
                        ?>
                    </p>
                </div>
            </div>

            <div class="gc-recent-certificates" style="background: white; padding: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1);">
                <h2><?php _e('Recent Certificates', 'gemstone-certificate'); ?></h2>
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php _e('Reference Number', 'gemstone-certificate'); ?></th>
                            <th><?php _e('Order ID', 'gemstone-certificate'); ?></th>
                            <th><?php _e('Product', 'gemstone-certificate'); ?></th>
                            <th><?php _e('Issued Date', 'gemstone-certificate'); ?></th>
                            <th><?php _e('Actions', 'gemstone-certificate'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_certificates)) : ?>
                            <tr>
                                <td colspan="5"><?php _e('No certificates found.', 'gemstone-certificate'); ?></td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($recent_certificates as $cert) : 
                                $product = wc_get_product($cert['product_id']);
                                $product_name = $product ? $product->get_name() : __('N/A', 'gemstone-certificate');
                            ?>
                            <tr>
                                <td><strong><?php echo esc_html($cert['reference_number']); ?></strong></td>
                                <td><a href="<?php echo admin_url('post.php?post=' . $cert['order_id'] . '&action=edit'); ?>">#<?php echo $cert['order_id']; ?></a></td>
                                <td><?php echo esc_html($product_name); ?></td>
                                <td><?php echo date_i18n(get_option('date_format'), strtotime($cert['issued_date'])); ?></td>
                                <td>
                                    <a href="<?php echo home_url('/certificate-view/?ref=' . $cert['reference_number']); ?>" target="_blank" class="button button-small">
                                        <?php _e('View', 'gemstone-certificate'); ?>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="gc-quick-links" style="margin-top: 30px;">
                <h2><?php _e('Quick Links', 'gemstone-certificate'); ?></h2>
                <p>
                    <a href="<?php echo admin_url('admin.php?page=gc-certificate-types'); ?>" class="button button-primary">
                        <?php _e('Manage Certificate Types', 'gemstone-certificate'); ?>
                    </a>
                    <a href="<?php echo admin_url('admin.php?page=gc-all-certificates'); ?>" class="button">
                        <?php _e('View All Certificates', 'gemstone-certificate'); ?>
                    </a>
                    <a href="<?php echo home_url('/certificate-verify/'); ?>" class="button" target="_blank">
                        <?php _e('Verification Page', 'gemstone-certificate'); ?>
                    </a>
                </p>
            </div>
        </div>
        <?php
    }

    public function display_all_certificates() {
        global $wpdb;
        
        $table = GC_Database::get_certificates_table();
        $certificates = $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC", ARRAY_A);

        ?>
        <div class="wrap">
            <h1><?php _e('All Certificates', 'gemstone-certificate'); ?></h1>
            
            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th><?php _e('ID', 'gemstone-certificate'); ?></th>
                        <th><?php _e('Reference Number', 'gemstone-certificate'); ?></th>
                        <th><?php _e('Order ID', 'gemstone-certificate'); ?></th>
                        <th><?php _e('Product', 'gemstone-certificate'); ?></th>
                        <th><?php _e('Certificate Type', 'gemstone-certificate'); ?></th>
                        <th><?php _e('Issued Date', 'gemstone-certificate'); ?></th>
                        <th><?php _e('Actions', 'gemstone-certificate'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($certificates)) : ?>
                        <tr>
                            <td colspan="7"><?php _e('No certificates found.', 'gemstone-certificate'); ?></td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($certificates as $cert) : 
                            $product = wc_get_product($cert['product_id']);
                            $product_name = $product ? $product->get_name() : __('N/A', 'gemstone-certificate');
                            
                            $cert_type = GC_Certificate_Types::get_certificate_type($cert['certificate_type_id']);
                            $cert_type_name = $cert_type ? $cert_type['name'] : __('N/A', 'gemstone-certificate');
                        ?>
                        <tr>
                            <td><?php echo $cert['id']; ?></td>
                            <td><strong><?php echo esc_html($cert['reference_number']); ?></strong></td>
                            <td><a href="<?php echo admin_url('post.php?post=' . $cert['order_id'] . '&action=edit'); ?>">#<?php echo $cert['order_id']; ?></a></td>
                            <td><?php echo esc_html($product_name); ?></td>
                            <td><?php echo esc_html($cert_type_name); ?></td>
                            <td><?php echo date_i18n(get_option('date_format'), strtotime($cert['issued_date'])); ?></td>
                            <td>
                                <a href="<?php echo home_url('/certificate-view/?ref=' . $cert['reference_number']); ?>" target="_blank" class="button button-small">
                                    <?php _e('View', 'gemstone-certificate'); ?>
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    public function display_settings() {
        ?>
        <div class="wrap">
            <h1><?php _e('Gemstone Certificate Settings', 'gemstone-certificate'); ?></h1>
            
            <form method="post" action="options.php">
                <?php
                settings_fields('gc_settings');
                do_settings_sections('gc_settings');
                ?>
                
                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label><?php _e('Certificate Settings', 'gemstone-certificate'); ?></label>
                        </th>
                        <td>
                            <p><?php _e('Certificate settings will be available in future updates.', 'gemstone-certificate'); ?></p>
                        </td>
                    </tr>
                </table>
                
                <?php submit_button(); ?>
            </form>
        </div>
        <?php
    }
}