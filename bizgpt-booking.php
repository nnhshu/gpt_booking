<?php
/**
 * Plugin Name: Bizgpt - Đặt vé
 * Description: Plugin cho phép chọn sản phẩm WooCommerce để tạo chức năng đặt vé.
 * Version: 1.0
 * Author: Bạn
 * License: GPL2
 */

// Ngăn chặn truy cập trực tiếp vào file
if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

function create_show_dien_log_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bizgpt_show_dien_logs';

    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        show_name VARCHAR(255) NOT NULL,
        full_name VARCHAR(255) NOT NULL,
        phone VARCHAR(20) NOT NULL,
        booking_date DATETIME NOT NULL,
        quantity INT(11) NOT NULL,
        seat_positions TEXT NOT NULL,
        status VARCHAR(100) DEFAULT 'Đang xử lý',
        order_id BIGINT(20) UNSIGNED DEFAULT NULL,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once( ABSPATH . 'wp-admin/includes/upgrade.php' );
    dbDelta( $sql );
}

register_activation_hook(__FILE__, 'create_show_dien_log_table');

include_once plugin_dir_path(__FILE__) . 'inc/database.php';
include_once plugin_dir_path(__FILE__) . 'inc/postType.php';
include_once plugin_dir_path(__FILE__) . 'inc/checkout-booking.php';

add_action('admin_enqueue_scripts', 'my_plugin_enqueue_admin_styles');
function my_plugin_enqueue_admin_styles($hook) {
    // Chỉ load khi chỉnh sửa post type show_dien
    $screen = get_current_screen();
    if ($screen && $screen->post_type === 'show_dien') {
        wp_enqueue_style(
            'my-plugin-admin-style',
            plugin_dir_url(__FILE__) . 'admin/admin.css',
            [],
            '1.0'
        );
    }
}

add_action('wp_ajax_nopriv_add_seat_to_cart', 'add_seat_to_cart');
add_action('wp_ajax_add_seat_to_cart', 'add_seat_to_cart');
function add_seat_to_cart() {
    $product_id   = intval($_POST['product_id']);
    $seat_label   = sanitize_text_field($_POST['seat_label']);
    $ticketid     = sanitize_text_field($_POST['ticketid']);
    $select_date  = sanitize_text_field($_POST['select_date']);
    $select_time  = sanitize_text_field($_POST['select_time']);
    $show_id      = intval($_POST['show_id']); // thêm dòng này
    $show_name    = get_the_title($show_id);   // lấy tên show theo ID
    $drink_id = isset($_POST['drink_id']) ? intval($_POST['drink_id']) : 0;
    $drink_product = wc_get_product($drink_id);
    if ($drink_product) {
        $drink_name = $drink_product->get_name();
    }
    WC()->cart->add_to_cart($product_id, 1, 0, [], [
        'seat_label'  => $seat_label,
        'ticketid'    => $ticketid,
        'select_date' => $select_date,
        'select_time' => $select_time,
        'show_id'     => $show_id,
        'show_name'   => $show_name,
        'drink_id'    => $drink_name
    ]);

    

    wp_send_json_success('Đã thêm vào giỏ');
}


// Lưu thông tin khi tạo đơn hàng
add_action('woocommerce_add_order_item_meta', 'save_seat_info_to_order', 10, 3);
function save_seat_info_to_order($item_id, $values, $cart_item_key) {
    if (!empty($values['seat_label'])) {
        wc_add_order_item_meta($item_id, 'seat_label', $values['seat_label']);
    }

    if (!empty($values['select_date'])) {
        wc_add_order_item_meta($item_id, 'select_date', $values['select_date']);
    }

    if (!empty($values['select_time'])) {
        wc_add_order_item_meta($item_id, 'select_time', $values['select_time']);
    }

    if (!empty($values['ticketid'])) {
        wc_add_order_item_meta($item_id, 'ticketid', $values['ticketid']);
    }

    if (!empty($values['show_name'])) {
        wc_add_order_item_meta($item_id, 'show_name', $values['show_name']);
    }
    if (!empty($values['drink_id'])) {
        wc_add_order_item_meta($item_id, 'drink_id', $values['drink_id']);
    }
}


