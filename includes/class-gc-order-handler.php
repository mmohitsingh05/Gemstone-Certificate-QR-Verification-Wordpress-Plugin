<?php
/**
 * Order Handler Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class GC_Order_Handler {
    private static $instance = null;

    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        // Generate certificates when order is completed
        add_action('woocommerce_order_status_completed', array($this, 'generate_certificates_on_order_complete'));
        
        // Add download link to order page
        add_action('woocommerce_order_details_after_order_table', array($this, 'display_certificate_download_links'));
        
        // Add certificate download to my account orders
        add_filter('woocommerce_my_account_my_orders_actions', array($this, 'add_certificate_download_to_orders'), 10, 2);
    }

    public function generate_certificates_on_order_complete($order_id) {
        // Check if certificates already generated
        $certificates = GC_Certificates::get_certificates_by_order($order_id);
        if (!empty($certificates)) {
            return;
        }

        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }

        foreach ($order->get_items() as $item_id => $item) {
            $product_id = $item->get_product_id();
            $variation_id = $item->get_variation_id();
            
            // Determine which ID to use for certificate data
            $meta_product_id = $variation_id ? $variation_id : $product_id;
            
            // Get certificate type
            $certificate_type_id = get_post_meta($product_id, '_gc_certificate_type', true);
            
            if (!$certificate_type_id) {
                continue;
            }

            // Get certificate fields
            $fields = GC_Certificate_Types::get_fields($certificate_type_id);
            $certificate_data = array();

            foreach ($fields as $field) {
                $field_value = get_post_meta($meta_product_id, '_gc_field_' . $field['id'], true);
                $certificate_data[$field['field_name']] = $field_value;
            }

            // Add product and order info to certificate data
            $certificate_data['product_name'] = $item->get_name();
            $certificate_data['order_number'] = $order->get_order_number();
            $certificate_data['order_date'] = $order->get_date_created()->format('Y-m-d H:i:s');
            $certificate_data['customer_name'] = $order->get_billing_first_name() . ' ' . $order->get_billing_last_name();
            $certificate_data['customer_email'] = $order->get_billing_email();

            // Create certificate
            $certificate_id = GC_Certificates::create_certificate(array(
                'certificate_type_id' => $certificate_type_id,
                'order_id' => $order_id,
                'product_id' => $product_id,
                'variation_id' => $variation_id,
                'certificate_data' => $certificate_data
            ));

            if ($certificate_id) {
                // Add order note
                $order->add_order_note(
                    sprintf(__('Certificate generated: %s', 'gemstone-certificate'), $certificate_id)
                );
            }
        }
    }

    public function display_certificate_download_links($order) {
        $order_id = $order->get_id();
        $certificates = GC_Certificates::get_certificates_by_order($order_id);

        if (empty($certificates)) {
            return;
        }

        echo '<div class="gemstone-certificates">';
        echo '<h2>' . __('Gemstone Certificates', 'gemstone-certificate') . '</h2>';
        echo '<table class="shop_table certificate_downloads">';
        echo '<thead><tr>';
        echo '<th>' . __('Product', 'gemstone-certificate') . '</th>';
        echo '<th>' . __('Reference Number', 'gemstone-certificate') . '</th>';
        echo '<th>' . __('Actions', 'gemstone-certificate') . '</th>';
        echo '</tr></thead>';
        echo '<tbody>';

        foreach ($certificates as $certificate) {
            $product = wc_get_product($certificate['product_id']);
            $product_name = $product ? $product->get_name() : __('Product', 'gemstone-certificate');
            
            if ($certificate['variation_id']) {
                $variation = wc_get_product($certificate['variation_id']);
                if ($variation) {
                    $product_name .= ' - ' . wc_get_formatted_variation($variation, true);
                }
            }

            echo '<tr>';
            echo '<td>' . esc_html($product_name) . '</td>';
            echo '<td>' . esc_html($certificate['reference_number']) . '</td>';
            echo '<td>';
            echo '<a href="' . esc_url(home_url('/certificate-view/?ref=' . $certificate['reference_number'])) . '" class="button" target="_blank">' . __('View Certificate', 'gemstone-certificate') . '</a> ';
            echo '<a href="' . esc_url(home_url('/certificate-download/?ref=' . $certificate['reference_number'])) . '" class="button" download>' . __('Download PDF', 'gemstone-certificate') . '</a>';
            echo '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
        echo '</div>';
    }

    public function add_certificate_download_to_orders($actions, $order) {
        $order_id = $order->get_id();
        $certificates = GC_Certificates::get_certificates_by_order($order_id);

        if (!empty($certificates)) {
            $actions['view_certificates'] = array(
                'url' => wc_get_endpoint_url('view-order', $order->get_id(), wc_get_page_permalink('myaccount')),
                'name' => __('Certificates', 'gemstone-certificate')
            );
        }

        return $actions;
    }
}