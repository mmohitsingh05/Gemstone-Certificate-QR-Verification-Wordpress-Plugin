<?php
/**
 * Database Management Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class GC_Database {
    
    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        // Certificate Types Table
        $table_certificate_types = $wpdb->prefix . 'gc_certificate_types';
        $sql_types = "CREATE TABLE IF NOT EXISTS $table_certificate_types (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            name varchar(255) NOT NULL,
            description text,
            template_data longtext,
            status varchar(20) DEFAULT 'active',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) $charset_collate;";

        // Certificates Table
        $table_certificates = $wpdb->prefix . 'gc_certificates';
        $sql_certificates = "CREATE TABLE IF NOT EXISTS $table_certificates (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            reference_number varchar(100) UNIQUE NOT NULL,
            certificate_type_id bigint(20) UNSIGNED NOT NULL,
            order_id bigint(20) UNSIGNED NOT NULL,
            product_id bigint(20) UNSIGNED NOT NULL,
            variation_id bigint(20) UNSIGNED DEFAULT 0,
            certificate_data longtext,
            qr_code_path varchar(255),
            pdf_path varchar(255),
            issued_date datetime DEFAULT CURRENT_TIMESTAMP,
            status varchar(20) DEFAULT 'active',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY order_id (order_id),
            KEY product_id (product_id),
            KEY reference_number (reference_number)
        ) $charset_collate;";

        // Certificate Fields Table
        $table_fields = $wpdb->prefix . 'gc_certificate_fields';
        $sql_fields = "CREATE TABLE IF NOT EXISTS $table_fields (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            certificate_type_id bigint(20) UNSIGNED NOT NULL,
            field_name varchar(255) NOT NULL,
            field_label varchar(255) NOT NULL,
            field_type varchar(50) DEFAULT 'text',
            field_order int(11) DEFAULT 0,
            is_required tinyint(1) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY certificate_type_id (certificate_type_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_types);
        dbDelta($sql_certificates);
        dbDelta($sql_fields);
    }

    public static function get_certificate_types_table() {
        global $wpdb;
        return $wpdb->prefix . 'gc_certificate_types';
    }

    public static function get_certificates_table() {
        global $wpdb;
        return $wpdb->prefix . 'gc_certificates';
    }

    public static function get_certificate_fields_table() {
        global $wpdb;
        return $wpdb->prefix . 'gc_certificate_fields';
    }
}