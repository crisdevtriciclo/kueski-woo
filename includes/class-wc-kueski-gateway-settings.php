<?php
if ( ! defined( 'ABSPATH' ) ) exit;
class WC_Kueski_Gateway_Settings
{

    private $settings;
    
    public function __construct()
    {
        $this->settings = get_option( 'woocommerce_kueski-gateway_settings', [] );
        $this->settings['is_sandbox'] = $this->settings['sandbox'] == 'yes';
        $this->settings['show_debug'] = $this->settings['debug'] == 'yes';
        $version = defined('WC_KUESKI_VERSION') ? WC_KUESKI_VERSION : '1.0.0';
        $this->settings['kp_version'] = 'v'.$version;
        $this->settings['kp_name'] = 'kueski_woocommerce';

    }
    
    public function get_settings(){
        return $this->settings;
    }
}
