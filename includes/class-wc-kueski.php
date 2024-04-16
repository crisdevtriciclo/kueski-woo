<?php
/**
 * The core plugin class.
 *
 * This is used to define internationalization, admin hooks
 * and public hooks.
 *
 **/

class WC_Kueski
{

    protected $loader;
    /**
     * The plugin ID.
     *
     * @access   protected
     * @var      string    $plugin_name
     */
    protected $plugin_name;

    /**
     * The plugin version.
     *
     * @access   protected
     * @var      string    $version 
     */
    protected $version;

    
    public function __construct()
    {
        if (defined('WC_KUESKI_VERSION')) {
            $this->version = WC_KUESKI_VERSION;
        } else {
            $this->version = '1.0.0';
        }

        $this->plugin_name = 'kueski-gateway';

        $this->load_dependencies();
        $this->set_locale();
        $this->define_admin_hooks();
    }

    private function load_dependencies()
    {
        require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-wc-kueski-gateway-loader.php';
        require_once plugin_dir_path(dirname(__FILE__)) . 'admin/class-wc-kueski-gateway-admin.php';

        $this->loader = new WC_Kueski_Gateway_Loader();
    }

    private function set_locale()
    {
    }

    private function define_admin_hooks(){
        $plugin_admin = new WC_Kueski_Gateway_Admin($this->get_plugin_name(),$this->get_version());
        $this->loader->add_filter('woocommerce_payment_gateways', $plugin_admin, 'wc_kueski_add_gateways');
        $this->loader->add_action('plugins_loaded', $plugin_admin, 'wc_kueski_gateway_init', 11);
    }

    public function run()
    {
        $this->loader->run();
    }

    public function get_plugin_name()
	{
		return $this->plugin_name;
	}

    public function get_version()
	{
		return $this->version;
	}

    public function get_loader()
	{
		return $this->loader;
	}
}
