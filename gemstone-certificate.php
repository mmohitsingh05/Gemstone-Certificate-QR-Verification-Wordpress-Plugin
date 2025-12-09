<?php
/**
 * Plugin Name: Gemstone Certificate Generator
 * Plugin URI: https://yourwebsite.com
 * Description: Generate certificates for gemstones with QR codes and verification system
 * Version: 1.0.0
 * Author: Your Name
 * Author URI: https://yourwebsite.com
 * Text Domain: gemstone-certificate
 * Domain Path: /languages
 * Requires at least: 5.8
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 */

if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('GC_VERSION', '1.0.0');
define('GC_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('GC_PLUGIN_URL', plugin_dir_url(__FILE__));
define('GC_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Check if WooCommerce is active
if (!in_array('woocommerce/woocommerce.php', apply_filters('active_plugins', get_option('active_plugins')))) {
    add_action('admin_notices', 'gc_woocommerce_missing_notice');
    return;
}

function gc_woocommerce_missing_notice() {
    echo '<div class="error"><p><strong>Gemstone Certificate Generator</strong> requires WooCommerce to be installed and active.</p></div>';
}

// Include required files
require_once GC_PLUGIN_DIR . 'includes/class-gc-database.php';
require_once GC_PLUGIN_DIR . 'includes/class-gc-certificate-types.php';
require_once GC_PLUGIN_DIR . 'includes/class-gc-certificates.php';
require_once GC_PLUGIN_DIR . 'includes/class-gc-product-integration.php';
require_once GC_PLUGIN_DIR . 'includes/class-gc-order-handler.php';
require_once GC_PLUGIN_DIR . 'includes/class-gc-qr-generator.php';
require_once GC_PLUGIN_DIR . 'includes/class-gc-verification.php';
require_once GC_PLUGIN_DIR . 'admin/class-gc-admin-menu.php';
require_once GC_PLUGIN_DIR . 'admin/class-gc-admin-certificate-types.php';
require_once GC_PLUGIN_DIR . 'public/class-gc-public.php';

class Gemstone_Certificate_Plugin {
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->init();
    }

    private function init() {
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));

        // Initialize plugin components
        add_action('plugins_loaded', array($this, 'load_plugin'));
    }

    public function activate() {
        GC_Database::create_tables();
        flush_rewrite_rules();
    }

    public function deactivate() {
        flush_rewrite_rules();
    }

    public function load_plugin() {
        // Load text domain
        load_plugin_textdomain('gemstone-certificate', false, dirname(GC_PLUGIN_BASENAME) . '/languages');

        // Initialize classes
        GC_Admin_Menu::get_instance();
        GC_Product_Integration::get_instance();
        GC_Order_Handler::get_instance();
        GC_Public::get_instance();
        GC_Verification::get_instance();
    }
}

// Initialize the plugin
Gemstone_Certificate_Plugin::get_instance();