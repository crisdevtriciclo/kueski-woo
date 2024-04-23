<?php

class WC_Kueski_Gateway_Options
{

    private $settings ;

    public function __construct()
    {
        $this->settings = get_option( 'woocommerce_kueski-gateway_settings', [] );
        $this->settings['sandbox'] = $this->settings['sandbox'] == 'yes';
        $this->settings['show_debug'] = $this->settings['debug'] == 'yes';
        // var_dump($this->settings);
    }

    public function get_client_id(){
        return $this->settings['client_id'];
    }
    public function get_widget_product(){
        return $this->settings['widget_product'];
    }

    public function get_settings(){
        return $this->settings;
    }
}
