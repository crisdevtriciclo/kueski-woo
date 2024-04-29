<?php

/**
 * Payment Gateway for Kueski Pay.
 *
 * @author    Kueski <info@kueski.com>
 * @copyright 2024 Kueski
 * @license   Commercial use allowed (Non-assignable & non-transferable), can modify source-code but cannot distribute modifications (derivative works).
 */

if (!class_exists('WC_Payment_Gateway')) {
    return;
}

class WC_Kueski_Gateway extends WC_Payment_Gateway
{

    static private $client_id                = null;
    static private $client_secret            = null;
    static private $sandbox                  = null;
    static private $widget_product           = true;
    static private $widget_cart              = true;
    static private $is_load                  = null;
    static private $show_debug               = false;
    static private $log                      = null;
    static private $color_schema             = null;
    static private $color_schema_cart          = null;
    static private $color_schema_checkout    = null;
    static private $font_size                 = null;
    static private $text_aling                 = null;
    static private $decimals                 = null;
    static private $cache_metadata           = array();

    private $api_me                 = null;
    private $helper                          = null;
    private $api                             = null;
    private $supported_currencies            = array();


    public function __construct()
    {
        $this->id                       = 'kueski-gateway';
        $this->icon                     = apply_filters('woocommerce_kueski_icon', plugins_url('images/kueski.png', plugin_dir_path(__FILE__)));
        $this->method_title             = __('Kueski', 'woocommerce-kueski');
        $this->method_description       = __('Kueski Gateway Description', 'woocommerce-kueski');

        $this->title                    = __('Elige cuántas quincenas, sin tarjeta de crédito.', 'woocommerce-kueski');
        $this->description              = __('<strong>Al pagar con kueski Pay</strong><ul style="margin-left:0;"><li style="list-style:disc !important">Compras ahora y terminas de pagar después</li><li style="list-style:disc !important">Eliges el número de quincenas</li><li style="list-style:disc !important">Puedes comprar en miles de comercios afiliados</li></ul>', 'woocommerce-kueski');

        self::$client_id                = (string) $this->get_option('client_id');
        self::$client_secret            = (string) $this->get_option('client_secret');
        self::$sandbox                  = $this->get_option('sandbox') == 'yes';
        self::$show_debug               = $this->get_option('debug') == 'yes';
        self::$widget_product           = true;
        self::$widget_cart              = true;
        self::$color_schema             = (string) $this->get_option('color_scheme');
        self::$color_schema_cart        = (string) $this->get_option('color_scheme_cart');
        self::$color_schema_checkout    = (string) $this->get_option('color_scheme_checkout');
        self::$font_size                = (string) $this->get_option('font_size');
        self::$text_aling               = (string) $this->get_option('text_align');
        self::$decimals                 = (int)$this->get_option('decimals', 2);
        self::$is_load                  = $this;

        // New attributes
        $this->supported_currencies = ['MXN'];
        $this->settings['is_sandbox'] = $this->settings['sandbox'] == 'yes';
        $this->settings['show_debug'] = $this->settings['debug'] == 'yes';

        $this->helper = new WC_Kueski_Gateway_Helper();
        $this->api = new WC_Kueski_Gateway_Api($this->settings);

        if (is_admin()) {
            $this->init_form_fields();
        }

        $this->init_settings();

        add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));

        $this->run_admin_validators();
    }

    public function check_database()
    {
        $this->api->check_database();
    }

    public function is_available()
    {
        $available = false;

        if (
            $this->settings['enabled'] != 'yes' ||
            empty($this->settings['client_id']) ||
            empty($this->settings['client_secret'])
        ) {
            return false;
        }

        $merchant_data = $this->api->get_merchant_data();
        
        if (WC()->cart && $merchant_data != false) {
            $ordertotal = (float)wp_kses_data( WC()->cart->get_cart_contents_total() );
            $min_amount = (float)$merchant_data['data']['merchant_limits']['min_amount'];
            $max_amount =  (float)$merchant_data['data']['merchant_limits']['max_amount'];

            $supported_currency = in_array(get_woocommerce_currency(), $this->supported_currencies);
            $available = ($this->settings['enabled']=='yes')
                        && $ordertotal >= $min_amount
                        && $ordertotal <= $max_amount
                        && $supported_currency;

            $available = true;
        }

        return $available;
    }

    protected function run_admin_validators()
    {
        if (is_admin() && isset($_GET['section']) && $this->id == $_GET['section']) {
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
            // if (!empty(self::$client_secret) && !empty(self::$client_id) && !$this->get_kueski_data()) {
            //     add_action('admin_notices', array($this, 'client_secret_invalid_message'));
            // }
            // if (!$this->using_supported_currency()) {
            //     add_action('admin_notices', array($this, 'currency_not_supported_message'));
            // }
        }
    }

    public function check_htaccess()
    {
        $path = ABSPATH . '.htaccess';
        $htaccess = @file_get_contents($path);
        if (strstr($htaccess, 'HTTP_AUTHORIZATION') === false) {
            $htaccess = str_ireplace(
                'RewriteEngine on',
                "RewriteEngine on\n\nRewriteRule .* - [E=HTTP_AUTHORIZATION:%{HTTP:Authorization}]",
                $htaccess
            );
            @unlink($path);
            @file_put_contents($path, $htaccess);
        }
    }

    public function process_admin_options()
    {
        $this->check_htaccess();
        return parent::process_admin_options();
    }

    public function init_form_fields()
    {
        $this->form_fields = include plugin_dir_path(dirname(__FILE__)) . 'admin/data-settings-kueski.php';
    }


    public function process_payment($order_id)
    {
        $order = wc_get_order($order_id);
        $order->payment_complete();

        $success = false;

        if ($success == false) {
            wc_add_notice("Error de Kueski", 'error');
            return array(
                'result'   => 'failure',
                'redirect' => '',
            );
        } else {
            return array(
                'result'   => 'success',
                'redirect' => $this->get_return_url($order),
            );
        }
    }

    public function generate_html_html($key, $data)
    {
        $field_key = $this->get_field_key($key);
        $defaults  = array(
            'title'             => '',
            'type'              => 'html',
            'description'       => '',
        );

        $data = wp_parse_args($data, $defaults);

        ob_start();
?>
        <tr valign="top">
            <th scope="row" class="titledesc">
                <label for="<?php echo esc_attr($field_key); ?>"><?php echo wp_kses_post($data['title']); ?></label>
            </th>
            <td class="forminp">
                <?php echo $data['description']; ?>
            </td>
        </tr>
<?php

        return ob_get_clean();
    }
}
