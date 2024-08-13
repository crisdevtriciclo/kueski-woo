jQuery().ready(function($){
    $('#kueski_refund_button').on('click', function(e) {
        e.preventDefault();
        var refundAmount = $('#kueski_refund_amount').val();
        var paymentId = $('#kueski_refund_payment_id').val();

        $.ajax({
            url: ajaxurl,
            method: 'POST', 
            data: {
                action: 'kueski_process_refund',
                refund_amount: refundAmount,
                payment_id: paymentId,
                kueski_refund_nonce: kueski_refund_vars.kueski_refund_nonce
            },
            success: function(response) {
                if( response.data.message ){
                    alert(response.data.message);
                }else {
                    alert('Error: ' + response.data.message);
                }
            },
            error: function(){
                alert('Error en la petición');
            }
        });
    });
});