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
        $link_list = array(
            'settings' => array(
                "name" => __('Setting', 'woocommerce-kueski'),
                "classList" => "",
                "link" => admin_url('admin.php?page=wc-settings&tab=checkout&section=kueski-gateway')
            )
        );
        return $this->kueski_merge_links($links, $link_list, "start");
    }

    public function kueski_merge_links($old_list, $new_list, $position = "end")
    {
        $settings = array();
        foreach ($new_list as $name => $item) {
            $target = (array_key_exists("target", $item)) ? $item['target'] : '';
            $classList = (array_key_exists("classList", $item)) ? $item['classList'] : '';
            $settings[$name] = sprintf('<a href="%s" target="' . $target . '" class="' . $classList . '">%s</a>', esc_url($item['link'], $this->plugin_name), esc_html__($item['name'], $this->plugin_name));
        }
        if ($position !== "start") {
            // push into $links array at the end
            return array_merge($old_list, $settings);
        } else {
            return array_merge($settings, $old_list);
        }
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
