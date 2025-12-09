<?php
/**
 * QR Code Generator Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class GC_QR_Generator {

    public static function generate_qr_code($reference_number, $certificate_id) {
        // Create uploads directory for QR codes
        $upload_dir = wp_upload_dir();
        $qr_dir = $upload_dir['basedir'] . '/gemstone-certificates/qr-codes/';
        
        if (!file_exists($qr_dir)) {
            wp_mkdir_p($qr_dir);
        }

        // Generate QR code URL (certificate verification page)
        $verification_url = home_url('/certificate-verify/?ref=' . $reference_number);
        
        // Use Google Charts API to generate QR code
        $qr_url = 'https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=' . urlencode($verification_url) . '&choe=UTF-8';
        
        // Download and save QR code
        $qr_filename = 'qr-' . $certificate_id . '-' . time() . '.png';
        $qr_path = $qr_dir . $qr_filename;
        
        $qr_image = file_get_contents($qr_url);
        
        if ($qr_image !== false) {
            file_put_contents($qr_path, $qr_image);
            return $qr_path;
        }

        return '';
    }

    public static function get_qr_code_url($qr_path) {
        if (empty($qr_path) || !file_exists($qr_path)) {
            return '';
        }

        $upload_dir = wp_upload_dir();
        $qr_url = str_replace($upload_dir['basedir'], $upload_dir['baseurl'], $qr_path);
        
        return $qr_url;
    }

    public static function generate_qr_code_inline($reference_number) {
        $verification_url = home_url('/certificate-verify/?ref=' . $reference_number);
        
        // Return data URL for inline QR code
        return 'https://chart.googleapis.com/chart?chs=300x300&cht=qr&chl=' . urlencode($verification_url) . '&choe=UTF-8';
    }
}