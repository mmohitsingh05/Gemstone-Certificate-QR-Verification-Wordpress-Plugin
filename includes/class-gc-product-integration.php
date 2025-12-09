<?php
/**
 * Product Integration Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class GC_Product_Integration {
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Add certificate fields to product edit page
        add_action('woocommerce_product_options_general_product_data', array($this, 'add_certificate_fields'));
        add_action('woocommerce_process_product_meta', array($this, 'save_certificate_fields'));
        
        // Add certificate fields to variations
        add_action('woocommerce_product_after_variable_attributes', array($this, 'add_variation_certificate_fields'), 10, 3);
        add_action('woocommerce_save_product_variation', array($this, 'save_variation_certificate_fields'), 10, 2);
    }

    public function add_certificate_fields() {
        global $post;

        echo '<div class="options_group">';
        echo '<h3>' . __('Gemstone Certificate Settings', 'gemstone-certificate') . '</h3>';

        // Get all certificate types
        $certificate_types = GC_Certificate_Types::get_all_certificate_types();
        $options = array('' => __('No Certificate', 'gemstone-certificate'));

        foreach ($certificate_types as $type) {
            $options[$type['id']] = $type['name'];
        }

        // Determine selected certificate type
        $selected_type = get_post_meta($post->ID, '_gc_certificate_type', true);
        if (empty($selected_type) && isset($_GET['gc_type'])) {
            $selected_type = sanitize_text_field($_GET['gc_type']);
        }

        woocommerce_wp_select(array(
            'id' => '_gc_certificate_type',
            'label' => __('Certificate Type', 'gemstone-certificate'),
            'options' => $options,
            'desc_tip' => true,
            'description' => __('Select the certificate type for this product', 'gemstone-certificate'),
            'value' => $selected_type, // Retain selected value
        ));

        // Display fields for selected certificate type
        if ($selected_type) {
            $fields = GC_Certificate_Types::get_fields($selected_type);

            if ($fields) {
                echo '<div id="gc_certificate_fields">';
                foreach ($fields as $field) {
                    $field_value = get_post_meta($post->ID, '_gc_field_' . $field['id'], true);

                    switch ($field['field_type']) {
                        case 'textarea':
                            woocommerce_wp_textarea_input(array(
                                'id' => '_gc_field_' . $field['id'],
                                'label' => $field['field_label'],
                                'value' => $field_value,
                                'desc_tip' => true,
                                'description' => $field['is_required'] ? __('Required', 'gemstone-certificate') : ''
                            ));
                            break;
                        default:
                            woocommerce_wp_text_input(array(
                                'id' => '_gc_field_' . $field['id'],
                                'label' => $field['field_label'],
                                'value' => $field_value,
                                'desc_tip' => true,
                                'description' => $field['is_required'] ? __('Required', 'gemstone-certificate') : ''
                            ));
                            break;
                    }
                }
                echo '</div>';
            }
        }

        echo '</div>';

        // JavaScript for dynamic field reload on certificate type change
        ?>
        <script type="text/javascript">
        jQuery(document).ready(function($) {
            $('#_gc_certificate_type').change(function() {
                var typeId = $(this).val();
                var postId = $('#post_ID').val(); // Get current WP post ID

                if (postId && typeId) {
                    var url = new URL(window.location.href);
                    url.searchParams.set('gc_type', typeId); // Update gc_type in URL
                    window.location.href = url.toString();   // Reload same page
                }
            });
        });
        </script>
        <?php
    }

    public function save_certificate_fields($post_id) {
        // Save certificate type
        if (isset($_POST['_gc_certificate_type'])) {
            update_post_meta($post_id, '_gc_certificate_type', sanitize_text_field($_POST['_gc_certificate_type']));
        }

        // Save certificate fields
        $certificate_type = get_post_meta($post_id, '_gc_certificate_type', true);
        if ($certificate_type) {
            $fields = GC_Certificate_Types::get_fields($certificate_type);
            foreach ($fields as $field) {
                $field_key = '_gc_field_' . $field['id'];
                if (isset($_POST[$field_key])) {
                    update_post_meta($post_id, $field_key, sanitize_text_field($_POST[$field_key]));
                }
            }
        }
    }

    public function add_variation_certificate_fields($loop, $variation_data, $variation) {
        $variation_id = $variation->ID;

        echo '<div class="form-row form-row-full">';
        echo '<h4>' . __('Certificate Data for this Variation', 'gemstone-certificate') . '</h4>';

        $parent_id = wp_get_post_parent_id($variation_id);
        $certificate_type = get_post_meta($parent_id, '_gc_certificate_type', true);

        if ($certificate_type) {
            $fields = GC_Certificate_Types::get_fields($certificate_type);

            foreach ($fields as $field) {
                $field_value = get_post_meta($variation_id, '_gc_field_' . $field['id'], true);

                echo '<p class="form-field">';
                echo '<label>' . esc_html($field['field_label']) . '</label>';

                if ($field['field_type'] === 'textarea') {
                    echo '<textarea name="_gc_field_' . $field['id'] . '[' . $loop . ']" class="short">' . esc_textarea($field_value) . '</textarea>';
                } else {
                    echo '<input type="text" name="_gc_field_' . $field['id'] . '[' . $loop . ']" value="' . esc_attr($field_value) . '" class="short" />';
                }

                echo '</p>';
            }
        } else {
            echo '<p>' . __('Please select a certificate type for the parent product first.', 'gemstone-certificate') . '</p>';
        }

        echo '</div>';
    }

    public function save_variation_certificate_fields($variation_id, $loop) {
        $parent_id = wp_get_post_parent_id($variation_id);
        $certificate_type = get_post_meta($parent_id, '_gc_certificate_type', true);

        if ($certificate_type) {
            $fields = GC_Certificate_Types::get_fields($certificate_type);

            foreach ($fields as $field) {
                $field_key = '_gc_field_' . $field['id'];
                if (isset($_POST[$field_key][$loop])) {
                    update_post_meta($variation_id, $field_key, sanitize_text_field($_POST[$field_key][$loop]));
                }
            }
        }
    }
}
