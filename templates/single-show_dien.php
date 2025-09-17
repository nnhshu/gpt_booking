<?php
get_header();

$post_id = get_the_ID();
$image_id = get_post_meta(get_the_ID(), '_san_khau_image', true);

$loai_ghe = [
    'ghe_du' => ['label' => 'Ghế dù', 'prefix' => 'A', 'color' => '#BFD1F1'],
    'ghe_go' => ['label' => 'Ghế gỗ', 'prefix' => 'B', 'color' => '#A65495'],
    'ghe_cao_vuong' => ['label' => 'Ghế cao tựa vuông', 'prefix' => 'C', 'color' => '#FFDC4E'],
    'ghe_cao_tron' => ['label' => 'Ghế cao tựa tròn', 'prefix' => 'D', 'color' => '#3C70CD'],
    'sofa' => ['label' => 'Sofa', 'prefix' => 'SO', 'color' => '#8A52FC'],
];

$ngay_dien = get_post_meta($post_id, '_ngay_dien', true);
$gio_batdau = get_post_meta($post_id, '_gio_batdau', true);
$gio_ketthuc = get_post_meta($post_id, '_gio_ketthuc', true);

$start_timestamp = strtotime("$ngay_dien $gio_batdau");
$end_timestamp = strtotime("$ngay_dien $gio_ketthuc");
$now = current_time('timestamp');

$status_label = '';
if ($now < $start_timestamp - 1800) {
    $status_label = '<span class="status-tag coming-soon">Sắp diễn ra</span>';
} elseif ($now >= $start_timestamp - 1800 && $now < $start_timestamp) {
    $status_label = '<span class="status-tag soon-disabled">Sắp diễn ra (khóa vé)</span>';
} elseif ($now >= $start_timestamp && $now < $end_timestamp) {
    $status_label = '<span class="status-tag playing">🎭 ĐANG DIỄN RA</span>';
} else {
    $status_label = '<span class="status-tag ended">⛔ ĐÃ KẾT THÚC</span>';
}

$ghe_da_dat = [];
global $wpdb;
$table_logs = $wpdb->prefix . 'bizgpt_show_dien_logs';
$results = $wpdb->get_results(
    $wpdb->prepare("SELECT seat_positions FROM $table_logs WHERE ticket_id = %d AND status IN ('Đang xử lý', 'Hoàn tất')", $post_id)
);
foreach ($results as $row) {
    $seats = explode(',', $row->seat_positions);
    foreach ($seats as $seat) {
        $ghe_da_dat[] = trim($seat);
    }
}

$ghe_trong_gio = [];
foreach (WC()->cart->get_cart() as $item) {
    if (isset($item['seat_label'])) {
        $ghe_trong_gio[] = $item['seat_label'];
    }
}
$drinks = wc_get_products([
    'category' => ['nuoc-uong'], // Đổi theo slug danh mục nước uống
    'limit' => -1,
]);

$drink_options = array_map(function($drink) {
    return [
        'id' => $drink->get_id(),
        'name' => $drink->get_name(),
        'price' => $drink->get_price(),
    ];
}, $drinks);

?>

