jQuery().ready(function($){

    function formatPrice(price){
        return new Intl.NumberFormat('es-MX', {
            style: 'currency',
            currency: 'MXN'
        }).format(price);
    }

    var itemIds = [];
    var quantities = {};

    $('.kueski-refund-qty').on('input', function(){
        var totalRefund = 0;
        itemIds = [];
        quantities = {};
        $('.kueski-refund-qty').each(function(){
            var quantity = $(this).val();
            var price = $(this).data('item-price');
            var itemId = $(this).data('item-id');
            var itemTotal = quantity * price;

            if(quantity > 0){
                itemIds.push(itemId);
                quantities[itemId] = quantity;
            }

            $('#kueski-item-total-'+itemId).text( formatPrice(itemTotal) );

            totalRefund += itemTotal;
        });

        $('#kueski_refund_total').val(totalRefund);
    });


    $('#kueski_refund_button').on('click', function(e) {
        e.preventDefault();
        var refundAmount = $('#kueski_refund_total').val();
        var paymentId = $('#kueski_refund_payment_id').val();
        


        var data = {
            action: 'kueski_process_refund',
            refund_amount: refundAmount,
            payment_id: paymentId,
            kueski_refund_nonce: kueski_refund_vars.kueski_refund_nonce,
            order_id: $('input[name="post_ID"]').val(),
            item_ids: itemIds,
            quantities: quantities
        };

        $.ajax({
            url: ajaxurl,
            method: 'POST', 
            data: data,
            success: function(response) {
                if( response.data.message ){
                    alert(response.data.message);
                }else {
                    alert('Error');
                }
            },
            error: function(){
                alert('Error en la petición');
            }
        });
    });
});