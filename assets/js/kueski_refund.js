jQuery().ready(function($){

    // Constants
    const SELECTORS = {
        refundQty: '.kueski-refund-qty',
        refundShipping: '#kueski_refund_shipping',
        refundTotal: '#kueski_refund_total',
        refundButton: '#kueski_refund_button',
        refundPaymentId: '#kueski_refund_payment_id',
        refundMessage: '#kueski-refund-message',
        loadingRefund: '#kueski-loading-refund',
        postId: 'input[name="post_ID"]'
    };

    const CURRENCY_FORMAT = {
        style: 'currency',
        currency: 'MXN',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    };

    // State
    let refundState = {
        itemIds: [],
        quantities: {}
    };

    /**
     * Formats a price value to Mexican currency format
     * @param {number} price - The price to format
     * @returns {string} Formatted price string
     */
    function formatPrice(price) {
        return new Intl.NumberFormat('es-MX', CURRENCY_FORMAT).format(parseFloat(price.toFixed(2)));
    }

    /**
     * Calculates item total with precision handling
     * @param {Object} itemData - Item data object
     * @returns {number} Calculated item total
     */
    function calculateItemTotal(itemData) {
        const { quantity, totalPrice, totalTax, totalRow, totalRefunded } = itemData;
        let itemTotal = parseFloat((quantity * (totalPrice + totalTax)).toFixed(2));
        
        const refundedAndTotal = totalRefunded + itemTotal;
        const difference = parseFloat((totalRow - refundedAndTotal).toFixed(6));

        // Adjust for rounding differences
        if (Math.abs(difference) > 0 && Math.abs(difference) < 1) {
            itemTotal -= Math.abs(difference);
        }

        return itemTotal;
    }

    /**
     * Calculates shipping cost if applicable
     * @returns {number} Shipping cost or 0
     */
    function calculateShippingCost() {
        const $shippingCheckbox = $(SELECTORS.refundShipping);
        
        if (!$shippingCheckbox.is(':checked')) {
            return 0;
        }

        const shippingRefunded = $shippingCheckbox.data('shipping-refunded');
        if (shippingRefunded) {
            return 0;
        }

        return parseFloat($shippingCheckbox.data('shipping-cost')) || 0;
    }

    /**
     * Updates the refund button state based on total amount
     * @param {number} totalRefund - Total refund amount
     */
    function updateRefundButtonState(totalRefund) {
        $(SELECTORS.refundButton).prop('disabled', totalRefund <= 0);
    }

    /**
     * Main function to update refund total calculation
     */
    function updateRefundTotal() {
        let totalRefund = 0;
        refundState.itemIds = [];
        refundState.quantities = {};

        // Calculate items total
        $(SELECTORS.refundQty).each(function() {
            const $item = $(this);
            const quantity = parseInt($item.val()) || 0;
            const itemId = $item.data('item-id');

            if (quantity > 0) {
                refundState.itemIds.push(itemId);
                refundState.quantities[itemId] = quantity;
            }

            const itemData = {
                quantity: quantity,
                totalPrice: parseFloat($item.data('item-total-price')) || 0,
                totalTax: parseFloat($item.data('item-total-tax')) || 0,
                totalRow: parseFloat($item.data('item-total-row')) || 0,
                totalRefunded: parseFloat($item.data('item-refunded')) || 0
            };

            totalRefund += calculateItemTotal(itemData);
        });

        // Add shipping cost
        totalRefund += calculateShippingCost();

        // Format and update UI
        totalRefund = parseFloat(totalRefund.toFixed(2));
        $(SELECTORS.refundTotal).val(totalRefund.toFixed(2));
        updateRefundButtonState(totalRefund);
    }
    
    /**
     * Creates the AJAX data object for refund request
     * @returns {Object} AJAX data object
     */
    function createRefundData() {
        const refundAmount = $(SELECTORS.refundTotal).val();
        const paymentId = $(SELECTORS.refundPaymentId).val();
        const refundShipping = $(SELECTORS.refundShipping).is(':checked') ? 1 : 0;
        const orderId = $(SELECTORS.postId).val();

        return {
            action: 'kueski_process_refund',
            refund_amount: refundAmount,
            payment_id: paymentId,
            kueski_refund_nonce: kueski_refund_vars.kueski_refund_nonce,
            order_id: orderId,
            item_ids: refundState.itemIds,
            quantities: refundState.quantities,
            refund_shipping: refundShipping
        };
    }

    /**
     * Shows a message in the refund message container
     * @param {string} message - Message to display
     * @param {string} type - Message type ('success' or 'error')
     */
    function showRefundMessage(message, type = 'success') {
        const messageClass = type === 'success' ? 'notice-success' : 'notice-error';
        const messageHtml = `<div class="notice ${messageClass}"><p>${message}</p></div>`;
        $(SELECTORS.refundMessage).html(messageHtml);
    }

    /**
     * Handles the refund button click event
     * @param {Event} e - Click event
     */
    function handleRefundClick(e) {
        e.preventDefault();

        const refundAmount = parseFloat($(SELECTORS.refundTotal).val());
        if (refundAmount <= 0) {
            return;
        }

        // Show loading state
        $(SELECTORS.loadingRefund).addClass('is-active');
        $(SELECTORS.refundMessage).html('');

        const refundData = createRefundData();
        console.log('Refund Data:', refundData);

        $.ajax({
            url: ajaxurl,
            method: 'POST',
            data: refundData,
            success: function(response) {
                $(SELECTORS.loadingRefund).removeClass('is-active');
                
                if (response.success) {
                    showRefundMessage(response.data.message, 'success');
                    setTimeout(() => location.reload(), 2000);
                } else {
                    showRefundMessage(response.data.message, 'error');
                }
            },
            error: function() {
                $(SELECTORS.loadingRefund).removeClass('is-active');
                showRefundMessage('Error inesperado', 'error');
            }
        });
    }

    // Initialize
    function init() {
        $(SELECTORS.refundButton).prop('disabled', true);
        
        // Event listeners
        $(SELECTORS.refundQty).on('input', updateRefundTotal);
        $(SELECTORS.refundShipping).on('change', updateRefundTotal);
        $(SELECTORS.refundButton).on('click', handleRefundClick);
    }

    // Start the application
    init();
});