<div class="single_showdien">
    <div class="row">
        <div class="col medium-12 small-12 large-12">
            <div class="col-inner">
                <div class="single_showdien_top">
                    <h1><?php the_title(); ?></h1>
                    <div><?php the_content(); ?></div>
                    <div class="flex gap-2">
                        <?= $status_label; ?>
                        <div class="single_showdien_meta"><strong>Ngày diễn:</strong> <?= date('d/m/Y', strtotime($ngay_dien)) ?></div>
                        <div class="single_showdien_meta"><strong>Thời gian:</strong> <?= $gio_batdau ?> - <?= $gio_ketthuc ?></div>
                    </div>
                </div>
                <div class="single_showdien_img">
                    <?php 
                        if ($image_id) {
                            $image_url = wp_get_attachment_image_url($image_id, 'full');
                            echo "<div style='text-align:center; margin: 30px 0;'>
                                    <img src='" . esc_url($image_url) . "' alt='Sân khấu' style='max-width: 100%; height: auto; border-radius: 10px;' />
                                </div>";
                        }
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="seat-container">
    <div class="row">
        <div class="col medium-12 small-12 large-8">
            <div class="col-inner">
                <?php
                    foreach ($loai_ghe as $meta_key => $info) {
                        $product_id = get_post_meta($post_id, $meta_key, true);
                        $quantity = intval(get_post_meta($post_id, 'so_luong_' . $meta_key, true));

                        if ($product_id && $quantity > 0) {
                            $product = wc_get_product($product_id);
                            $price = $product ? $product->get_price() : 0;

                            echo "<div class='seat-label'>{$info['label']}</div><div class='seat-row'>";
                            for ($i = 1; $i <= $quantity; $i++) {
                                $seat_code = $info['prefix'] . $i;
                                $booked = in_array($seat_code, $ghe_da_dat) ? 'booked' : '';
                                $in_cart = in_array($seat_code, $ghe_trong_gio) ? 'in-cart' : '';
                                echo "<div class='seat $booked $in_cart'
                                        data-id='$product_id' 
                                        data-label='{$seat_code}' 
                                        data-price='{$price}' 
                                        style='background: {$info['color']}'>
                                    {$seat_code}
                                </div>";
                            }
                            echo "</div><hr>";
                        }
                    }
                ?>
                <div class="seat-legend" style="margin: 20px 0;">
                    <h3>🧾 Chú thích ghế:</h3>
                    <div style="display: flex; flex-wrap: wrap; gap: 10px;">
                        <?php foreach ($loai_ghe as $info): ?>
                            <div style="display: flex; align-items: center; gap: 6px;">
                                <div style="width: 20px; height: 20px; background: <?= esc_attr($info['color']); ?>; border: 1px solid #ccc; border-radius: 4px;"></div>
                                <span><?= esc_html($info['label']); ?></span>
                            </div>
                        <?php endforeach; ?>
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <div style="width: 20px; height: 20px; background: #A55B4B; border: 1px solid #ccc; border-radius: 4px;"></div>
                            <span>Ghế đã chọn</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <div style="width: 20px; height: 20px; background: #A55B4B; opacity: 0.7; border: 1px solid #ccc; border-radius: 4px;"></div>
                            <span>Ghế đã thêm vào giỏ hàng</span>
                        </div>
                        <div style="display: flex; align-items: center; gap: 6px;">
                            <div style="width: 20px; height: 20px; background: #999; border: 1px solid #ccc; border-radius: 4px;"></div>
                            <span>Ghế đã đặt</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col medium-12 small-12 large-4">
            <div class="col-inner">
                <div id="selected-seats-summary">
                    <h3>🎟️ Vé đã chọn:</h3>
                    <ul id="selected-seat-list"></ul>
                    <div class="total"><strong>Tổng tiền:</strong> <span id="total-price">0</span>₫</div>
                </div>
                <div style="text-align: center; margin-top: 16px;">
                    <?php if ($now < $start_timestamp - 1800): ?>
                        <button id="add-to-cart-btn" class="btn">Thêm vé vào giỏ hàng</button>
                    <?php else: ?>
                        <p style="color: red; font-weight: bold;">Không thể đặt vé lúc này.</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
    .swal2-actions button {
        height: unset;
        line-height: inherit !important;
        min-height: unset !important;
        padding: 8px !important;
        flex: 1;
        margin: 0 !important;
        text-transform: uppercase !important;
        font-size: 14px;
    }

    .swal2-actions {
        flex-wrap: nowrap;
        gap: 8px;
        padding: var(--swal2-html-container-padding);
        width: 100%;
    }
</style>
<script>
    const drinkOptions = <?= json_encode($drink_options); ?>;

