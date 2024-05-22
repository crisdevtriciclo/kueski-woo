<?php

/**
 * The admin functionality of the plugin.
 *
 * Defines the plugin name, version
 * and enqueue the adminstylesheet and JavaScript.
 * 
 **/

class WC_Kueski_Gateway_Admin
{
    /**
     * The plugin ID.
     *
     * @access   private
     * @var      string    $plugin_name
     */
    private $plugin_name;

    /**
     * The plugin version.
     *
     * @access   private
     * @var      string    $version
     */
    private $version;

    public function __construct($plugin_name, $version)
    {
        $this->plugin_name = $plugin_name;
        $this->version = $version;
    }

    /**
     * Add the Kueski Gateway to WC Available Gateways
     */
    function wc_kueski_add_gateways($gateways)
    {
        $gateways[] = 'WC_Kueski_Gateway';
        return $gateways;
    }
    /**
     * Require Kueski Gateway Class
     */
    function wc_kueski_gateway_init()
    {
        require_once KUESKI_PATH_ORDER . 'includes/class-wc-kueski-gateway.php';
    }

    public function kueski_links_below_title_begin($links)
    {
        $url = esc_url( add_query_arg(
                'page',
                'kueski-gateway-settings',
                get_admin_url() . 'admin.php'
        ));
        $settings_link = "<a href='$url'>".__('Setting', 'woocommerce-kueski')."</a>";
        array_unshift($links,$settings_link);
        return $links;
    }

    public function verify_write_directories(){
        $dt1 = dirname(__FILE__) . '/../includes/.test.txt';
        $dt3 = dirname(__FILE__) . '/../logs/.test.txt';

        if(!is_writable(dirname($dt1))){
            add_action('admin_notices', array($this, 'directory_includes_nowrite'));
        }
        if(!is_writable(dirname($dt1))){
            add_action('admin_notices', array($this, 'directory_logs_nowrite'));
        }
    }

    public function directory_includes_nowrite(){
        return $this->directory_nowrite( 'includes' );
    }

    public function directory_logs_nowrite(){
        return $this->directory_nowrite( 'logs' );
    }

    public function directory_nowrite( $name ) {
        echo sprintf( '<div class="error"><p><strong>' . __( 'El directorio <code>/wp-content/plugins/woocommerce-kueski/%s</code> del modulo Kueski no es escribible, cambielo a chmod 777.', 'woocommerce-kueski' ) . '</strong></p></div>', $name );
    }
}