// Thêm trường số lượng tổng vào thêm mới sản phẩm

function bizgpt_add_total_quantity_field() {
    woocommerce_wp_text_input( array(
        'id' => '_bizgpt_total_quantity',
        'label' => __( 'Tổng số lượng', 'bizgpt' ),
        'desc_tip' => 'true',
        'description' => __( 'Nhập tổng số lượng của sản phẩm. Đây là số lượng tổng thể, có thể dùng cho mục đích kiểm kê.', 'bizgpt' ),
        'type' => 'number',
        'custom_attributes' => array(
            'min' => '0'
        )
    ) );
}
add_action( 'woocommerce_product_options_inventory_product_data', 'bizgpt_add_total_quantity_field' );

function bizgpt_save_total_quantity_field( $post_id ) {
    if ( isset( $_POST['_bizgpt_total_quantity'] ) ) {
        update_post_meta( $post_id, '_bizgpt_total_quantity', sanitize_text_field( $_POST['_bizgpt_total_quantity'] ) );
    }
}
add_action( 'woocommerce_process_product_meta', 'bizgpt_save_total_quantity_field' );


// Tạo menu đặt vé trong admin
define('BIZGPT_LOG_PAGE_SLUG', 'bizgpt-booking');
function bizgpt_booking_admin_menu() {
    add_menu_page(
        'Bizgpt Đặt Vé',
        'Bizgpt Đặt Vé',
        'manage_options',
        BIZGPT_LOG_PAGE_SLUG,
        'bizgpt_render_logs_page',
        'dashicons-tickets-alt'
    );
}
add_action('admin_menu', 'bizgpt_booking_admin_menu');

function bizgpt_render_logs_page() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bizgpt_show_dien_logs';

    // Nhận giá trị lọc
    $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
    $from_date = isset($_GET['from']) ? sanitize_text_field($_GET['from']) : '';
    $to_date = isset($_GET['to']) ? sanitize_text_field($_GET['to']) : '';
    $order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
    // Xây dựng điều kiện lọc
    $where = "WHERE 1=1";
    if ($order_id) {
        $where .= $wpdb->prepare(" AND order_id = %d", $order_id);
    }
    if ($search) {
        $like = '%' . $wpdb->esc_like($search) . '%';
        $where .= $wpdb->prepare(" AND (full_name LIKE %s OR phone LIKE %s)", $like, $like);
    }
    if ($from_date) {
        $where .= $wpdb->prepare(" AND booking_date >= %s", $from_date . " 00:00:00");
    }
    if ($to_date) {
        $where .= $wpdb->prepare(" AND booking_date <= %s", $to_date . " 23:59:59");
    }

    $logs = $wpdb->get_results("SELECT * FROM $table_name $where ORDER BY id DESC");

    $export_url = add_query_arg([
        'action' => 'export_bizgpt_logs',
        's' => $search,
        'from' => $from_date,
        'to' => $to_date,
    ], admin_url('admin-post.php'));

    ?>
    <div class="wrap">
        <h1>Danh sách đặt vé</h1>
        <form method="get" style="margin-bottom: 15px;">
            <input type="hidden" name="page" value="<?= esc_attr(BIZGPT_LOG_PAGE_SLUG) ?>">
            <input type="text" name="order_id" placeholder="Mã đơn hàng..." value="<?= esc_attr($_GET['order_id'] ?? '') ?>" />
            <input type="text" name="s" placeholder="Tìm tên hoặc SĐT..." value="<?= esc_attr($search) ?>" />
            <input type="date" name="from" value="<?= esc_attr($from_date) ?>" />
            <input type="date" name="to" value="<?= esc_attr($to_date) ?>" />
            <button class="button">Lọc</button>
            <a href="<?php echo admin_url('admin.php?page=' . BIZGPT_LOG_PAGE_SLUG); ?>" class="button">Xóa lọc</a>
            <a href="<?= esc_url($export_url) ?>" class="button button-primary">📥 Export Excel</a>
        </form>

        <table class="widefat striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Order ID</th>
                    <th>Show</th>
                    <th>Khách hàng</th>
                    <th>Điện thoại</th>
                    <th>Ngày đặt</th>
                    <th>Số lượng</th>
                    <th>Ghế</th>
                    <th>Trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($logs)): foreach ($logs as $log): ?>
                    <tr>
                        <td><?= $log->id ?></td>
                        <td><?= $log->order_id ?></td>
                        <td><?= esc_html($log->show_name) ?></td>
                        <td><?= esc_html($log->full_name) ?></td>
                        <td><?= esc_html($log->phone) ?></td>
                        <td><?= $log->booking_date ?></td>
                        <td><?= $log->quantity ?></td>
                        <td><?= esc_html($log->seat_positions) ?></td>
                        <td><?= esc_html($log->status) ?></td>
                    </tr>
                <?php endforeach; else: ?>
                    <tr><td colspan="9">Không có dữ liệu.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}
