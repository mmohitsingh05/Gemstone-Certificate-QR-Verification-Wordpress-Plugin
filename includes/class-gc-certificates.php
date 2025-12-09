<?php
/**
 * Certificates Management Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class GC_Certificates {

    public static function generate_reference_number() {
        $prefix = 'GC';
        $timestamp = time();
        $random = strtoupper(substr(md5(uniqid(rand(), true)), 0, 6));
        return $prefix . '-' . $timestamp . '-' . $random;
    }

    public static function create_certificate($data) {
        global $wpdb;
        $table = GC_Database::get_certificates_table();

        // Generate unique reference number
        $reference_number = self::generate_reference_number();
        
        // Check if reference number already exists (unlikely but possible)
        while (self::get_certificate_by_reference($reference_number)) {
            $reference_number = self::generate_reference_number();
        }

        $result = $wpdb->insert(
            $table,
            array(
                'reference_number' => $reference_number,
                'certificate_type_id' => intval($data['certificate_type_id']),
                'order_id' => intval($data['order_id']),
                'product_id' => intval($data['product_id']),
                'variation_id' => intval($data['variation_id']),
                'certificate_data' => maybe_serialize($data['certificate_data']),
                'qr_code_path' => '',
                'pdf_path' => '',
                'status' => 'active'
            ),
            array('%s', '%d', '%d', '%d', '%d', '%s', '%s', '%s', '%s')
        );

        if ($result) {
            $certificate_id = $wpdb->insert_id;
            
            // Generate QR code
            $qr_path = GC_QR_Generator::generate_qr_code($reference_number, $certificate_id);
            
            // Update QR code path
            $wpdb->update(
                $table,
                array('qr_code_path' => $qr_path),
                array('id' => $certificate_id),
                array('%s'),
                array('%d')
            );

            return $certificate_id;
        }

        return false;
    }

    public static function get_certificate($id) {
        global $wpdb;
        $table = GC_Database::get_certificates_table();

        $result = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id), ARRAY_A);
        
        if ($result) {
            $result['certificate_data'] = maybe_unserialize($result['certificate_data']);
        }

        return $result;
    }

    public static function get_certificate_by_reference($reference_number) {
        global $wpdb;
        $table = GC_Database::get_certificates_table();

        $result = $wpdb->get_row(
            $wpdb->prepare("SELECT * FROM $table WHERE reference_number = %s", $reference_number),
            ARRAY_A
        );
        
        if ($result) {
            $result['certificate_data'] = maybe_unserialize($result['certificate_data']);
        }

        return $result;
    }

    public static function get_certificates_by_order($order_id) {
        global $wpdb;
        $table = GC_Database::get_certificates_table();

        $results = $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM $table WHERE order_id = %d", $order_id),
            ARRAY_A
        );
        
        foreach ($results as &$result) {
            $result['certificate_data'] = maybe_unserialize($result['certificate_data']);
        }

        return $results;
    }

    public static function update_certificate($id, $data) {
        global $wpdb;
        $table = GC_Database::get_certificates_table();

        $update_data = array();
        $update_format = array();

        if (isset($data['certificate_data'])) {
            $update_data['certificate_data'] = maybe_serialize($data['certificate_data']);
            $update_format[] = '%s';
        }

        if (isset($data['pdf_path'])) {
            $update_data['pdf_path'] = $data['pdf_path'];
            $update_format[] = '%s';
        }

        if (isset($data['status'])) {
            $update_data['status'] = $data['status'];
            $update_format[] = '%s';
        }

        if (empty($update_data)) {
            return false;
        }

        return $wpdb->update(
            $table,
            $update_data,
            array('id' => $id),
            $update_format,
            array('%d')
        );
    }

    public static function delete_certificate($id) {
        global $wpdb;
        $table = GC_Database::get_certificates_table();

        // Get certificate to delete files
        $certificate = self::get_certificate($id);
        
        if ($certificate) {
            // Delete QR code file
            if (!empty($certificate['qr_code_path']) && file_exists($certificate['qr_code_path'])) {
                unlink($certificate['qr_code_path']);
            }
            
            // Delete PDF file
            if (!empty($certificate['pdf_path']) && file_exists($certificate['pdf_path'])) {
                unlink($certificate['pdf_path']);
            }
        }

        return $wpdb->delete($table, array('id' => $id), array('%d'));
    }
}