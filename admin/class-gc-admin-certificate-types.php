<?php
/**
 * Admin Certificate Types Management
 */

if (!defined('ABSPATH')) {
    exit;
}

class GC_Admin_Certificate_Types {

    public static function display_page() {
        $action = isset($_GET['action']) ? $_GET['action'] : 'list';
        $type_id = isset($_GET['type_id']) ? intval($_GET['type_id']) : 0;

        switch ($action) {
            case 'add':
                self::display_add_form();
                break;
            case 'edit':
                self::display_edit_form($type_id);
                break;
            case 'delete':
                self::handle_delete($type_id);
                break;
            default:
                self::display_list();
                break;
        }
    }

    private static function display_list() {
        // Handle form submissions
        if (isset($_POST['gc_add_certificate_type'])) {
            self::handle_add();
        }

        $certificate_types = GC_Certificate_Types::get_all_certificate_types();

        ?>
        <div class="wrap">
            <h1>
                <?php _e('Certificate Types', 'gemstone-certificate'); ?>
                <a href="<?php echo admin_url('admin.php?page=gc-certificate-types&action=add'); ?>" class="page-title-action">
                    <?php _e('Add New', 'gemstone-certificate'); ?>
                </a>
            </h1>

            <?php if (isset($_GET['message'])) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php echo self::get_message($_GET['message']); ?></p>
                </div>
            <?php endif; ?>

            <table class="wp-list-table widefat fixed striped">
                <thead>
                    <tr>
                        <th style="width: 60px;"><?php _e('ID', 'gemstone-certificate'); ?></th>
                        <th><?php _e('Name', 'gemstone-certificate'); ?></th>
                        <th><?php _e('Description', 'gemstone-certificate'); ?></th>
                        <th><?php _e('Fields', 'gemstone-certificate'); ?></th>
                        <th><?php _e('Created', 'gemstone-certificate'); ?></th>
                        <th style="width: 150px;"><?php _e('Actions', 'gemstone-certificate'); ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($certificate_types)) : ?>
                        <tr>
                            <td colspan="6"><?php _e('No certificate types found. Click "Add New" to create one.', 'gemstone-certificate'); ?></td>
                        </tr>
                    <?php else : ?>
                        <?php foreach ($certificate_types as $type) : 
                            $fields = GC_Certificate_Types::get_fields($type['id']);
                        ?>
                        <tr>
                            <td><?php echo $type['id']; ?></td>
                            <td><strong><?php echo esc_html($type['name']); ?></strong></td>
                            <td><?php echo esc_html($type['description']); ?></td>
                            <td><?php echo count($fields); ?> <?php _e('fields', 'gemstone-certificate'); ?></td>
                            <td><?php echo date_i18n(get_option('date_format'), strtotime($type['created_at'])); ?></td>
                            <td>
                                <a href="<?php echo admin_url('admin.php?page=gc-certificate-types&action=edit&type_id=' . $type['id']); ?>" class="button button-small">
                                    <?php _e('Edit', 'gemstone-certificate'); ?>
                                </a>
                                <a href="<?php echo admin_url('admin.php?page=gc-certificate-types&action=delete&type_id=' . $type['id']); ?>" 
                                   class="button button-small button-link-delete" 
                                   onclick="return confirm('<?php _e('Are you sure you want to delete this certificate type?', 'gemstone-certificate'); ?>');">
                                    <?php _e('Delete', 'gemstone-certificate'); ?>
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

