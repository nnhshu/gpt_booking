<?php 

function create_show_dien_post_type() {
    $args = array(
        'labels' => array(
            'name'               => 'Show diễn', 
            'singular_name'      => 'Show diễn',
            'menu_name'          => 'Show diễn',
            'name_admin_bar'     => 'Show diễn',
            'add_new'            => 'Thêm Show Mới',
            'add_new_item'       => 'Thêm Show diễn Mới',
            'new_item'           => 'Show Mới',
            'edit_item'          => 'Chỉnh sửa Show',
            'view_item'          => 'Xem Show',
            'all_items'          => 'Tất cả Show',
            'search_items'       => 'Tìm kiếm Show',
            'not_found'          => 'Không tìm thấy Show',
            'not_found_in_trash' => 'Không tìm thấy Show trong thùng rác',
            'parent_item_colon'  => '',
            'featured_image'     => 'Hình ảnh đặc trưng',
            'set_featured_image' => 'Đặt hình ảnh đặc trưng',
            'remove_featured_image' => 'Xóa hình ảnh đặc trưng',
            'use_featured_image' => 'Sử dụng làm hình ảnh đặc trưng',
            'archives'           => 'Lưu trữ Show',
            'insert_into_item'   => 'Chèn vào Show',
            'uploaded_to_this_item' => 'Tải lên Show này',
        ),
        'public'               => true,
        'has_archive'          => true,
        'show_in_rest'         => true,
        'rewrite'              => array( 'slug' => 'show-dien' ),
        'supports'             => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
        'taxonomies'           => array( 'category', 'post_tag' ),
    );
    
    register_post_type( 'show_dien', $args );
}
add_action( 'init', 'create_show_dien_post_type' );

add_action('add_meta_boxes', function() {
    add_meta_box(
        'ghe_san_pham_box',
        'Chọn sản phẩm cho từng loại ghế',
        'render_ghe_san_pham_fields',
        'show_dien',
        'normal',
        'default'
    );
});

function render_ghe_san_pham_fields($post) {
    $products = wc_get_products(['limit' => -1]);

    $loai_ghe = [
        'ghe_du' => 'Ghế dù',
        'ghe_go' => 'Ghế gỗ',
        'ghe_cao_vuong' => 'Ghế cao tựa vuông',
        'ghe_cao_tron' => 'Ghế cao tựa tròn',
        'sofa' => 'Sofa',
    ];
    echo "<div class='field_wrap'>";
    foreach ($loai_ghe as $key => $label) {
        $product_id = get_post_meta($post->ID, $key, true);
        $so_luong = get_post_meta($post->ID, 'so_luong_' . $key, true);
        echo "<div class='item_field'>";
        echo "<h4><strong>$label</strong></h4>";
        echo "<div class='form-group'>";
        echo "<label>Chọn sản phẩm:</label>";
        echo "<select name='$key'>";
        echo "<option value=''>-- Chọn sản phẩm --</option>";
        foreach ($products as $product) {
            $selected = selected($product->get_id(), $product_id, false);
            echo "<option value='{$product->get_id()}' $selected>{$product->get_name()}</option>";
        }
        echo "</select></div>";
        echo "<div class='form-group'>";
        // Input số lượng
        echo "<label>Số lượng ghế:</label>";
        echo "<input type='number' name='so_luong_$key' value='" . esc_attr($so_luong) . "' min='0' style='width:100px;'></div>";
        echo "</div>";
    }
    echo "</div>";
}

add_action('save_post', function($post_id) {
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

    $fields = ['ghe_du', 'ghe_go', 'ghe_cao_vuong', 'ghe_cao_tron', 'sofa'];
    foreach ($fields as $field) {
        // Lưu sản phẩm
        if (isset($_POST[$field])) {
            update_post_meta($post_id, $field, intval($_POST[$field]));
        }
        // Lưu số lượng
        $qty_key = 'so_luong_' . $field;
        if (isset($_POST[$qty_key])) {
            update_post_meta($post_id, $qty_key, intval($_POST[$qty_key]));
        }
    }
});

