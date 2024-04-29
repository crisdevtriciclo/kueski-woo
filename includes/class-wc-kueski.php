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

    /** 
     * Class loader to registering all hooks
     * 
     * @access   protected
     * @var      WC_Kueski_Gateway_Loader $loader
     */
    protected $loader;
    /** 
     * Class options which contains all the plugin settings
     * 
     * @access   protected
     * @var      WC_Kueski_Gateway_Options $loader
     */
    protected $settings;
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
        $this->define_public_hooks();
    }

    private function load_dependencies()
    {
        require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-wc-kueski-gateway-loader.php';
        require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-wc-kueski-gateway-i18n.php';
        require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-wc-kueski-gateway-settings.php';
        require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-wc-kueski-gateway-api.php';
        require_once plugin_dir_path(dirname(__FILE__)) . 'admin/class-wc-kueski-gateway-admin.php';
        require_once plugin_dir_path(dirname(__FILE__)) . 'public/class-wc-kueski-gateway-public.php';
        require_once plugin_dir_path(dirname(__FILE__)) . 'includes/class-wc-kueski-gateway-helper.php';

        $this->loader = new WC_Kueski_Gateway_Loader();
        $this->settings = new WC_Kueski_Gateway_Settings();
    }

    private function set_locale()
    {
        $plugin_i18n = new WC_Kueski_Gateway_i18n();
        $this->loader->add_action('plugins_loaded', $plugin_i18n, 'copy_plugin_locale_files');
        $this->loader->add_action('plugins_loaded', $plugin_i18n, 'load_plugin_textdomain');
        
    }

    private function define_admin_hooks()
    {
        $plugin_admin = new WC_Kueski_Gateway_Admin($this->get_plugin_name(), $this->get_version());
        // Add Kueski to Payment Gateways
        $this->loader->add_filter('woocommerce_payment_gateways', $plugin_admin, 'wc_kueski_add_gateways');
        $this->loader->add_action('plugins_loaded', $plugin_admin, 'wc_kueski_gateway_init', 11);

        $this->loader->add_filter('plugin_action_links_' . KUESKI_BASE_ORDER, $plugin_admin, 'kueski_links_below_title_begin');

        if (is_admin() && isset($_GET['section']) && $this->plugin_name == $_GET['section']) {
            // $dt1 = dirname(__FILE__) . '/.test.txt';
            // $dt3 = dirname(__FILE__) . '/../logs/.test.txt';
            // @file_put_contents($dt1, 'testing');
            // @file_put_contents($dt3, 'testing');
            // $t1 = @file_get_contents($dt1);
            // $t3 = @file_get_contents($dt3);
            // @unlink($dt1);
            // @unlink($dt3);
            // if ($t1 != 'testing') {
            //     add_action('admin_notices', array($this, 'directory_includes_nowrite'));
            // }
            // if ($t3 != 'testing') {
            //     add_action('admin_notices', array($this, 'directory_logs_nowrite'));
            // }
            // if (empty(self::$client_id)) {
            //     add_action('admin_notices', array($this, 'client_id_missing_message'));
            // }
            // if (empty(self::$client_secret)) {
            //     add_action('admin_notices', array($this, 'client_secret_missing_message'));
            // }
            
            // if (!$this->using_supported_currency()) {
            //     add_action('admin_notices', array($this, 'currency_not_supported_message'));
            // }
        }

        
    }

    private function define_public_hooks(){
        $plugin_public = new WC_Kueski_Gateway_Public($this->get_plugin_name(), $this->get_version(), $this->get_settings());

        //Widgets
        $this->loader->add_action('woocommerce_before_add_to_cart_form', $plugin_public, 'display_widget_product', 11);
        $this->loader->add_action('woocommerce_proceed_to_checkout', $plugin_public, 'display_widget_cart', 11);
        $this->loader->add_action('woocommerce_review_order_before_payment', $plugin_public, 'display_widget_checkout', 11);
        
        $this->loader->add_action('wp_footer', $plugin_public, 'add_widget_init', 11);
        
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

    public function get_settings(){
        return $this->settings;
    }
}