    private static function display_add_form() {
        ?>
        <div class="wrap">
            <h1><?php _e('Add New Certificate Type', 'gemstone-certificate'); ?></h1>

            <form method="post" action="<?php echo admin_url('admin.php?page=gc-certificate-types'); ?>">
                <?php wp_nonce_field('gc_add_certificate_type', 'gc_nonce'); ?>
                <input type="hidden" name="gc_add_certificate_type" value="1" />

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="type_name"><?php _e('Certificate Type Name', 'gemstone-certificate'); ?> *</label>
                        </th>
                        <td>
                            <input type="text" id="type_name" name="type_name" class="regular-text" required />
                            <p class="description"><?php _e('E.g., Panna, Neelam, Blue Sapphire, etc.', 'gemstone-certificate'); ?></p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="type_description"><?php _e('Description', 'gemstone-certificate'); ?></label>
                        </th>
                        <td>
                            <textarea id="type_description" name="type_description" rows="4" class="large-text"></textarea>
                        </td>
                    </tr>
                </table>

                <h2><?php _e('Certificate Fields', 'gemstone-certificate'); ?></h2>
                <p><?php _e('Add custom fields that will appear in certificates of this type:', 'gemstone-certificate'); ?></p>

                <div id="gc-fields-container">
                    <div class="gc-field-row" style="margin-bottom: 15px; padding: 15px; background: #f9f9f9; border: 1px solid #ddd;">
                        <input type="text" name="field_name[]" placeholder="<?php _e('Field Name (e.g., weight)', 'gemstone-certificate'); ?>" class="regular-text" />
                        <input type="text" name="field_label[]" placeholder="<?php _e('Field Label (e.g., Weight in Carats)', 'gemstone-certificate'); ?>" class="regular-text" />
                        <select name="field_type[]">
                            <option value="text"><?php _e('Text', 'gemstone-certificate'); ?></option>
                            <option value="textarea"><?php _e('Textarea', 'gemstone-certificate'); ?></option>
                        </select>
                        <label>
                            <input type="checkbox" name="field_required[]" value="1" />
                            <?php _e('Required', 'gemstone-certificate'); ?>
                        </label>
                        <button type="button" class="button gc-remove-field"><?php _e('Remove', 'gemstone-certificate'); ?></button>
                    </div>
                </div>

                <p>
                    <button type="button" id="gc-add-field" class="button"><?php _e('Add Field', 'gemstone-certificate'); ?></button>
                </p>

                <p class="submit">
                    <input type="submit" class="button button-primary" value="<?php _e('Create Certificate Type', 'gemstone-certificate'); ?>" />
                    <a href="<?php echo admin_url('admin.php?page=gc-certificate-types'); ?>" class="button">
                        <?php _e('Cancel', 'gemstone-certificate'); ?>
                    </a>
                </p>
            </form>
        </div>

        <script type="text/javascript">
        jQuery(document).ready(function($) {
            var fieldTemplate = $('.gc-field-row:first').clone();
            
            $('#gc-add-field').click(function() {
                var newField = fieldTemplate.clone();
                newField.find('input, select').val('');
                newField.find('input[type="checkbox"]').prop('checked', false);
                $('#gc-fields-container').append(newField);
            });

            $(document).on('click', '.gc-remove-field', function() {
                if ($('.gc-field-row').length > 1) {
                    $(this).closest('.gc-field-row').remove();
                }
            });
        });
        </script>
        <?php
    }

    private static function display_edit_form($type_id) {
        $type = GC_Certificate_Types::get_certificate_type($type_id);
        
        if (!$type) {
            wp_die(__('Certificate type not found.', 'gemstone-certificate'));
        }

        // Handle update
        if (isset($_POST['gc_update_certificate_type'])) {
            self::handle_update($type_id);
        }

        $fields = GC_Certificate_Types::get_fields($type_id);

        ?>
        <div class="wrap">
            <h1><?php _e('Edit Certificate Type', 'gemstone-certificate'); ?></h1>

            <form method="post">
                <?php wp_nonce_field('gc_update_certificate_type', 'gc_nonce'); ?>
                <input type="hidden" name="gc_update_certificate_type" value="1" />

                <table class="form-table">
                    <tr>
                        <th scope="row">
                            <label for="type_name"><?php _e('Certificate Type Name', 'gemstone-certificate'); ?> *</label>
                        </th>
                        <td>
                            <input type="text" id="type_name" name="type_name" class="regular-text" value="<?php echo esc_attr($type['name']); ?>" required />
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">
                            <label for="type_description"><?php _e('Description', 'gemstone-certificate'); ?></label>
                        </th>
                        <td>
                            <textarea id="type_description" name="type_description" rows="4" class="large-text"><?php echo esc_textarea($type['description']); ?></textarea>
                        </td>
                    </tr>
                </table>

                <h2><?php _e('Certificate Fields', 'gemstone-certificate'); ?></h2>
                
                <table class="wp-list-table widefat fixed striped">
                    <thead>
                        <tr>
                            <th><?php _e('Field Name', 'gemstone-certificate'); ?></th>
                            <th><?php _e('Field Label', 'gemstone-certificate'); ?></th>
                            <th><?php _e('Type', 'gemstone-certificate'); ?></th>
                            <th><?php _e('Required', 'gemstone-certificate'); ?></th>
                            <th><?php _e('Actions', 'gemstone-certificate'); ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($fields)) : ?>
                            <tr>
                                <td colspan="5"><?php _e('No fields defined yet.', 'gemstone-certificate'); ?></td>
                            </tr>
                        <?php else : ?>
                            <?php foreach ($fields as $field) : ?>
                            <tr>
                                <td><?php echo esc_html($field['field_name']); ?></td>
                                <td><?php echo esc_html($field['field_label']); ?></td>
                                <td><?php echo esc_html($field['field_type']); ?></td>
                                <td><?php echo $field['is_required'] ? __('Yes', 'gemstone-certificate') : __('No', 'gemstone-certificate'); ?></td>
                                <td>
                                    <a href="<?php echo wp_nonce_url(admin_url('admin.php?page=gc-certificate-types&action=edit&type_id=' . $type_id . '&delete_field=' . $field['id']), 'gc_delete_field'); ?>" 
                                       class="button button-small button-link-delete"
                                       onclick="return confirm('<?php _e('Delete this field?', 'gemstone-certificate'); ?>');">
                                        <?php _e('Delete', 'gemstone-certificate'); ?>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>

