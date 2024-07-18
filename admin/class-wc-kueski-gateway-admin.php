<?php
if ( ! defined( 'ABSPATH' ) ) exit;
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
        $url = esc_url(admin_url('admin.php?page=wc-settings&tab=checkout&section=kueski-gateway'));
        $settings_link = "<a href='$url'>".__('Setting', 'kueski-gateway')."</a>";

        array_unshift($links,$settings_link);
        return $links;
    }

    public function kp_add_meta_boxes(){
        add_meta_box(
            'kp-metabox-payment-id',
            __( 'Kueski Information', 'kueski-gateway' ),
            array($this, 'metabox_payment_id'),
            'shop_order',
            'side',
            'default'
        );
    }

    public function metabox_payment_id($post){
        $order_id = $post->ID;
        $order = wc_get_order($order_id);

        if(!$order){
            echo wp_kses_post('<p>Error al obtener la orden</p>');
            return;
        }
        $payment_title = $order->get_payment_method();
        if( $payment_title != 'kueski-gateway' ){
            echo wp_kses_post(__('Orden completada con otro método de pago', 'kueski-gateway'));
            return;
        }
        $payment_id = $order->get_meta('kp_payment_id');
        echo wp_kses_post( '<p><strong>'.__( 'Kueski Transaction ID', 'kueski-gateway' ).'</strong></p>' );
        echo wp_kses_post( $payment_id );
    }
    
}
