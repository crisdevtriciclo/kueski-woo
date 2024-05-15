<?php

class WC_Kueski_Gateway_Conciliator
{
    public function conciliate()
    {
        $encoded_order_id = $_GET['order_id'];
        $order_status = $_GET['payment_status'];
        
        $settingsClass = new WC_Kueski_Gateway_Settings();
        $settings = $settingsClass->get_settings();
        
        $order_id = WC_Kueski_Gateway_Encryptor::decryptData($encoded_order_id, $settings['client_id']);

        $order = wc_get_order($order_id);
        if( $order ){
            echo 'existe la orden';
        }else{
            echo 'No existe';
        }
        
    }
}