document.addEventListener('DOMContentLoaded', function() {
    const sessionSeats = sessionStorage.getItem('selectedSeats') ? JSON.parse(sessionStorage.getItem('selectedSeats')) : [];

    document.querySelectorAll('.seat').forEach(seat => {
        if (!seat.classList.contains('booked') && !seat.classList.contains('in-cart')) {
        seat.addEventListener('click', async () => {
            const label = seat.dataset.label;
            const seatIndex = sessionSeats.findIndex(item => typeof item === 'object' && item.label === label);

            if (seat.classList.contains('selected')) {
                // Bỏ chọn
                seat.classList.remove('selected');
                if (seatIndex !== -1) sessionSeats.splice(seatIndex, 1);
            } else {
                // Hiện popup chọn nước
                const drinkChoices = drinkOptions.map(d => `<option value="${d.id}">${d.name} - ${Number(d.price).toLocaleString()}₫</option>`).join('');
                const { value: drinkId } = await Swal.fire({
                    title: `Chọn nước cho ghế ${label}`,
                    html: `<select id="swal-drink-select" class="swal2-input">${drinkChoices}</select>`,
                    preConfirm: () => document.getElementById('swal-drink-select').value,
                    showCancelButton: true,
                    cancelButtonText: "Hủy bỏ",
                    confirmButtonText: "Đồng ý",
                });

                if (drinkId) {
                    seat.classList.add('selected');
                    sessionSeats.push({ label: label, drinkId: parseInt(drinkId) });
                }
            }

            sessionStorage.setItem('selectedSeats', JSON.stringify(sessionSeats));
            updateSelectedSeatList();
        });
    }

    });

    document.getElementById('add-to-cart-btn').addEventListener('click', function() {
        const btn = this;
        btn.classList.add('loading');
        const selectedSeats = sessionSeats;
        const ticketid = <?= json_encode($post_id); ?>;
        const date = <?= json_encode($ngay_dien) ?>;
        const time = <?= json_encode($gio_batdau . ' - ' . $gio_ketthuc) ?>;
        const show_name = <?= json_encode(get_the_title()) ?>;

        if (selectedSeats.length === 0) {
            Swal.fire({
                icon: 'warning',
                title: 'Vui lòng chọn ghế',
                showConfirmButton: true,
                timer: 1500
            });
            btn.classList.remove('loading');
            return;
        }

        const selectedSeatsLabels = selectedSeats.map(seat => seat.label);

        addSeatsSequentially(Array.from(selectedSeats));
        // Gửi AJAX kiểm tra
        // fetch("<?= admin_url('admin-ajax.php'); ?>", {
        //     method: "POST",
        //     headers: {
        //         'Content-Type': 'application/x-www-form-urlencoded'
        //     },
        //     body: new URLSearchParams({
        //         action: "check_seat_availability",
        //         ticketid: ticketid,
        //         seats: selectedSeatsLabels.join(',')
        //     })
        // })
        // .then(res => {
        //     if (!res.ok) {
        //         throw new Error(`HTTP error! status: ${res.status}`);
        //     }
        //     return res.json();
        // })
        // .then(data => {
        //     if (data.success) {
        //         addSeatsSequentially(Array.from(selectedSeats));
        //     } else {
        //         alert("❌ Các ghế sau đã bị đặt: " + data.data.join(', '));
        //     }
        // })
        // .catch(err => {
        //     console.error("Lỗi khi kiểm tra ghế:", err);
        //     alert("Lỗi kiểm tra ghế: " + err.message);
        // });


        function addSeatsSequentially(seats, index = 0) {
            if (index >= seats.length) {
                sessionStorage.removeItem('selectedSeats');
                Swal.fire({ icon: 'success', title: 'Tất cả ghế đã được thêm!', showConfirmButton: false, timer: 1500 });
                window.location.href = "<?= wc_get_cart_url(); ?>";
                return;
            }

            const item = seats[index];
            const seatEl = document.querySelector(`.seat[data-label="${item.label}"]`);
            if (!seatEl) return addSeatsSequentially(seats, index + 1);

            fetch("<?= admin_url('admin-ajax.php'); ?>", {
                method: "POST",
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    action: "add_seat_to_cart",
                    product_id: seatEl.dataset.id,
                    seat_label: item.label,
                    ticketid: <?= json_encode($post_id); ?>,
                    show_name: <?= json_encode(get_the_title()) ?>,
                    select_date: <?= json_encode($ngay_dien) ?>,
                    select_time: <?= json_encode($gio_batdau . ' - ' . $gio_ketthuc) ?>,
                    drink_id: item.drinkId || '',
                })
            }).then(() => addSeatsSequentially(seats, index + 1))
            .catch(err => {
                console.error(err);
                Swal.fire('Lỗi', 'Không thể thêm vào giỏ hàng', 'error');
            });
        }

    });


    function updateSelectedSeatList() {
        const list = document.getElementById('selected-seat-list');
        const totalEl = document.getElementById('total-price');
        list.innerHTML = '';
        let total = 0;

        sessionSeats.forEach(item => {
            const seatEl = document.querySelector(`.seat[data-label="${item.label}"]`);
            const seatPrice = parseFloat(seatEl?.dataset.price || 0);
            const drink = drinkOptions.find(d => d.id === item.drinkId);
            const drinkPrice = drink ? parseFloat(drink.price) : 0;
            total += seatPrice + drinkPrice;

            const li = document.createElement('li');
            li.textContent = `${item.label} - ${seatPrice.toLocaleString()}₫ + ${drink?.name || ''} (${drinkPrice.toLocaleString()}₫)`;
            list.appendChild(li);
        });

        totalEl.textContent = total.toLocaleString();
    }


    updateSelectedSeatList();
});
</script>

