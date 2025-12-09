<?php
/**
 * Certificate Types Management Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class GC_Certificate_Types {

    public static function create_certificate_type($data) {
        global $wpdb;
        $table = GC_Database::get_certificate_types_table();

        $result = $wpdb->insert(
            $table,
            array(
                'name' => sanitize_text_field($data['name']),
                'description' => sanitize_textarea_field($data['description']),
                'template_data' => maybe_serialize($data['template_data']),
                'status' => 'active'
            ),
            array('%s', '%s', '%s', '%s')
        );

        if ($result) {
            return $wpdb->insert_id;
        }
        return false;
    }

    public static function update_certificate_type($id, $data) {
        global $wpdb;
        $table = GC_Database::get_certificate_types_table();

        $result = $wpdb->update(
            $table,
            array(
                'name' => sanitize_text_field($data['name']),
                'description' => sanitize_textarea_field($data['description']),
                'template_data' => maybe_serialize($data['template_data']),
            ),
            array('id' => $id),
            array('%s', '%s', '%s'),
            array('%d')
        );

        return $result !== false;
    }

    public static function delete_certificate_type($id) {
        global $wpdb;
        $table = GC_Database::get_certificate_types_table();

        return $wpdb->delete($table, array('id' => $id), array('%d'));
    }

    public static function get_certificate_type($id) {
        global $wpdb;
        $table = GC_Database::get_certificate_types_table();

        $result = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id), ARRAY_A);
        
        if ($result) {
            $result['template_data'] = maybe_unserialize($result['template_data']);
        }

        return $result;
    }

    public static function get_all_certificate_types() {
        global $wpdb;
        $table = GC_Database::get_certificate_types_table();

        $results = $wpdb->get_results("SELECT * FROM $table WHERE status = 'active' ORDER BY name ASC", ARRAY_A);
        
        foreach ($results as &$result) {
            $result['template_data'] = maybe_unserialize($result['template_data']);
        }

        return $results;
    }

    public static function add_field($certificate_type_id, $field_data) {
        global $wpdb;
        $table = GC_Database::get_certificate_fields_table();

        return $wpdb->insert(
            $table,
            array(
                'certificate_type_id' => $certificate_type_id,
                'field_name' => sanitize_text_field($field_data['field_name']),
                'field_label' => sanitize_text_field($field_data['field_label']),
                'field_type' => sanitize_text_field($field_data['field_type']),
                'field_order' => intval($field_data['field_order']),
                'is_required' => intval($field_data['is_required'])
            ),
            array('%d', '%s', '%s', '%s', '%d', '%d')
        );
    }

    public static function get_fields($certificate_type_id) {
        global $wpdb;
        $table = GC_Database::get_certificate_fields_table();

        return $wpdb->get_results(
            $wpdb->prepare("SELECT * FROM $table WHERE certificate_type_id = %d ORDER BY field_order ASC", $certificate_type_id),
            ARRAY_A
        );
    }

    public static function delete_field($field_id) {
        global $wpdb;
        $table = GC_Database::get_certificate_fields_table();

        return $wpdb->delete($table, array('id' => $field_id), array('%d'));
    }
}