<?php

class WC_Kueski_Gateway_Settings
{

    private $settings;
    
    public function __construct()
    {
        $this->settings = get_option( 'woocommerce_kueski-gateway_settings', [] );
        $this->settings['is_sandbox'] = $this->settings['sandbox'] == 'yes';
        $this->settings['show_debug'] = $this->settings['debug'] == 'yes';
    }

    



    public function get_settings(){
        return $this->settings;
    }
}
