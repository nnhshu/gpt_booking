<?php 

add_action('woocommerce_thankyou', 'save_seat_booking_log', 10, 1);

function save_seat_booking_log($order_id) {
    if (!$order_id) return;

    $order = wc_get_order($order_id);
    if (!$order) return;

    global $wpdb;
    $table_name = $wpdb->prefix . 'bizgpt_show_dien_logs';

    foreach ($order->get_items() as $item) {
        $ticketid   = $item->get_meta('ticketid');
        $show_name  = $item->get_meta('show_name');
        $seat_label = $item->get_meta('seat_label');
        $ngay_dien  = $item->get_meta('select_date');
        $time       = $item->get_meta('select_time');
        $quantity   = $item->get_quantity();

        if (!$ticketid || !$seat_label) continue;

        $wpdb->insert(
            $table_name,
            [
                'order_id'      => $order_id,
                'ticket_id'     => $ticketid,
                'show_name'     => $show_name,
                'full_name'     => $order->get_billing_first_name() . ' ' . $order->get_billing_last_name(),
                'phone'         => $order->get_billing_phone(),
                'booking_date'  => current_time('mysql'),
                'quantity'      => $quantity,
                'seat_positions'=> $seat_label,
                'status'        => 'Đang xử lý'
            ]
        );
    }
}