<?php get_footer(); ?>

<?php
// ---------------------------
// AJAX HANDLER
add_action('wp_ajax_add_seat_to_cart', 'handle_add_seat_to_cart');
add_action('wp_ajax_nopriv_add_seat_to_cart', 'handle_add_seat_to_cart');

function handle_add_seat_to_cart() {
    $product_id = intval($_POST['product_id']);
    $seat_label = sanitize_text_field($_POST['seat_label']);
    $ticketid = intval($_POST['ticketid']);
    $show_name = sanitize_text_field($_POST['show_name']);

    $ngay_dien = get_post_meta($ticketid, '_ngay_dien', true);
    $gio_batdau = get_post_meta($ticketid, '_gio_batdau', true);
    $gio_ketthuc = get_post_meta($ticketid, '_gio_ketthuc', true);
    $time = $gio_batdau . ' - ' . $gio_ketthuc;

    // ✅ Kiểm tra nếu seat_label đã có trong giỏ hàng
    foreach (WC()->cart->get_cart() as $cart_item_key => $cart_item) {
        if (
            isset($cart_item['seat_label']) &&
            $cart_item['seat_label'] === $seat_label &&
            $cart_item['ticketid'] == $ticketid
        ) {
            wp_send_json_error("Ghế $seat_label đã có trong giỏ hàng.");
            wp_die();
        }
    }

    // Nếu chưa có thì thêm
    $cart_item_data = [
        'ticketid'     => $ticketid,
        'show_name'    => $show_name,
        'seat_label'   => $seat_label,
        'select_date'  => $ngay_dien,
        'select_time'  => $time,
    ];

    WC()->cart->add_to_cart($product_id, 1, 0, [], $cart_item_data);
    wp_send_json_success('Đã thêm vào giỏ hàng');
    wp_die();
}


add_action('wp_ajax_check_seat_availability', 'handle_check_seat_availability');
add_action('wp_ajax_nopriv_check_seat_availability', 'handle_check_seat_availability');

function handle_check_seat_availability() {
    error_log('AJAX check_seat_availability CALLED');
    error_log(print_r($_POST, true));

    if (!isset($_POST['ticketid'], $_POST['seats'])) {
        wp_send_json_error('Thiếu dữ liệu.');
        wp_die();
    }

    $ticketid = intval($_POST['ticketid']);
    $seats_raw = sanitize_text_field($_POST['seats']);
    $seats = array_map('trim', explode(',', $seats_raw));

    global $wpdb;
    $table = $wpdb->prefix . 'bizgpt_show_dien_logs';

    // Lấy danh sách ghế đã đặt
    $results = $wpdb->get_results(
        $wpdb->prepare("SELECT seat_positions FROM $table WHERE ticket_id = %d AND status IN ('Đang xử lý', 'Hoàn tất')", $ticketid)
    );

    $already_booked = [];
    foreach ($results as $row) {
        $booked_seats = explode(',', $row->seat_positions);
        foreach ($booked_seats as $seat) {
            $already_booked[] = trim($seat);
        }
    }

    // Ghế trùng
    $conflicts = array_intersect($already_booked, $seats);
    if (!empty($conflicts)) {
        wp_send_json_error(array_values($conflicts)); // Trả về danh sách ghế bị trùng
    } else {
        wp_send_json_success('123123123123231'); // Tất cả đều trống
    }

    echo 12312312;
}
?>