add_action('admin_post_export_bizgpt_logs', 'bizgpt_export_logs_to_excel');
function bizgpt_export_logs_to_excel() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'bizgpt_show_dien_logs';

    $order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;
    $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
    $from_date = isset($_GET['from']) ? sanitize_text_field($_GET['from']) : '';
    $to_date = isset($_GET['to']) ? sanitize_text_field($_GET['to']) : '';

    $where = "WHERE 1=1";
    if ($order_id) {
        $where .= $wpdb->prepare(" AND order_id = %d", $order_id);
    }
    if ($search) {
        $like = '%' . $wpdb->esc_like($search) . '%';
        $where .= $wpdb->prepare(" AND (full_name LIKE %s OR phone LIKE %s)", $like, $like);
    }
    if ($from_date) {
        $where .= $wpdb->prepare(" AND booking_date >= %s", $from_date . " 00:00:00");
    }
    if ($to_date) {
        $where .= $wpdb->prepare(" AND booking_date <= %s", $to_date . " 23:59:59");
    }

    $logs = $wpdb->get_results("SELECT * FROM $table_name $where ORDER BY id DESC", ARRAY_A);

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=bizgpt_logs_export.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['ID', 'Order ID', 'Tên Show', 'Họ tên', 'Điện thoại', 'Ngày đặt', 'Số lượng', 'Ghế', 'Trạng thái']);

    foreach ($logs as $log) {
        fputcsv($output, [
            $log['id'],
            $log['order_id'],
            $log['show_name'],
            $log['full_name'],
            $log['phone'],
            $log['booking_date'],
            $log['quantity'],
            $log['seat_positions'],
            $log['status'],
        ]);
    }

    fclose($output);
    exit;
}

function bizgpt_enqueue_styles() {
    $style_path = plugin_dir_url( __FILE__ ) . 'templates/style.css';
    wp_enqueue_style( 'bizgpt-style', $style_path );
    $localized_data = array(
        'wc_price' => function_exists('wc_price') ? wc_price(1000) : '0 đ',
    );
    wp_localize_script( 'bizgpt-booking-js', 'bizgpt_price_data', $localized_data );
}

add_action( 'wp_enqueue_scripts', 'bizgpt_enqueue_styles' );

function bizgpt_add_tickets_to_cart() {
    if ( isset($_POST['tickets']) && is_array($_POST['tickets']) ) {
        $tickets = $_POST['tickets'];
        $selected_date = sanitize_text_field($_POST['select_date']);
        $selected_time = sanitize_text_field($_POST['select_time']);

        foreach ( $tickets as $ticket ) {
            $product_id = $ticket['productId'];
            $ticket_id = $ticket['ticketId'];
            $ticket_price = $ticket['ticketPrice'];

            $quantity = 1;

            $cart_item_data = array(
                'ticket_id' => $ticket_id,
                'select_date' => $selected_date,
                'select_time' => $selected_time,
            );

            WC()->cart->add_to_cart($product_id, $quantity, 0, array(), $cart_item_data);
        }

        wp_send_json_success('Vé đã được thêm vào giỏ hàng.');
    } else {
        wp_send_json_error('Không có vé nào được chọn.');
    }
}

