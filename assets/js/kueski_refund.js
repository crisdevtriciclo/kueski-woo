jQuery().ready(function($){

    var itemIds = [];
    var quantities = {};

    function formatPrice(price){
        return new Intl.NumberFormat('es-MX', {
            style: 'currency',
            currency: 'MXN',
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(price.toFixed(2));
    }

    function updateRefundTotal(){
        var totalRefund = 0;
        itemIds = [];
        quantities = {};
        console.log('-----------------------------');
        $('.kueski-refund-qty').each(function(){
            var quantity = $(this).val();
            var price = $(this).data('item-price');
            var total_price = $(this).data('item-total-price');
            var tax = $(this).data('item-tax');
            var total_tax = $(this).data('item-total-tax');
            var itemId = $(this).data('item-id');

            var total_row = parseFloat($(this).data('item-total-row').toFixed(2));
            var total_refunded = parseFloat($(this).data('item-refunded').toFixed(2));
            var itemTotal = parseFloat((quantity * (total_price + total_tax)).toFixed(2));

            if(quantity > 0){
                itemIds.push(itemId);
                quantities[itemId] = quantity;
            }

            var refunded_and_total = (total_refunded + itemTotal);
            console.log('total_row:', total_row, 'total_refunded:', total_refunded, 'itemTotal:', itemTotal);
            console.log('Refunded and Total for item ' + itemId + ':', refunded_and_total);

            var difference = parseFloat((total_row - refunded_and_total).toFixed(6));
            console.log('Difference for item ' + itemId + ':', difference);

            if (Math.abs(difference) > 0 && Math.abs(difference) < 1) {
                itemTotal -= Math.abs(difference);
            }

            let formatedTotal = formatPrice(itemTotal);
            $('#kueski-item-total-'+itemId).text( formatedTotal );

            totalRefund += itemTotal;
        });

        if( $('#kueski_refund_shipping').is(':checked') ){
            var shippingRefunded = $('#kueski_refund_shipping').data('shipping-refunded');
            if( !shippingRefunded ){
                var shippingCost = $('#kueski_refund_shipping').data('shipping-cost');
                totalRefund += shippingCost;
            }
        }

        totalRefund = parseFloat(totalRefund.toFixed(2)).toFixed(2);

        $('#kueski_refund_total').val(totalRefund);

        if( totalRefund > 0 ){
            $('#kueski_refund_button').prop('disabled', false);
        }else{
            $('#kueski_refund_button').prop('disabled', true);
        }
    }
    
    $('#kueski_refund_button').prop('disabled', true);

    $('.kueski-refund-qty').on('input', updateRefundTotal);
    $('#kueski_refund_shipping').on('change', updateRefundTotal);

    $('#kueski_refund_button').on('click', function(e) {
        e.preventDefault();

        var refundAmount = $('#kueski_refund_total').val();
        if(refundAmount <= 0){
            return;
        }
        $('#kueski-loading-refund').addClass('is-active');
        $('#kueski-refund-message').html('');

        var paymentId = $('#kueski_refund_payment_id').val();
        var refundShipping = $('#kueski_refund_shipping').is(':checked') ? 1 : 0;
        
        var data = {
            action: 'kueski_process_refund',
            refund_amount: refundAmount,
            payment_id: paymentId,
            kueski_refund_nonce: kueski_refund_vars.kueski_refund_nonce,
            order_id: $('input[name="post_ID"]').val(),
            item_ids: itemIds,
            quantities: quantities,
            refund_shipping: refundShipping
        };

        $.ajax({
            url: ajaxurl,
            method: 'POST', 
            data: data,
            success: function(response) {
                $('#kueski-loading-refund').removeClass('is-active');
                if( response.success ){
                    $('#kueski-refund-message').html(
                        '<div class="notice notice-success"><p>'+response.data.message+'</p</div>'
                    );
                    setTimeout(() => {
                        location.reload();
                    }, 2000);
                } else {
                    $('#kueski-refund-message').html(
                        '<div class="notice notice-error"><p>'+response.data.message+'</p</div>'
                    );
                }
                
            },
            error: function(){
                $('#kueski-loading-refund').removeClass('is-active');
                $('#kueski-refund-message').html(
                    '<div class="notice notice-error"><p>Error inesperado</p</div>'
                );
            }
        });
    });
});