add_action('add_meta_boxes', function() {
    add_meta_box('show_dien_info', 'Thông tin show diễn', 'render_show_dien_fields', 'show_dien', 'normal', 'high');
});

function render_show_dien_fields($post) {
    $ngay = get_post_meta($post->ID, '_ngay_dien', true);
    $batdau = get_post_meta($post->ID, '_gio_batdau', true);
    $ketthuc = get_post_meta($post->ID, '_gio_ketthuc', true);
    ?>
    <div class="field_wrap">
        <div class="item_field form-group">
            <label>Ngày diễn:</label>
            <input type="date" name="ngay_dien" value="<?= esc_attr($ngay) ?>">
        </div>
        <div class="item_field form-group">
            <label>Giờ bắt đầu:</label>
            <input type="time" name="gio_batdau" value="<?= esc_attr($batdau) ?>">
        </div>
        <div class="item_field form-group">
            <label>Giờ kết thúc:</label>
            <input type="time" name="gio_ketthuc" value="<?= esc_attr($ketthuc) ?>">
        </div>
    </div>
    <?php
}

add_action('save_post', function($post_id) {
    if (get_post_type($post_id) !== 'show_dien') return;
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) return;

    update_post_meta($post_id, '_ngay_dien', sanitize_text_field($_POST['ngay_dien']));
    update_post_meta($post_id, '_gio_batdau', sanitize_text_field($_POST['gio_batdau']));
    update_post_meta($post_id, '_gio_ketthuc', sanitize_text_field($_POST['gio_ketthuc']));
});


add_filter('template_include', 'show_dien_custom_single_template');

function show_dien_custom_single_template($template) {
    if (is_singular('show_dien')) {
        $custom_template = plugin_dir_path(__FILE__) . '../templates/single-show_dien.php';
        if (file_exists($custom_template)) {
            return $custom_template;
        }
    }
    return $template;
}

add_action('add_meta_boxes', function () {
    add_meta_box(
        'san_khau_image_box',
        'Ảnh Sân Khấu',
        'render_san_khau_image_box',
        'show_dien',
        'side',
        'default'
    );
});

function render_san_khau_image_box($post) {
    $image_id = get_post_meta($post->ID, '_san_khau_image', true);
    $image_url = $image_id ? wp_get_attachment_image_url($image_id, 'medium') : '';
    ?>
    <div>
        <input type="hidden" id="san_khau_image" name="san_khau_image" value="<?= esc_attr($image_id); ?>" />
        <img id="san_khau_preview" src="<?= esc_url($image_url); ?>" style="max-width: 100%; display: <?= $image_url ? 'block' : 'none' ?>; margin-bottom: 10px;" />
        <button type="button" class="button" id="upload_san_khau_button">Chọn ảnh</button>
        <button type="button" class="button" id="remove_san_khau_button" style="display: <?= $image_url ? 'inline-block' : 'none' ?>;">Xóa</button>
    </div>

    <script>
    jQuery(document).ready(function($){
        var frame;
        $('#upload_san_khau_button').on('click', function(e){
            e.preventDefault();
            if(frame) {
                frame.open();
                return;
            }
            frame = wp.media({
                title: 'Chọn ảnh sân khấu',
                button: { text: 'Sử dụng ảnh này' },
                multiple: false
            });
            frame.on('select', function(){
                var attachment = frame.state().get('selection').first().toJSON();
                $('#san_khau_image').val(attachment.id);
                $('#san_khau_preview').attr('src', attachment.url).show();
                $('#remove_san_khau_button').show();
            });
            frame.open();
        });

        $('#remove_san_khau_button').on('click', function(){
            $('#san_khau_image').val('');
            $('#san_khau_preview').hide();
            $(this).hide();
        });
    });
    </script>
    <?php
}

add_action('save_post_show_dien', function ($post_id) {
    if (isset($_POST['san_khau_image'])) {
        update_post_meta($post_id, '_san_khau_image', intval($_POST['san_khau_image']));
    }
});