add_action('wp_ajax_bizgpt_add_tickets_to_cart', 'bizgpt_add_tickets_to_cart');
add_action('wp_ajax_nopriv_bizgpt_add_tickets_to_cart', 'bizgpt_add_tickets_to_cart');
//

add_filter('woocommerce_add_cart_item_data', 'save_custom_cart_item_data', 10, 2);
function save_custom_cart_item_data($cart_item_data, $product_id) {
    if (isset($_POST['seat_label'])) {
        $cart_item_data['seat_label'] = sanitize_text_field($_POST['seat_label']);
    }
    if (isset($_POST['ticketid'])) {
        $cart_item_data['ticketid'] = intval($_POST['ticketid']);
        $cart_item_data['show_name'] = get_the_title($cart_item_data['ticketid']);
    }
    if (isset($_POST['select_date'])) {
        $cart_item_data['select_date'] = sanitize_text_field($_POST['select_date']);
    }
    if (isset($_POST['select_time'])) {
        $cart_item_data['select_time'] = sanitize_text_field($_POST['select_time']);
    }

    if (!empty($values['drink_id'])) {
        wc_add_order_item_meta($item_id, 'drink_id', $values['drink_id']);
    }

    return $cart_item_data;
}

add_filter('woocommerce_get_item_data', 'show_seat_info_in_cart', 10, 2);
function show_seat_info_in_cart($item_data, $cart_item) {
    if (!empty($cart_item['seat_label'])) {
        $item_data[] = [
            'name' => 'Vị trí ghế',
            'value' => $cart_item['seat_label']
        ];
    }

    if (!empty($cart_item['drink_id'])) {
        $item_data[] = [
            'name' => 'Đồ uống',
            'value' => $cart_item['drink_id']
        ];
    }

    if (!empty($cart_item['select_date'])) {
        $item_data[] = [
            'name' => 'Ngày diễn',
            'value' => date('d/m/Y', strtotime($cart_item['select_date']))
        ];
    }

    if (!empty($cart_item['select_time'])) {
        $item_data[] = [
            'name' => 'Khung giờ',
            'value' => $cart_item['select_time']
        ];
    }

    if (!empty($cart_item['show_name'])) {
        $item_data[] = [
            'name' => 'Tên show diễn',
            'value' => '<a href="' . get_permalink($cart_item['show_id']) . '" target="_blank">' . esc_html($cart_item['show_name']) . '</a>',
            'display' => $cart_item['show_name']
        ];
    }

    return $item_data;
}

// add_action('woocommerce_checkout_create_order_line_item', 'save_cart_meta_to_order_items', 10, 4);

// function save_cart_meta_to_order_items($item, $cart_item_key, $values, $order) {
//     if (isset($values['show_name'])) {
//         $item->add_meta_data('show_name', $values['show_name']);
//     }

//     if (isset($values['seat_label'])) {
//         $item->add_meta_data('seat_label', $values['seat_label']);
//     }

//     if (isset($values['ticketid'])) {
//         $item->add_meta_data('ticketid', $values['ticketid']);
//     }

//     if (isset($values['select_date'])) {
//         $item->add_meta_data('select_date', $values['select_date']);
//     }

//     if (isset($values['select_time'])) {
//         $item->add_meta_data('select_time', $values['select_time']);
//     }
// }

add_filter('woocommerce_update_cart_validation', function ($passed, $cart_item_key, $values, $quantity) {
    WC()->cart->set_quantity($cart_item_key, 1, true);
    return false;
}, 10, 4);

