<?php

class WC_Kueski_Gateway_Conciliator
{
    private $settings;
    public function conciliate()
    {
        $encoded_order_id = $_GET['order_id'];
        $order_status = $_GET['payment_status'];

        $settingsClass = new WC_Kueski_Gateway_Settings();
        $this->settings = $settingsClass->get_settings();
        
        $order_id = WC_Kueski_Gateway_Encryptor::decryptData($encoded_order_id, $this->settings['client_id']);
        $order = wc_get_order($order_id);
        if ($order) {
            switch ($order_status) {
                case 'success':
                    $this->completeOrder($order);
                    break;
                case 'canceled':
                    $this->cancelOrder($order);
                    break;
                case 'reject':
                    $this->rejectOrder($order);
                    break;
                default:
                    $this->failOrder($order);
                    break;
            }
        } else {
            wc_add_notice(__('Número de orden no encontrado.', 'text-domain'), 'error');
            $redirect_url = wc_get_cart_url();
            wp_redirect($redirect_url);
            exit();
        }
    }

    private function completeOrder($order)
    {
        $order->add_order_note( __( 'Kueski: Payment approved.', 'woocommerce-kueski' ) );
		$order->payment_complete();
        if( $this->settings['mp_completed'] == 'yes' )
        {
            $order->update_status( 'completed', __( 'Kueski: Order processed.', 'woocommerce-kueski' ) );
        }
        $order_received_url = $order->get_checkout_order_received_url();
        wp_redirect($order_received_url);
        exit;
    }

    private function cancelOrder($order)
    {
        $payment_title = $order->get_payment_method();
        if( $payment_title == 'kueski-gateway' ){
            $order->update_status('cancelled', __('Kueski: Transacción cancelada por el usuario.'));
            wc_add_notice(__('Tu pedido ha sido cancelado.', 'text-domain'));
        }else{
            wc_add_notice(__('El pedido no puede ser cancelado.', 'text-domain'), 'error');
        }
        $this->goToCart();
    }

    private function rejectOrder($order)
    {
        $order->update_status('cancelled', __('Kueski: El pago ha sido denegado.'));
        wc_add_notice(__('El pago no ha podido completarse.', 'text-domain'), 'error');
        $this->goToCart();
    }

    private function failOrder($order)
    {
        $order->update_status('cancelled', __('Kueski: Ha ocurrido un error al procesar el pago.'));
        wc_add_notice(__('El pago no ha podido completarse.', 'text-domain'), 'error');
        $this->goToCart();
    }

    private function goToCart(){
        $redirect_url = wc_get_cart_url();
        wp_redirect($redirect_url);
        exit();
    }
}
