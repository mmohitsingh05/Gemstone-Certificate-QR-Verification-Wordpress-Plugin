<?php
/**
 * Certificate Verification Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class GC_Verification {
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        add_action('init', array($this, 'add_rewrite_rules'));
        add_action('template_redirect', array($this, 'handle_certificate_pages'));
        add_filter('query_vars', array($this, 'add_query_vars'));
    }

    public function add_rewrite_rules() {
        add_rewrite_rule('^certificate-verify/?', 'index.php?certificate_verify=1', 'top');
        add_rewrite_rule('^certificate-view/?', 'index.php?certificate_view=1', 'top');
        add_rewrite_rule('^certificate-download/?', 'index.php?certificate_download=1', 'top');
    }

    public function add_query_vars($vars) {
        $vars[] = 'certificate_verify';
        $vars[] = 'certificate_view';
        $vars[] = 'certificate_download';
        return $vars;
    }

    public function handle_certificate_pages() {
        global $wp_query;

        // Certificate Verification Page
        if (get_query_var('certificate_verify')) {
            $this->display_verification_page();
            exit;
        }

        // Certificate View Page
        if (get_query_var('certificate_view')) {
            $this->display_certificate_view();
            exit;
        }

        // Certificate Download Page
        if (get_query_var('certificate_download')) {
            $this->download_certificate_pdf();
            exit;
        }
    }

    private function display_verification_page() {
        $reference = isset($_GET['ref']) ? sanitize_text_field($_GET['ref']) : '';
        
        get_header();
        
        echo '<div class="gemstone-certificate-verification" style="max-width: 800px; margin: 50px auto; padding: 20px;">';
        echo '<h1>' . __('Verify Gemstone Certificate', 'gemstone-certificate') . '</h1>';

        if ($reference) {
            $certificate = GC_Certificates::get_certificate_by_reference($reference);
            
            if ($certificate) {
                // Redirect to view page
                wp_redirect(home_url('/certificate-view/?ref=' . $reference));
                exit;
            } else {
                echo '<div class="alert alert-danger" style="padding: 15px; background: #f8d7da; color: #721c24; border-radius: 5px; margin: 20px 0;">';
                echo __('Certificate not found. Please check the reference number and try again.', 'gemstone-certificate');
                echo '</div>';
            }
        }

        echo '<form method="get" action="" style="margin: 30px 0;">';
        echo '<div style="margin-bottom: 15px;">';
        echo '<label for="ref" style="display: block; margin-bottom: 5px; font-weight: bold;">' . __('Enter Reference Number:', 'gemstone-certificate') . '</label>';
        echo '<input type="text" id="ref" name="ref" value="' . esc_attr($reference) . '" style="width: 100%; padding: 10px; font-size: 16px;" placeholder="GC-XXXXXXXXXX-XXXXXX" required />';
        echo '</div>';
        echo '<button type="submit" style="background: #0073aa; color: white; padding: 12px 30px; border: none; border-radius: 5px; font-size: 16px; cursor: pointer;">' . __('Verify Certificate', 'gemstone-certificate') . '</button>';
        echo '</form>';

        echo '</div>';
        
        get_footer();
    }

    private function display_certificate_view() {
        $reference = isset($_GET['ref']) ? sanitize_text_field($_GET['ref']) : '';
        
        if (!$reference) {
            wp_redirect(home_url('/certificate-verify/'));
            exit;
        }

        $certificate = GC_Certificates::get_certificate_by_reference($reference);
        
        if (!$certificate) {
            wp_redirect(home_url('/certificate-verify/?ref=' . $reference));
            exit;
        }

        // Get certificate type
        $certificate_type = GC_Certificate_Types::get_certificate_type($certificate['certificate_type_id']);
        
        get_header();
        
        $this->render_certificate_html($certificate, $certificate_type);
        
        get_footer();
    }

    private function render_certificate_html($certificate, $certificate_type) {
        $qr_url = GC_QR_Generator::get_qr_code_url($certificate['qr_code_path']);
        if (empty($qr_url)) {
            $qr_url = GC_QR_Generator::generate_qr_code_inline($certificate['reference_number']);
        }

        ?>
        <div class="gemstone-certificate-container" style="max-width: 900px; margin: 50px auto; padding: 40px; border: 5px solid #d4af37; background: linear-gradient(to bottom, #ffffff 0%, #f9f9f9 100%); box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
            
            <!-- Header -->
            <div class="certificate-header" style="text-align: center; border-bottom: 3px solid #d4af37; padding-bottom: 30px; margin-bottom: 30px;">
                <h1 style="font-size: 48px; color: #d4af37; margin: 0 0 10px 0; font-family: 'Georgia', serif; text-transform: uppercase; letter-spacing: 3px;">
                    Certificate of Authenticity
                </h1>
                <h2 style="font-size: 28px; color: #333; margin: 0; font-family: 'Georgia', serif;">
                    <?php echo esc_html($certificate_type['name']); ?>
                </h2>
            </div>

            <!-- Certificate Details -->
            <div class="certificate-body" style="padding: 30px 0;">
                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
                    
                    <!-- Left Column: Details -->
                    <div class="certificate-details">
                        <table style="width: 100%; border-collapse: collapse;">
                            <?php
                            if (isset($certificate['certificate_data']) && is_array($certificate['certificate_data'])) {
                                foreach ($certificate['certificate_data'] as $key => $value) {
                                    if (empty($value)) continue;
                                    
                                    $label = ucwords(str_replace('_', ' ', $key));
                                    ?>
                                    <tr style="border-bottom: 1px solid #eee;">
                                        <td style="padding: 15px 10px; font-weight: bold; color: #666; width: 40%;">
                                            <?php echo esc_html($label); ?>:
                                        </td>
                                        <td style="padding: 15px 10px; color: #333;">
                                            <?php echo esc_html($value); ?>
                                        </td>
                                    </tr>
                                    <?php
                                }
                            }
                            ?>
                        </table>
                    </div>

                    <!-- Right Column: QR Code -->
                    <div class="certificate-qr" style="text-align: center;">
                        <div style="border: 3px solid #d4af37; padding: 15px; background: white; display: inline-block;">
                            <img src="<?php echo esc_url($qr_url); ?>" alt="QR Code" style="width: 200px; height: 200px; display: block;" />
                        </div>
                        <p style="margin-top: 15px; font-size: 12px; color: #666;">
                            <?php _e('Scan to verify', 'gemstone-certificate'); ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="certificate-footer" style="text-align: center; border-top: 3px solid #d4af37; padding-top: 30px; margin-top: 30px;">
                <p style="font-size: 18px; color: #333; margin: 0 0 10px 0; font-weight: bold;">
                    <?php _e('Reference Number:', 'gemstone-certificate'); ?>
                </p>
                <p style="font-size: 24px; color: #d4af37; margin: 0 0 20px 0; font-family: 'Courier New', monospace; letter-spacing: 2px;">
                    <?php echo esc_html($certificate['reference_number']); ?>
                </p>
                <p style="font-size: 14px; color: #666; margin: 0;">
                    <?php _e('Issued on:', 'gemstone-certificate'); ?> 
                    <?php echo date_i18n(get_option('date_format'), strtotime($certificate['issued_date'])); ?>
                </p>
                <div style="margin-top: 30px;">
                    <a href="<?php echo esc_url(home_url('/certificate-download/?ref=' . $certificate['reference_number'])); ?>" 
                       class="button" 
                       style="background: #d4af37; color: white; padding: 12px 30px; text-decoration: none; border-radius: 5px; display: inline-block; font-size: 16px;">
                        <?php _e('Download PDF', 'gemstone-certificate'); ?>
                    </a>
                </div>
            </div>
        </div>
        <?php
    }

    private function download_certificate_pdf() {
        $reference = isset($_GET['ref']) ? sanitize_text_field($_GET['ref']) : '';
        
        if (!$reference) {
            wp_die(__('Invalid certificate reference.', 'gemstone-certificate'));
        }

        $certificate = GC_Certificates::get_certificate_by_reference($reference);
        
        if (!$certificate) {
            wp_die(__('Certificate not found.', 'gemstone-certificate'));
        }

        // Check if PDF already exists
        if (!empty($certificate['pdf_path']) && file_exists($certificate['pdf_path'])) {
            $this->serve_pdf($certificate['pdf_path'], $reference);
            return;
        }

        // Generate PDF
        $pdf_path = $this->generate_certificate_pdf($certificate);
        
        if ($pdf_path) {
            // Update certificate with PDF path
            GC_Certificates::update_certificate($certificate['id'], array('pdf_path' => $pdf_path));
            
            $this->serve_pdf($pdf_path, $reference);
        } else {
            wp_die(__('Error generating PDF.', 'gemstone-certificate'));
        }
    }

    private function generate_certificate_pdf($certificate) {
        // Create uploads directory for PDFs
        $upload_dir = wp_upload_dir();
        $pdf_dir = $upload_dir['basedir'] . '/gemstone-certificates/pdfs/';
        
        if (!file_exists($pdf_dir)) {
            wp_mkdir_p($pdf_dir);
        }

        $pdf_filename = 'certificate-' . $certificate['id'] . '-' . time() . '.pdf';
        $pdf_path = $pdf_dir . $pdf_filename;

        // Get certificate type
        $certificate_type = GC_Certificate_Types::get_certificate_type($certificate['certificate_type_id']);
        
        // Generate HTML content
        ob_start();
        $this->render_certificate_html($certificate, $certificate_type);
        $html_content = ob_get_clean();

        // For now, we'll create a simple text-based PDF
        // In production, you would use a library like TCPDF or Dompdf
        // This is a placeholder implementation
        
        // Note: You'll need to install a PDF library
        // Example with Dompdf: composer require dompdf/dompdf
        
        // Placeholder: Create empty PDF file
        file_put_contents($pdf_path, $html_content);
        
        return $pdf_path;
    }

    private function serve_pdf($pdf_path, $reference) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="certificate-' . $reference . '.pdf"');
        header('Content-Length: ' . filesize($pdf_path));
        readfile($pdf_path);
        exit;
    }
}