add_filter('woocommerce_cart_item_quantity', function ($product_quantity, $cart_item_key, $cart_item) {
    return '<span style="display: inline-block; padding: 8px 12px;">1</span>';
}, 10, 3);

add_action('woocommerce_before_order_itemmeta', 'show_custom_meta_in_admin_order', 10, 3);

function show_custom_meta_in_admin_order($item_id, $item, $order) {
    $seat_label     = wc_get_order_item_meta($item_id, 'seat_label');
    $select_date    = wc_get_order_item_meta($item_id, 'select_date');
    $select_time    = wc_get_order_item_meta($item_id, 'select_time');
    $show_name      = wc_get_order_item_meta($item_id, 'show_name');
    $drink_name     = wc_get_order_item_meta($item_id, 'drink_id');
    $linked_seat    = wc_get_order_item_meta($item_id, 'linked_seat_label');

    echo '<div style="margin: 8px 0; font-size: 13px;">';

    if ($seat_label) {
        echo '<p><strong>Ghế:</strong> ' . esc_html($seat_label) . '</p>';
    }

    if ($linked_seat) {
        echo '<p><strong>Đồ uống kèm ghế:</strong> ' . esc_html($linked_seat) . '</p>';
    }

    if ($drink_name) {
        echo '<p><strong>Đồ uống kèm:</strong> ' . esc_html($drink_name) . '</p>';
    }

    if ($select_date) {
        echo '<p><strong>Ngày diễn:</strong> ' . esc_html($select_date) . '</p>';
    }

    if ($select_time) {
        echo '<p><strong>Giờ diễn:</strong> ' . esc_html($select_time) . '</p>';
    }

    if ($show_name) {
        echo '<p><strong>Buổi diễn:</strong> ' . esc_html($show_name) . '</p>';
    }

    echo '</div>';
}

add_filter('woocommerce_hidden_order_itemmeta', 'hide_custom_meta_in_admin');

function hide_custom_meta_in_admin($hidden_meta_keys) {
    $custom_keys_to_hide = [
        'seat_label',
        'select_date',
        'select_time',
        'ticketid',
        'show_id',
        'show_name',
        'drink_id',
        'drink_name',
        'linked_seat_label',
        'is_drink',
    ];

    return array_merge($hidden_meta_keys, $custom_keys_to_hide);
}

add_action('woocommerce_order_status_cancelled', 'mark_seats_as_cancelled_when_order_cancelled');

function mark_seats_as_cancelled_when_order_cancelled($order_id) {
    global $wpdb;
    $order = wc_get_order($order_id);

    if (!$order) return;

    // Gom các ghế theo ticket_id
    $seats_by_ticket = [];

    foreach ($order->get_items() as $item) {
        $ticket_id  = wc_get_order_item_meta($item->get_id(), 'ticketid');
        $seat_label = wc_get_order_item_meta($item->get_id(), 'seat_label');

        if ($ticket_id && $seat_label) {
            if (!isset($seats_by_ticket[$ticket_id])) {
                $seats_by_ticket[$ticket_id] = [];
            }
            $seats_by_ticket[$ticket_id][] = $seat_label;
        }
    }

    $table = $wpdb->prefix . 'bizgpt_show_dien_logs';

    foreach ($seats_by_ticket as $ticket_id => $seats_to_cancel) {
        // Tìm các dòng log chứa các ghế đang xử lý
        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT id, seat_positions FROM $table WHERE ticket_id = %d AND status IN ('Đang xử lý', 'Hoàn tất')",
                $ticket_id
            )
        );

        foreach ($results as $row) {
            $logged_seats = array_map('trim', explode(',', $row->seat_positions));
            $intersected = array_intersect($logged_seats, $seats_to_cancel);

            if (!empty($intersected)) {
                // Nếu có ghế trùng thì cập nhật toàn bộ dòng log thành 'Đã huỷ'
                $wpdb->update(
                    $table,
                    ['status' => 'Đã huỷ'],
                    ['id' => $row->id]
                );
            }
        }
    }
}



