<?php
/**
 * Public Facing Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class GC_Public {
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'enqueue_public_scripts'));
        add_shortcode('gc_verification_form', array($this, 'verification_form_shortcode'));
    }

    public function enqueue_public_scripts() {
        if ($this->is_certificate_page()) {
            wp_enqueue_style('gc-public-css', GC_PLUGIN_URL . 'assets/css/public.css', array(), GC_VERSION);
            wp_enqueue_script('gc-public-js', GC_PLUGIN_URL . 'assets/js/public.js', array('jquery'), GC_VERSION, true);
        }
    }

    private function is_certificate_page() {
        return (get_query_var('certificate_verify') || 
                get_query_var('certificate_view') || 
                get_query_var('certificate_download'));
    }

    public function verification_form_shortcode($atts) {
        ob_start();
        ?>
        <div class="gc-verification-form-container">
            <form method="get" action="<?php echo home_url('/certificate-verify/'); ?>" class="gc-verification-form">
                <div class="gc-form-group">
                    <label for="gc_ref"><?php _e('Enter Certificate Reference Number:', 'gemstone-certificate'); ?></label>
                    <input type="text" 
                           id="gc_ref" 
                           name="ref" 
                           placeholder="GC-XXXXXXXXXX-XXXXXX" 
                           required 
                           class="gc-ref-input" />
                </div>
                <button type="submit" class="gc-submit-button">
                    <?php _e('Verify Certificate', 'gemstone-certificate'); ?>
                </button>
            </form>
        </div>
        <?php
        return ob_get_clean();
    }
}