                <p class="submit">
                    <input type="submit" class="button button-primary" value="<?php _e('Update Certificate Type', 'gemstone-certificate'); ?>" />
                    <a href="<?php echo admin_url('admin.php?page=gc-certificate-types'); ?>" class="button">
                        <?php _e('Back to List', 'gemstone-certificate'); ?>
                    </a>
                </p>
            </form>
        </div>
        <?php
    }

    private static function handle_add() {
        check_admin_referer('gc_add_certificate_type', 'gc_nonce');

        $data = array(
            'name' => sanitize_text_field($_POST['type_name']),
            'description' => sanitize_textarea_field($_POST['type_description']),
            'template_data' => array()
        );

        $type_id = GC_Certificate_Types::create_certificate_type($data);

        if ($type_id && isset($_POST['field_name'])) {
            $field_names = $_POST['field_name'];
            $field_labels = $_POST['field_label'];
            $field_types = $_POST['field_type'];
            $field_required = isset($_POST['field_required']) ? $_POST['field_required'] : array();

            foreach ($field_names as $index => $field_name) {
                if (empty($field_name) || empty($field_labels[$index])) {
                    continue;
                }

                GC_Certificate_Types::add_field($type_id, array(
                    'field_name' => sanitize_text_field($field_name),
                    'field_label' => sanitize_text_field($field_labels[$index]),
                    'field_type' => sanitize_text_field($field_types[$index]),
                    'field_order' => $index,
                    'is_required' => in_array($index, $field_required) ? 1 : 0
                ));
            }
        }

        wp_redirect(admin_url('admin.php?page=gc-certificate-types&message=added'));
        exit;
    }

    private static function handle_update($type_id) {
        check_admin_referer('gc_update_certificate_type', 'gc_nonce');

        $data = array(
            'name' => sanitize_text_field($_POST['type_name']),
            'description' => sanitize_textarea_field($_POST['type_description']),
            'template_data' => array()
        );

        GC_Certificate_Types::update_certificate_type($type_id, $data);

        wp_redirect(admin_url('admin.php?page=gc-certificate-types&action=edit&type_id=' . $type_id . '&message=updated'));
        exit;
    }

    private static function handle_delete($type_id) {
        if (!wp_verify_nonce($_GET['_wpnonce'], 'gc_delete_type')) {
            wp_die(__('Security check failed.', 'gemstone-certificate'));
        }

        GC_Certificate_Types::delete_certificate_type($type_id);
        
        wp_redirect(admin_url('admin.php?page=gc-certificate-types&message=deleted'));
        exit;
    }

    private static function get_message($message) {
        $messages = array(
            'added' => __('Certificate type added successfully.', 'gemstone-certificate'),
            'updated' => __('Certificate type updated successfully.', 'gemstone-certificate'),
            'deleted' => __('Certificate type deleted successfully.', 'gemstone-certificate')
        );

        return isset($messages[$message]) ? $messages[$message] : '';
    }
}