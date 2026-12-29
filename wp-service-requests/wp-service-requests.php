<?php
/**
 * Plugin Name: Service Requests
 * Description: Lets visitors submit IT / repair service requests; staff manage them in wp-admin. Adds a custom post type,
 *              a shortcode form, a REST API endpoint and an admin status column.
 * Version: 1.0.0
 * Author: Mohamed Achich
 * License: GPL-2.0-or-later
 */
if (!defined('ABSPATH')) { exit; }

require_once __DIR__ . '/includes/validator.php';

const WSR_STATUSES = ['new' => 'New', 'in_progress' => 'In progress', 'done' => 'Done'];

add_action('init', function () {
    register_post_type('service_request', [
        'label' => 'Service requests', 'public' => false, 'show_ui' => true, 'show_in_rest' => true,
        'supports' => ['title', 'editor', 'custom-fields'], 'menu_icon' => 'dashicons-hammer',
    ]);
    register_post_meta('service_request', 'wsr_email', ['type' => 'string', 'single' => true, 'show_in_rest' => true]);
    register_post_meta('service_request', 'wsr_status', ['type' => 'string', 'single' => true, 'show_in_rest' => true, 'default' => 'new']);
});

function wsr_create_request(array $input) {
    $data = wsr_validate($input);
    if (is_array($data) && isset($data['errors'])) { return new WP_Error('invalid', 'Invalid request', ['status' => 400, 'errors' => $data['errors']]); }
    $id = wp_insert_post(['post_type' => 'service_request', 'post_status' => 'publish',
                          'post_title' => $data['subject'], 'post_content' => $data['details']], true);
    if (is_wp_error($id)) { return $id; }
    update_post_meta($id, 'wsr_email', $data['email']);
    update_post_meta($id, 'wsr_status', 'new');
    wp_mail(get_option('admin_email'), 'New service request: ' . $data['subject'], $data['details']);
    return $id;
}

// [service_request_form]
add_shortcode('service_request_form', function () {
    $msg = '';
    if ('POST' === $_SERVER['REQUEST_METHOD'] && isset($_POST['wsr_nonce']) && wp_verify_nonce($_POST['wsr_nonce'], 'wsr_submit')) {
        $r = wsr_create_request(wp_unslash($_POST));
        $msg = is_wp_error($r) ? '<p class="wsr-error">' . esc_html(implode(' ', $r->get_error_data()['errors'])) . '</p>'
                               : '<p class="wsr-ok">Thank you, we received your request.</p>';
    }
    ob_start(); ?>
    <?php echo $msg; ?>
    <form method="post" class="wsr-form">
        <?php wp_nonce_field('wsr_submit', 'wsr_nonce'); ?>
        <p><label>Email <input type="email" name="email" required></label></p>
        <p><label>Subject <input type="text" name="subject" maxlength="120" required></label></p>
        <p><label>Details <textarea name="details" rows="5" required></textarea></label></p>
        <p><button type="submit">Send request</button></p>
    </form>
    <?php return ob_get_clean();
});

// POST /wp-json/wsr/v1/requests
add_action('rest_api_init', function () {
    register_rest_route('wsr/v1', '/requests', [
        'methods' => 'POST', 'permission_callback' => '__return_true',
        'callback' => function (WP_REST_Request $req) {
            $r = wsr_create_request($req->get_json_params() ?: []);
            return is_wp_error($r) ? $r : new WP_REST_Response(['id' => $r], 201);
        },
    ]);
});

// Admin list: status column
add_filter('manage_service_request_posts_columns', fn($c) => array_merge($c, ['wsr_status' => 'Status', 'wsr_email' => 'Email']));
add_action('manage_service_request_posts_custom_column', function ($col, $id) {
    if ('wsr_status' === $col) { echo esc_html(WSR_STATUSES[get_post_meta($id, 'wsr_status', true)] ?? 'New'); }
    if ('wsr_email' === $col) { echo esc_html(get_post_meta($id, 'wsr_email', true)); }
}, 10, 2);
