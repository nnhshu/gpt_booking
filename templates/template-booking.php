<?php
// Lấy các sản phẩm đã được cấu hình trong Admin
$selected_products = get_option('bizgpt_selected_product', array());

?>

<div class="bizgpt-booking-wrapper">
    <h2>Chọn vé của bạn</h2>
    <div class="screen">Sân khấu</div>

    <?php
    if (!empty($selected_products)) {
        // Xử lý mỗi sản phẩm đã chọn
        $letter_index = 65; // ASCII code cho chữ cái đầu tiên (A)
        $product_colors = []; // Mảng lưu màu sắc của các sản phẩm

        // Mảng màu cố định
        $fixed_colors = ['#89AC46', '#A31D1D', '#E53888', '#EB5B00'];

        foreach ($selected_products as $product_index => $product_id) {
            $product = wc_get_product($product_id);
            $total_quantity = get_post_meta($product_id, '_bizgpt_total_quantity', true); // Lấy tổng số lượng từ meta
            $product_price = $product->get_price(); // Lấy giá của sản phẩm

            // Kiểm tra nếu có giá trị tổng số lượng hợp lệ
            if ($total_quantity && $total_quantity > 0) {
                // Lấy màu từ mảng $fixed_colors theo chỉ số $product_index (lặp qua sản phẩm)
                $color = $fixed_colors[$product_index % count($fixed_colors)]; // Dùng toán tử mod để quay lại màu đầu tiên nếu vượt qua 4 sản phẩm
                $product_colors[$product_id] = $color; 
                echo '<div class="bizgpt-product-row">';
                // echo '<h3>' . esc_html($product->get_name()) . ' - Giá: ' . wc_price($product_price) . '</h3>';
                echo '<div class="bizgpt-ticket-container">'; // Chứa các ô vé

                // Tạo các vé từ tổng số lượng
                for ($i = 1; $i <= $total_quantity; $i++) {
                    $ticket_id = chr($letter_index) . $i; // Mã vé sẽ là chữ cái + số (ví dụ: A1, A2, B1, B2...)
                    ?>
                    <div class="bizgpt-ticket" style="background-color: <?php echo esc_attr($color); ?>" data-product-id="<?php echo esc_attr($product_id); ?>" data-ticket-id="<?php echo esc_attr($ticket_id); ?>" data-ticket-price="<?php echo esc_attr($product_price); ?>">
                        <span class="ticket-number"><?php echo esc_html($ticket_id); ?></span>
                    </div>
                    <?php
                }

                echo '</div>'; // Kết thúc container vé
                echo '</div>'; // Kết thúc hàng sản phẩm
            }

            $letter_index++; // Tăng mã ASCII để chuyển sang chữ cái tiếp theo
        }
    }
    ?>

    <div class="bizgpt-color-legend">
        <table>
            <?php
            // Hiển thị bảng chú thích màu sắc dựa trên màu đã chỉ định
            foreach ($product_colors as $product_id => $color) {
                $product = wc_get_product($product_id);
                $product_price = $product->get_price();
                echo '<tr>';
                echo '<td><div class="color-box" style="background-color: ' . esc_attr($color) . ';"></div></td>';
                echo '<td><strong>' . esc_html($product->get_name()) . ' - ' . wc_price($product_price) . '</strong></td>';
                echo '</tr>';
            }
            ?>
            <tr>
                <td><div class="color-box" style="background-color: #B76527;"></div></td>
                <td><strong>Vé đang chọn</strong></td>
            </tr>
            <tr>
                <td><div class="color-box" style="background-color: #EAEAEA;"></div></td>
                <td><strong>Vé đã được mua</strong></td>
            </tr>
        </table>
    </div>

    <div class="bizgpt-datepicker">
        <label for="bizgpt_date">Chọn ngày</label>
        <input type="date" id="bizgpt_date" name="bizgpt_date">

        <label for="bizgpt_time">Chọn giờ</label>
        <input type="time" id="bizgpt_time" name="bizgpt_time">
    </div>

    <div class="bizgpt-selected-tickets">
        <h4>Vé đã chọn:</h4>
        <ul id="selected_tickets_list">
            <!-- Các vé đã chọn sẽ hiển thị tại đây -->
        </ul>
        <div id="total_price" class="bizgpt-total-price">
            <strong>Tổng cộng: </strong><span>0 đ</span>
        </div>
    </div>

    <button id="add_to_cart">Thêm vào giỏ hàng</button>

    <!-- Bảng hiển thị các vé đã mua -->
    <div class="bizgpt-purchased-tickets">
        <h4>Các vé đã được mua:</h4>
        <ul id="purchased_tickets_list">
            <?php
            // Truy vấn các đơn hàng đã hoàn thành
            $args = array(
                'status' => 'completed', // Chọn trạng thái hoàn thành
                'limit' => -1, // Không giới hạn số lượng đơn hàng
            );

            $orders = wc_get_orders($args);

            $ticket_sales = []; // Mảng để lưu tổng số lượng vé đã bán
            foreach ($orders as $order) {
                // Lấy tất cả các sản phẩm trong đơn hàng
                foreach ($order->get_items() as $item_id => $item) {
                    // Lấy các giá trị cần thiết từ mỗi sản phẩm
                    $ticket_id = $item->get_meta('ticket_id'); // Giả sử 'ticket_id' lưu trong meta của sản phẩm
                    $selected_date = $order->get_meta('selected_date');
                    $selected_time = $order->get_meta('selected_time');
                    
                    // Kiểm tra và nhóm vé theo ticket_id, selected_date và selected_time
                    if ($ticket_id && $selected_date && $selected_time) {
                        // Tạo một key duy nhất cho mỗi vé dựa trên ticket_id, selected_date và selected_time
                        $key = $ticket_id . '-' . $selected_date . '-' . $selected_time;
                        
                        // Tính tổng số lượng vé đã bán cho mỗi loại vé
                        if (!isset($ticket_sales[$key])) {
                            $ticket_sales[$key] = 0;
                        }
                        $ticket_sales[$key] += $item->get_quantity(); // Cộng thêm số lượng vé đã bán
                    }
                }
            }

            // Hiển thị thông tin vé đã mua
            if (!empty($ticket_sales)) {
                foreach ($ticket_sales as $key => $quantity) {
                    // Tách key ra thành ticket_id, selected_date, selected_time
                    list($ticket_id, $selected_date, $selected_time) = explode('-', $key);

                    // Hiển thị vé đã mua
                    echo '<li>';
                    echo '<strong>' . esc_html($ticket_id) . '</strong> - Ngày: ' . esc_html($selected_date) . ' - Giờ: ' . esc_html($selected_time);
                    echo ' - Số lượng: ' . esc_html($quantity);
                    echo '</li>';
                }
            } else {
                echo '<li>Chưa có vé nào được mua.</li>';
            }
            ?>
        </ul>
    </div>

</div>
