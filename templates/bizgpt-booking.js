jQuery(document).ready(function($) {
    let selectedTickets = [];
    let totalPrice = 0;

    // Khi người dùng chọn vé
    $('.bizgpt-ticket').on('click', function() {
        let ticketId = $(this).data('ticket-id');
        let productId = $(this).data('product-id');
        let ticketPrice = parseFloat($(this).data('ticket-price')); // Lấy giá từ data-price

        // Kiểm tra nếu vé đã được chọn chưa
        if ($(this).hasClass('selected')) {
            // Nếu đã chọn rồi thì bỏ chọn
            $(this).removeClass('selected');
            selectedTickets = selectedTickets.filter(ticket => ticket.ticketId !== ticketId);
            totalPrice -= ticketPrice;
        } else {
            // Nếu chưa chọn, thì thêm vào danh sách
            $(this).addClass('selected');
            selectedTickets.push({ ticketId, productId, ticketPrice });
            totalPrice += ticketPrice;
        }

        // Cập nhật danh sách vé đã chọn
        updateSelectedTickets();
        // Cập nhật tổng giá
        updateTotalPrice();
    });

    // Cập nhật danh sách các vé đã chọn
    function updateSelectedTickets() {
        let selectedTicketsList = $('#selected_tickets_list');
        selectedTicketsList.empty();

        selectedTickets.forEach(ticket => {
            selectedTicketsList.append('<li>' + ticket.ticketId + ' - Giá: ' + formatPrice(ticket.ticketPrice) + '</li>');
        });
    }

    // Cập nhật tổng giá
    function updateTotalPrice() {
        $('#total_price span').text(formatPrice(totalPrice));
    }

    // Hàm định dạng giá
    function formatPrice(price) {
        return price.toFixed(0) + ' đ'; // Giả sử bạn muốn hiển thị giá theo định dạng "0 đ"
    }

    // Khi nhấn "Thêm vào giỏ hàng"
    $('#add_to_cart').on('click', function() {
        if (selectedTickets.length === 0) {
            alert('Vui lòng chọn ít nhất một vé.');
            return;
        }

        // Lấy ngày và giờ từ form
        let selectedDate = $('#bizgpt_date').val();
        let selectedTime = $('#bizgpt_time').val();

        if (!selectedDate || !selectedTime) {
            alert('Vui lòng chọn ngày và giờ.');
            return;
        }

        // Sử dụng AJAX để thêm các vé vào giỏ hàng
        $.ajax({
            url: wc_add_to_cart_params.ajax_url,
            type: 'POST',
            data: {
                action: 'bizgpt_add_tickets_to_cart',
                tickets: selectedTickets,
                selected_date: selectedDate,
                selected_time: selectedTime
            },
            success: function(response) {
                if (response.success) {
                    alert('Các vé đã được thêm vào giỏ hàng.');
                } else {
                    alert('Có lỗi xảy ra khi thêm vé vào giỏ hàng.');
                }
            }
        });
    });
});
